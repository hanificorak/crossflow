<?php

namespace Tests\Feature;

use App\Enums\Section;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Models\InventoryItem;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppIcon;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Everything that .env can change: language, currencies, sections and brand. */
class ConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00');
    }

    private function english(): void
    {
        config(['crossflow.default_locale' => 'en']);
        $this->app->setLocale('en');
    }

    public function test_amounts_follow_the_locale(): void
    {
        $euro = Currency::from('EUR');
        $this->assertSame('1.250,50 €', Money::format(1250.5, $euro));
        $this->assertSame('1,5 bin', Money::compact(1500));
        $this->assertSame('1250', Money::parse('1.250'));

        $this->english();
        $this->assertSame('€1,250.50', Money::format(1250.5, $euro));
        $this->assertSame('-€5.00', Money::format(-5, $euro));
        $this->assertSame('CHF 10.00', Money::format(10, Currency::from('CHF')));
        $this->assertSame('1.5k', Money::compact(1500));
        $this->assertSame('2M', Money::compact(2_000_000));
        foreach (['1250' => '1250', '1,250' => '1250', '1,250.50' => '1250.50', '1.25' => '1.25', '1.250,50' => '1250.50', '12,5' => '12.5', '$ 1,250' => '1250'] as $input => $expected) {
            $this->assertSame($expected, Money::parse((string) $input), "Input: {$input}");
        }
    }

    public function test_currencies_come_from_config(): void
    {
        config(['crossflow.currencies' => ' usd, GBP,euro,USD ']);
        $this->assertSame(['USD', 'GBP'], Currency::codes());
        $this->assertSame('USD', Currency::default()->value);
        $this->assertSame(Currency::from('GBP'), Currency::tryFrom('GBP'));
        $this->assertSame('Sterlin (£)', Currency::from('GBP')->label());
        $this->english();
        $this->assertSame('Pound (£)', Currency::from('GBP')->label());
        $this->assertSame('XYZ', Currency::from('XYZ')->label());

        $this->actingAs(User::factory()->create());
        $category = Category::create(['section' => 'gelirler', 'name' => 'Sales']);
        $entry = ['title' => 'Sofa', 'date' => '2026-12-10', 'amount' => '100', 'category_id' => $category->id];
        $this->post('/entries/income', $entry + ['currency' => 'EUR'])->assertSessionHasErrors('currency');
        $this->post('/entries/income', $entry + ['currency' => 'GBP'])->assertSessionHasNoErrors();

        $this->get('/?month=2026-12')->assertOk()->assertSee('£100.00')->assertSee('Pound balance')->assertDontSee('€');
    }

    public function test_cross_border_sections_can_be_renamed_or_turned_off(): void
    {
        $this->actingAs(User::factory()->create());
        config(['crossflow.cross_border.income_label' => 'Income from Spain']);
        $this->get('/')->assertSee('Income from Spain')->assertSee('Yurt dışına giderler');

        config(['crossflow.cross_border.enabled' => false]);
        $this->get('/')->assertOk()->assertDontSee('Income from Spain');
        $this->get('/entries/cross-border-income')->assertNotFound();
        $this->get('/entries/income')->assertOk();
        $this->assertSame([Section::Income, Section::Expense, Section::OtherExpense], Section::enabled());
        $this->get('/categories')->assertOk()->assertDontSee('Yurt dışına giderler');
    }

    public function test_old_turkish_addresses_redirect_permanently(): void
    {
        foreach ([
            '/giris' => '/login',
            '/kayitlar/turkiyeye-giderler/yeni?ay=2026-12' => '/entries/cross-border-expenses/new?month=2026-12',
            '/kayit/5/duzenle' => '/entry/5/edit',
            '/envanter?ara=masa&kategori=3' => '/inventory?category=3&q=masa',
            '/loglar?kullanici=2&islem=login' => '/logs?user=2&action=login',
        ] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }
    }

    public function test_interface_in_english(): void
    {
        $this->english();
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee('Remember me');

        $this->actingAs(User::factory()->create());
        $this->get('/?month=2026-12')->assertOk()
            ->assertSee(['Summary', 'Income', 'Expenses', 'Cross-border income', 'Installments', 'Inventory', 'December 2026'])
            ->assertDontSee(['Özet', 'Gelirler']);

        $category = Category::create(['section' => 'gelirler', 'name' => 'Sales']);
        $this->post('/entries/income', ['title' => 'Sofa', 'date' => '2026-12-10', 'amount' => '1,250', 'currency' => 'EUR', 'category_id' => $category->id])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Entry added: €1,250.00');
        $this->post('/entries/income', ['title' => 'Sofa', 'date' => '2026-12-10', 'amount' => 'abc', 'currency' => 'EUR', 'category_id' => $category->id])
            ->assertSessionHasErrors(['amount' => 'The amount could not be read. Example: 1,250.50']);
    }

    public function test_brand_comes_from_config(): void
    {
        $this->get('/login')->assertSee('CrossFlow')->assertDontSee('logo-sub', false);
        $default = AppIcon::version();

        config([
            'app.name' => 'Acme Interiors',
            'crossflow.short_name' => 'Acme',
            'crossflow.logo.text' => 'Acme',
            'crossflow.logo.subtext' => 'interiors',
            'crossflow.icon_letter' => 'A',
        ]);
        $this->get('/login')->assertOk()
            ->assertSee('<title>Giriş · Acme Interiors</title>', false)
            ->assertSee('<span class="logo-sub">interiors</span>', false)
            ->assertSee('content="Acme"', false);
        $manifest = $this->get('/manifest.webmanifest')->json();
        $this->assertSame(['Acme Interiors', 'Acme'], [$manifest['name'], $manifest['short_name']]);
        $this->assertNotSame($default, AppIcon::version());
    }

    public function test_demo_data_is_only_added_to_an_empty_database(): void
    {
        config(['crossflow.admin' => ['name' => null, 'email' => 'admin@example.com', 'password' => 'demo-password1']]);

        $this->artisan('crossflow:demo')->assertSuccessful();
        $counts = [Transaction::count(), InstallmentPlan::count(), InventoryItem::count()];
        $this->assertGreaterThan(30, $counts[0]);
        $this->assertSame('Yönetici', User::sole()->name);

        $this->artisan('crossflow:demo')->assertFailed();
        $this->assertSame($counts, [Transaction::count(), InstallmentPlan::count(), InventoryItem::count()]);

        $this->actingAs(User::sole())->get('/')->assertOk();
    }
}
