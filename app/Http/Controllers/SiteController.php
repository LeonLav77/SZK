<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Edition;
use App\Models\Setting;
use App\Models\Titular;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** The public site. Visitors are always guests here, so login-only coupons never show. */
class SiteController extends Controller
{
    private const FEATURED = 6;

    public function home(): View
    {
        $coupons = $this->visible()->get();

        return view('site.home', [
            'count' => $coupons->count(),
            'featured' => $coupons->sortByDesc(fn (Coupon $coupon): bool => $coupon->isRedeemable())->take(self::FEATURED),
            'issue' => Edition::printIssues()->first(),
            'settings' => Setting::values(),
            'minutes' => (int) round(Setting::read('countdown_seconds') / 60),
        ]);
    }

    public function coupons(?string $category = null): View
    {
        $coupons = $this->visible()->get();
        $categories = $this->usedCategories($coupons);
        $current = $category
            ? Category::all()->first(fn (Category $c): bool => $c->slug() === $category) ?? abort(404)
            : null;

        return view('site.coupons', [
            'coupons' => $current ? $coupons->filter(fn (Coupon $c): bool => $c->categories->contains($current)) : $coupons,
            'categories' => $categories,
            'current' => $current,
        ]);
    }

    public function coupon(int $id): View|RedirectResponse
    {
        $coupon = $this->visible()->find($id);

        return $coupon ? view('site.coupon', ['coupon' => $coupon]) : $this->toPartner($id);
    }

    public function redeem(int $id): View
    {
        $coupon = $this->visible()->findOrFail($id);
        abort_unless($coupon->isRedeemable(), 404);

        return view('site.redeem', ['coupon' => $coupon]);
    }

    public function partner(string $slug): View
    {
        $titular = Titular::listed()->with('locations')->where('slug', $slug)->firstOrFail();
        [$coupons, $others] = $this->visible()->get()->partition(fn (Coupon $c): bool => $c->titular_id === $titular->id);
        $category = $coupons->flatMap->categories->first();

        return view('site.partner', [
            'titular' => $titular,
            'coupons' => $coupons,
            'category' => $category,
            'similar' => $others->filter(fn (Coupon $c): bool => $category && $c->categories->contains($category))
                ->map->titular->unique('id')->take(self::FEATURED),
        ]);
    }

    /** Every public partner, so the permanent pages stay linked after their coupons are gone. */
    public function partners(): View
    {
        $offers = $this->visible()->get()->groupBy('titular_id');
        [$current, $past] = Titular::listed()->get()
            ->sortBy(fn (Titular $t): string => Str::ascii(Str::lower($t->name)))
            ->partition(fn (Titular $t): bool => $offers->has($t->id));

        return view('site.partners', ['current' => $current, 'past' => $past, 'offers' => $offers]);
    }

    public function map(): View
    {
        return view('site.map', ['categories' => $this->usedCategories($this->visible()->get())]);
    }

    public function about(): View
    {
        return view('site.about', ['settings' => Setting::values(), 'html' => Setting::aboutHtml()]);
    }

    public function issues(): View
    {
        return view('site.issues', ['issues' => Edition::printIssues()->get()]);
    }

    public function issue(int $id): View
    {
        return view('site.issue', ['issue' => Edition::printIssues()->findOrFail($id)]);
    }

    public function sitemap(): Response
    {
        $coupons = $this->visible()->get();

        $urls = collect([
            ['loc' => Seo::url('home')],
            ['loc' => Seo::url('coupons')],
            ['loc' => Seo::url('partners')],
            ['loc' => Seo::url('map')],
            ['loc' => Seo::url('about')],
            ['loc' => Seo::url('issues')],
        ])
            ->concat($this->usedCategories($coupons)->map(fn (Category $c): array => ['loc' => Seo::url('category', $c->slug())]))
            ->concat($coupons->groupBy('titular_id')->map(fn (Collection $own): array => [
                'loc' => Seo::url('partner', $own->first()->titular->slug),
                'lastmod' => max($own->max('updated_at'), $own->first()->titular->updated_at)->toDateString(),
            ]))
            ->concat(Edition::printIssues()->get()->map(fn (Edition $e): array => ['loc' => Seo::url('issue', $e->id)]));

        // The XML declaration can't be in the Blade file: with short_open_tag on (the Docker default) PHP would run it.
        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".view('site.sitemap', ['urls' => $urls])->render())
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin\n\nSitemap: ".Seo::url('sitemap')."\n")
            ->header('Content-Type', 'text/plain');
    }

    /** @return Builder<Coupon> */
    private function visible(): Builder
    {
        return Coupon::visibleTo(null)->with(['titular.locations', 'categories'])->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Collection<int, Coupon>  $coupons
     * @return Collection<int, Category>
     */
    private function usedCategories(Collection $coupons): Collection
    {
        return $coupons->flatMap->categories->unique('id')->sortBy('sort_order')->values();
    }

    /** A coupon of an earlier edition: its old links lead to the partner's permanent page. */
    private function toPartner(int $id): RedirectResponse
    {
        $coupon = Coupon::with('titular')
            ->where('is_published', true)
            ->where('requires_login', false)
            ->whereRelation('edition', 'status', 'archived')
            ->findOrFail($id);

        return redirect()->route('partner', $coupon->titular->slug, 301);
    }
}
