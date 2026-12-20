<?php

namespace Tests\Feature;

use App\Enums\Section;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\User;
use App\Support\Currency;
use App\Support\Format;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use ReflectionClassConstant;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Every text exists in every language, and each user can pick theirs. */
class LanguageTest extends TestCase
{
    use RefreshDatabase;

    private const LANGUAGES = ['en', 'tr', 'de'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00');
    }

    /** Every key passed to __() in the app, plus the labels translated from constants. */
    private function usedKeys(): array
    {
        $keys = [];
        $files = Finder::create()->files()->name('*.php')->in([app_path(), resource_path('views'), base_path('routes')]);

        foreach ($files as $file) {
            preg_match_all('/(?:__|trans_choice)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', $file->getContents(), $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $key = stripslashes($match[2] ?? '' ?: $match[1]);
                if (! preg_match('/^[a-z_]+\.[a-z_.]+$/', $key)) { // file keys such as defaults.categories
                    $keys[] = $key;
                }
            }
        }

        $currencies = (new ReflectionClassConstant(Currency::class, 'KNOWN'))->getValue();

        return array_values(array_unique([...$keys, ...array_values(ActivityLog::ACTIONS), ...array_column($currencies, 1)]));
    }

    private function translations(string $language): array
    {
        return json_decode(file_get_contents(lang_path("{$language}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_every_text_is_translated(): void
    {
        $used = $this->usedKeys();
        $this->assertGreaterThan(250, count($used));

        foreach (['tr', 'de'] as $language) {
            $json = $this->translations($language);
            $this->assertSame([], array_values(array_diff($used, array_keys($json))), "Missing in {$language}.json");
            $this->assertSame([], array_values(array_diff(array_keys($json), $used)), "Unused in {$language}.json");
            $this->assertSame([], array_keys(array_filter($json, fn ($text) => trim($text) === '')), "Empty in {$language}.json");
        }

        // English text is the key itself, except where one English word has two meanings.
        $this->assertSame([], array_values(array_diff(array_keys($this->translations('en')), $used)));
    }

    public function test_language_files_have_the_same_entries(): void
    {
        $shape = fn (string $language, string $file) => array_keys(Arr::dot(require lang_path("{$language}/{$file}.php")));

        $this->assertSame($shape('tr', 'validation'), $shape('de', 'validation'));
        $this->assertSame([], array_diff($shape('en', 'validation'), $shape('tr', 'validation')));

        $categories = fn (string $language) => array_map('count', (require lang_path("{$language}/defaults.php"))['categories']);
        $this->assertSame($categories('en'), $categories('tr'));
        $this->assertSame($categories('en'), $categories('de'));

        foreach (self::LANGUAGES as $language) {
            $defaults = (require lang_path("{$language}/defaults.php"))['categories'];
            $this->assertSame(array_merge(array_map(fn (Section $section) => $section->value, Section::cases()), ['envanter']), array_keys($defaults));
            $other = $language === 'en' ? 'Other' : $this->translations($language)['Other'];
            foreach ($defaults as $names) {
                $this->assertSame($other, end($names), "\"Other\" must match __('Other') in {$language}");
            }
        }
    }

    public function test_language_is_picked_per_device(): void
    {
        $this->get('/login')->assertOk()->assertSee('<html lang="tr">', false)->assertSee('Giriş yap')
            ->assertSee(['TR', 'EN', 'DE'])->assertSee('aria-pressed="true"', false);

        $response = $this->from('/login')->post('/language', ['locale' => 'de']);
        $response->assertRedirect('/login')->assertCookie('locale', 'de', encrypted: false);

        $this->withUnencryptedCookie('locale', 'de');
        $this->get('/login')->assertOk()->assertSee('<html lang="de">', false)->assertSee(['Anmelden', 'Angemeldet bleiben']);
        $this->get('/no-such-page')->assertNotFound()->assertSee('Seite oder Eintrag nicht gefunden.');
        $this->get('/manifest.webmanifest')->assertJsonPath('lang', 'de')->assertJsonPath('shortcuts.0.name', 'Einnahme erfassen');
        $this->get('/offline')->assertSee('Keine Internetverbindung');

        $this->actingAs(User::factory()->create());
        $this->get('/?month=2026-12')->assertOk()
            ->assertSee(['Übersicht', 'Einnahmen', 'Ausgaben', 'Einnahmen aus dem Ausland', 'Raten', 'Lagerbestand', 'Dezember 2026', 'Sprache'])
            ->assertDontSee(['Özet', 'Gelirler']);

        // Unknown or switched-off languages are ignored.
        $this->post('/language', ['locale' => 'fr'])->assertStatus(422);
        $this->withUnencryptedCookie('locale', 'fr')->get('/')->assertSee('<html lang="tr">', false);
        config(['crossflow.locales' => 'tr']);
        $this->withUnencryptedCookie('locale', 'de')->get('/')->assertSee('<html lang="tr">', false)
            ->assertDontSee(route('language'));
    }

    public function test_german_numbers_and_dates(): void
    {
        $this->app->setLocale('de');
        $date = Carbon::parse('2026-12-16');

        $this->assertSame('1.250,50 €', Money::format(1250.5, Currency::from('EUR')));
        $this->assertSame('1250.5', Money::parse('1.250,5'));
        $this->assertSame('1,5 Tsd.', Money::compact(1500));
        $this->assertSame('2 Mio.', Money::compact(2_000_000));
        $this->assertSame("86\u{00A0}%", Format::percent(86));
        $this->assertSame('16.12.2026', Format::date($date));
        $this->assertSame('16.12.', Format::shortDate($date));
        $this->assertSame('Mittwoch, 16. Dezember', Format::day($date));
        $this->assertSame('Lira (₺)', Currency::from('TRY')->label());

        $this->app->setLocale('tr');
        $this->assertSame('%86', Format::percent(86));
        $this->assertSame('16 Aralık, Çarşamba', Format::day($date));
    }

    public function test_messages_follow_the_user_but_logs_use_the_default_language(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withUnencryptedCookie('locale', 'de');
        $category = Category::create(['section' => 'gelirler', 'name' => 'Satış']);
        $entry = ['title' => 'Sofa', 'date' => '2026-12-10', 'amount' => '1.250,50', 'currency' => 'EUR', 'category_id' => $category->id];

        $this->post('/entries/income', $entry)->assertSessionHasNoErrors()->assertSessionHas('success', 'Eintrag hinzugefügt: 1.250,50 €');
        $this->post('/entries/income', ['amount' => 'abc'] + $entry)
            ->assertSessionHasErrors(['amount' => 'Betrag ist nicht lesbar. Beispiel: 1.250,50']);

        $log = ActivityLog::where('action', 'created')->latest('id')->first();
        $this->assertSame('Gelirler: Sofa', $log->description);
        $this->assertSame([null, '1.250,50 €'], $log->changes['Tutar']);

        $this->post('/inventory', ['name' => 'Sessel', 'quantity' => 1, 'currency' => 'EUR'])->assertSessionHas('success', 'Produkt hinzugefügt.');
        $item = InventoryItem::latest('id')->first();
        $this->put("/inventory/{$item->id}/stock", ['delta' => 1])->assertSessionHas('success', 'Sessel: Bestand aktualisiert.');
        $this->assertSame(['1', '2'], ActivityLog::where('action', 'stock')->first()->changes['Adet']);

        $this->get('/logs?month=2026-12')->assertOk()->assertSee(['Protokoll', 'Hinzugefügt', 'Tutar']);
    }

    public function test_cross_border_labels_can_differ_per_language(): void
    {
        $this->actingAs(User::factory()->create());
        config(['crossflow.cross_border.income_label' => ['*' => "Türkiye'den Gelirler", 'de' => 'Einnahmen aus der Türkei']]);

        $this->get('/')->assertSee('Türkiye&#039;den Gelirler', false)->assertSee('Yurt dışına giderler');
        $this->withUnencryptedCookie('locale', 'de')->get('/')->assertSee('Einnahmen aus der Türkei')->assertSee('Ausgaben ins Ausland');
        $this->withUnencryptedCookie('locale', 'en')->get('/')->assertSee('Türkiye&#039;den Gelirler', false);
    }
}
