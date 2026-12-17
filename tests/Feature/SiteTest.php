<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Edition;
use App\Models\Titular;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_for_the_demo_edition_without_cookies(): void
    {
        Storage::fake('public');
        $this->seed();
        $coupon = Edition::current()->coupons()->whereNotNull('discount')->first();

        $pages = [
            '/', '/kuponi', '/kuponi/hrana-i-pice', '/partneri', '/karta', '/o-projektu', '/izdanja', '/izdanja/'.Edition::current()->id,
            "/kuponi/{$coupon->id}", "/kuponi/{$coupon->id}/iskoristi", '/sitemap.xml', '/robots.txt',
            ...Titular::pluck('slug')->map(fn (string $slug): string => "/partneri/{$slug}"),
        ];

        foreach ($pages as $url) {
            $this->assertSame([], $this->get($url)->assertOk()->headers->getCookies(), $url);
        }
    }

    public function test_coupon_text_is_in_the_html_with_its_own_title_and_description(): void
    {
        $titular = Titular::factory()->create(['name' => 'Krumpir&Co']);
        Coupon::factory()->for(Edition::factory()->active())->for($titular)
            ->create(['discount' => '-20%', 'title' => 'Na sve krumpire', 'description' => 'Domaći krumpiri u Krapinskoj.']);

        $this->get('/partneri/krumpir-co')
            ->assertOk()
            ->assertSee('<title>Krumpir&amp;Co – studentski popust 20% | Studentska zlatna karta</title>', false)
            ->assertSee('<meta name="description" content="Studentski popust 20%: Domaći krumpiri u Krapinskoj.">', false)
            ->assertSee('<link rel="canonical" href="'.config('app.url').'/partneri/krumpir-co">', false)
            ->assertSee('Na sve krumpire');
    }

    public function test_category_page_lists_only_its_coupons(): void
    {
        $active = Edition::factory()->active()->create();
        $food = Category::firstWhere('name', 'Hrana i piće');
        Coupon::factory()->for($active)->create(['title' => 'Popust na burek'])->categories()->sync($food);
        Coupon::factory()->for($active)->create(['title' => 'Popust na kuglanje']);

        $this->get('/kuponi/hrana-i-pice')->assertOk()->assertSee('Popust na burek')->assertDontSee('Popust na kuglanje');
        $this->get('/kuponi/ne-postoji')->assertNotFound()->assertSee('Stranica nije pronađena');
    }

    public function test_partner_address_survives_a_rename_and_stays_unique(): void
    {
        $titular = Titular::factory()->create(['name' => 'Burek Lab']);
        $titular->update(['name' => 'Burek Laboratorij']);

        $this->assertSame('burek-lab', $titular->fresh()->slug);
        $this->assertSame('burek-lab-2', Titular::factory()->create(['name' => 'Burek Lab'])->slug);
    }

    public function test_coupon_links_of_an_old_edition_lead_to_the_partner_page(): void
    {
        $coupon = Coupon::factory()->for(Edition::factory()->archived())->create();

        $this->get("/kuponi/{$coupon->id}")->assertMovedPermanently()->assertRedirect("/partneri/{$coupon->titular->slug}");
        $this->get("/partneri/{$coupon->titular->slug}")->assertOk()->assertSee('trenutno nema aktivnih kupona');
    }

    public function test_hidden_coupons_and_partners_are_not_public(): void
    {
        $active = Edition::factory()->active()->create();
        $hidden = [
            Coupon::factory()->for(Edition::factory())->create(), // draft edition
            Coupon::factory()->for($active)->loginOnly()->create(),
            Coupon::factory()->for($active)->create(['is_published' => false]),
            Coupon::factory()->for(Edition::factory()->archived())->loginOnly()->create(),
        ];

        foreach ($hidden as $coupon) {
            $this->get("/kuponi/{$coupon->id}")->assertNotFound();
            $this->get("/kuponi/{$coupon->id}/iskoristi")->assertNotFound();
            $this->get("/partneri/{$coupon->titular->slug}")->assertNotFound();
            $this->get('/sitemap.xml')->assertDontSee($coupon->titular->slug);
        }
    }

    public function test_promo_code_is_only_given_out_by_redeeming(): void
    {
        $active = Edition::factory()->active()->create();
        $coupon = Coupon::factory()->for($active)->create(['code' => 'TAJNIKOD']);
        Coupon::factory()->for($active)->create(['code' => 'OGLASKOD', 'discount' => null]);

        foreach (['/api/v1/coupons', "/api/v1/coupons/{$coupon->id}"] as $url) {
            $this->getJson($url)->assertOk()->assertDontSee('TAJNIKOD');
        }
        foreach (["/kuponi/{$coupon->id}", "/kuponi/{$coupon->id}/iskoristi", "/partneri/{$coupon->titular->slug}"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('TAJNIKOD');
        }

        // Opening pages logs nothing; only the redeem call does.
        $this->assertDatabaseCount('redemptions', 0);
        $this->postJson("/api/v1/coupons/{$coupon->id}/redeem")->assertOk()->assertJsonPath('data.coupon.code', 'TAJNIKOD');
        $this->assertDatabaseCount('redemptions', 1);

        // Partner ads can't be redeemed, so their code is shown.
        $this->getJson('/api/v1/coupons')->assertSee('OGLASKOD');
    }

    public function test_search_title_says_what_the_offer_is(): void
    {
        $active = Edition::factory()->active()->create();
        $titles = [
            '-20%' => 'Lokal Zagreb – studentski popust 20%',
            '44 €' => 'Lokal Zagreb – studentska cijena 44 €',
            'Studentske cijene' => 'Lokal Zagreb – studentske cijene',
            '' => 'Lokal Zagreb – ponuda za studente',
        ];

        foreach ($titles as $discount => $title) {
            $titular = Titular::factory()->create(['name' => 'Lokal']);
            $titular->locations()->create(['address' => 'Ilica 1, Zagreb']);
            Coupon::factory()->for($active)->for($titular)->create(['discount' => $discount ?: null]);

            $this->get("/partneri/{$titular->slug}")->assertSee("<title>{$title}", false)->assertSee('Ilica 1, Zagreb">', false);
        }
    }

    public function test_partner_list_links_current_and_past_partners(): void
    {
        $current = Coupon::factory()->for(Edition::factory()->active())->create()->titular;
        $past = Coupon::factory()->for(Edition::factory()->archived())->create()->titular;
        $draft = Coupon::factory()->for(Edition::factory())->create()->titular;

        $this->get('/partneri')->assertOk()
            ->assertSeeInOrder(["/partneri/{$current->slug}\"", 'Iz ranijih izdanja', "/partneri/{$past->slug}\""], false)
            ->assertDontSee($draft->slug);
    }

    public function test_sitemap_lists_partner_and_category_pages(): void
    {
        $coupon = Coupon::factory()->for(Edition::factory()->active())->create();
        $coupon->categories()->sync(Category::firstWhere('name', 'Sport i rekreacija'));

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
            ->assertSee(config('app.url')."/partneri/{$coupon->titular->slug}</loc>", false)
            ->assertSee(config('app.url').'/kuponi/sport-i-rekreacija</loc>', false);
        $this->get('/robots.txt')->assertSee('Sitemap: '.config('app.url').'/sitemap.xml');
    }
}
