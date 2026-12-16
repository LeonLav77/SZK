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

        return view('site.partner', [
            'titular' => $titular,
            'coupons' => $this->visible()->whereBelongsTo($titular)->get(),
        ]);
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
            ['loc' => Seo::url('map')],
            ['loc' => Seo::url('about')],
            ['loc' => Seo::url('issues')],
        ])
            ->concat($this->usedCategories($coupons)->map(fn (Category $c): array => ['loc' => Seo::url('category', $c->slug())]))
            ->concat($coupons->groupBy('titular_id')->map(fn (Collection $own): array => [
                'loc' => Seo::url('partner', $own->first()->titular->slug),
                'lastmod' => $own->max('updated_at')->toDateString(),
            ]))
            ->concat(Edition::printIssues()->get()->map(fn (Edition $e): array => ['loc' => Seo::url('issue', $e->id)]));

        return response()->view('site.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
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
