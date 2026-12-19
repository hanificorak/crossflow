<?php

namespace Tests\Feature;

use App\Enums\Section;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00');
        $this->actingAs(User::factory()->create(['name' => 'Kasiyer']));
    }

    private function payload(Section $section, array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Koltuk satışı',
            'date' => '2026-12-31',
            'amount' => '1.250,50',
            'currency' => 'EUR',
            'category_id' => Category::firstOrCreate(['section' => $section->value, 'name' => 'Genel'])->id,
        ];
    }

    private function add(Section $section, array $overrides = []): Transaction
    {
        $this->post("/entries/{$section->slug()}", $this->payload($section, $overrides))->assertSessionHasNoErrors();

        return Transaction::latest('id')->first();
    }

    public function test_links_use_english_slugs(): void
    {
        $this->get('/')->assertOk()->assertSee(url('/entries/cross-border-income'), false)->assertDontSee('/entries/turkiyeden', false);
        $this->get('/entries/income/new')->assertSee('action="'.url('/entries/income').'"', false);
        $this->post('/entries/income', $this->payload(Section::Income))->assertRedirect('/entries/income?month=2026-12');
        $this->assertContains('/entries/income/new', array_column($this->get('/manifest.webmanifest')->json('shortcuts'), 'url'));
    }

    public function test_amount_parsing(): void
    {
        foreach ([
            '1250' => '1250', '1.250' => '1250', '1250,5' => '1250.5', '1.250,50' => '1250.50', '1250.50' => '1250.50',
            '1,250.50' => '1250.50', '12.500.000' => '12500000', ' 1 250,50 ₺' => '1250.50', '' => null,
        ] as $input => $expected) {
            $this->assertSame($expected, Money::parse((string) $input), "Girdi: {$input}");
        }

        foreach (['1,250', '1.2.3', 'abc', '-5', '0', '1e5', '1.25,50', ''] as $bad) {
            $this->post('/entries/income', $this->payload(Section::Income, ['amount' => $bad]))->assertSessionHasErrors('amount');
        }
        $this->assertSame(0, Transaction::count());
    }

    public function test_each_section_keeps_its_own_records_by_month(): void
    {
        foreach (Section::cases() as $section) {
            $this->add($section, ['title' => "Kayit {$section->name}."]);
        }

        foreach (Section::cases() as $section) {
            $response = $this->get("/entries/{$section->slug()}?month=2026-12")->assertOk()->assertSee('1.250,50 €');
            foreach (Section::cases() as $other) {
                $section === $other ? $response->assertSee("Kayit {$other->name}.") : $response->assertDontSee("Kayit {$other->name}.");
            }
            $this->get("/entries/{$section->slug()}?month=2027-01")->assertOk()->assertDontSee("Kayit {$section->name}.");
        }
    }

    public function test_selected_month_is_remembered_and_invalid_month_ignored(): void
    {
        $this->get('/?month=2026-03')->assertSee('Mart 2026');
        $this->get('/entries/expenses')->assertSee('Mart 2026');
        $this->get('/entries/expenses/new')->assertSee('2026-03-01');
        $this->get('/?month=2026-13')->assertOk()->assertSee('Mart 2026');
    }

    public function test_category_of_another_section_is_rejected(): void
    {
        $category = Category::create(['section' => 'giderler', 'name' => 'Kira']);
        $this->post('/entries/income', $this->payload(Section::Income, ['category_id' => $category->id]))->assertSessionHasErrors('category_id');
    }

    public function test_passive_category_stays_usable_only_for_its_old_records(): void
    {
        $transaction = $this->add(Section::Income);
        $transaction->category->update(['is_active' => false]);

        $this->put("/entry/{$transaction->id}", $this->payload(Section::Income, ['title' => 'Yeni ad']))->assertSessionHasNoErrors();
        $this->post('/entries/income', $this->payload(Section::Income))->assertSessionHasErrors('category_id');
    }

    public function test_update_needs_no_password_and_logs_old_and_new_amount(): void
    {
        $transaction = $this->add(Section::Income);

        $this->put("/entry/{$transaction->id}", $this->payload(Section::Income, ['amount' => '900', 'currency' => 'TRY']))->assertSessionHasNoErrors();

        $log = ActivityLog::where('action', 'updated')->sole();
        $this->assertEquals(['Tutar' => ['1.250,50 €', '900,00 ₺'], 'Para birimi' => ['Euro (€)', 'TL (₺)']], $log->changes);
        $this->assertSame('Kasiyer', $log->user_name);
    }

    public function test_saving_without_changes_writes_no_log(): void
    {
        $transaction = $this->add(Section::Income);
        $this->put("/entry/{$transaction->id}", $this->payload(Section::Income));
        $this->assertSame(0, ActivityLog::where('action', 'updated')->count());
    }

    public function test_delete_requires_password_and_keeps_row(): void
    {
        $transaction = $this->add(Section::Expense);

        foreach ([[], ['delete_password' => 'yanlis'], ['delete_password' => ['x']]] as $data) {
            $this->delete("/entry/{$transaction->id}", $data)->assertSessionHas('error');
            $this->assertNotSoftDeleted($transaction);
        }
        $this->assertSame(3, ActivityLog::where('action', 'delete_denied')->count());

        $this->delete("/entry/{$transaction->id}", ['delete_password' => 'silme-sifresi'])->assertSessionHas('success');
        $this->assertSoftDeleted($transaction);
        $this->assertSame(1, ActivityLog::where('action', 'deleted')->count());
        $this->get('/entries/expenses?month=2026-12')->assertDontSee('Koltuk satışı');
    }

    public function test_delete_is_locked_after_five_wrong_passwords_and_when_unset(): void
    {
        $transaction = $this->add(Section::Expense);
        for ($i = 0; $i < 5; $i++) {
            $this->delete("/entry/{$transaction->id}", ['delete_password' => 'yanlis']);
        }
        $this->delete("/entry/{$transaction->id}", ['delete_password' => 'silme-sifresi'])->assertSessionHas('error');
        $this->assertNotSoftDeleted($transaction);

        $this->travel(6)->minutes();
        config(['crossflow.delete_password' => '']);
        $this->delete("/entry/{$transaction->id}", ['delete_password' => ''])->assertSessionHas('error');
        $this->assertNotSoftDeleted($transaction);
    }

    public function test_new_accounts_do_not_bypass_the_delete_password_limit(): void
    {
        $transaction = $this->add(Section::Expense);
        for ($i = 0; $i < 20; $i++) {
            $this->flushSession();
            $this->actingAs(User::factory()->create())->delete("/entry/{$transaction->id}", ['delete_password' => 'yanlis']);
        }
        $this->flushSession();
        $this->actingAs(User::factory()->create())->delete("/entry/{$transaction->id}", ['delete_password' => 'silme-sifresi'])->assertSessionHas('error');
        $this->assertNotSoftDeleted($transaction);
    }

    public function test_summary_never_mixes_currencies(): void
    {
        $this->add(Section::Income, ['amount' => '1000', 'currency' => 'EUR']);
        $this->add(Section::CrossIncome, ['amount' => '500', 'currency' => 'EUR']);
        $this->add(Section::Income, ['amount' => '7000', 'currency' => 'TRY']);
        $this->add(Section::OtherExpense, ['amount' => '200,25', 'currency' => 'EUR']);
        $this->add(Section::Income, ['amount' => '9999', 'date' => '2026-11-30']);

        $cards = collect($this->get('/?month=2026-12')->assertOk()->viewData('cards'))->keyBy(fn ($c) => $c['currency']->value);

        $this->assertSame([1500.0, 200.25, 1299.75], [$cards['EUR']['income'], $cards['EUR']['expense'], $cards['EUR']['net']]);
        $this->assertSame([7000.0, 0.0, 7000.0], [$cards['TRY']['income'], $cards['TRY']['expense'], $cards['TRY']['net']]);
    }

    public function test_category_filter(): void
    {
        $this->add(Section::CrossExpense, ['title' => 'Nakliye kaydı']);
        $customs = Category::create(['section' => Section::CrossExpense->value, 'name' => 'Gümrük']);
        $this->add(Section::CrossExpense, ['title' => 'Gümrük kaydı', 'category_id' => $customs->id, 'amount' => '10']);

        $response = $this->get("/entries/cross-border-expenses?month=2026-12&category={$customs->id}")
            ->assertOk()->assertSee('Gümrük kaydı')->assertDontSee('Nakliye kaydı');
        $this->assertSame(10.0, $response->viewData('totals')['EUR']);
        $this->assertCount(2, $response->viewData('breakdown'));
    }
}
