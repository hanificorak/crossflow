<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00');
        $this->actingAs(User::factory()->create());
    }

    private function plan(array $overrides = []): InstallmentPlan
    {
        $this->post('/installments', $overrides + [
            'title' => 'Araba', 'amount' => '350', 'currency' => 'EUR', 'installment_count' => 4, 'first_due_date' => '2026-11-30',
        ])->assertSessionHasNoErrors();

        return InstallmentPlan::latest('id')->first();
    }

    public function test_plan_creates_monthly_installments_without_month_overflow(): void
    {
        $this->assertSame(['2026-11-30', '2026-12-30', '2027-01-30', '2027-02-28'],
            $this->plan()->installments->map(fn ($i) => $i->due_date->toDateString())->all());
    }

    public function test_paying_counts_as_expense_and_is_idempotent(): void
    {
        $december = $this->plan()->installments[1];
        $expense = fn () => collect($this->get('/?month=2026-12')->viewData('cards'))->firstWhere('currency.value', 'EUR')['expense'];

        $this->assertSame(0.0, $expense());
        $this->put("/installment-payments/{$december->id}", ['paid' => 1])->assertSessionHas('success');
        $this->put("/installment-payments/{$december->id}", ['paid' => 1]);
        $this->assertSame(350.0, $expense());
        $this->assertSame(1, ActivityLog::where('action', 'paid')->count());

        $this->put("/installment-payments/{$december->id}", ['paid' => 0]);
        $this->assertNull($december->fresh()->paid_at);
        $this->assertSame(0.0, $expense());
        $this->assertSame(1, ActivityLog::where('action', 'unpaid')->count());
    }

    public function test_trend_covers_six_months_and_includes_paid_installments(): void
    {
        $plan = $this->plan();
        $this->put("/installment-payments/{$plan->installments[0]->id}", ['paid' => 1]);

        $trend = $this->get('/?month=2026-12')->assertOk()->viewData('trend');

        $this->assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], array_map(fn ($p) => $p['month']->key(), $trend['EUR']));
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 350.0, 0.0], array_column($trend['EUR'], 'expense'));
        $this->assertSame([0.0], array_values(array_unique(array_column($trend['TRY'], 'expense'))));
    }

    public function test_overdue_installments_stay_visible_in_later_months(): void
    {
        $november = $this->plan()->installments[0];

        $this->assertSame([$november->id], $this->get('/installments?month=2026-12')->viewData('overdue')->modelKeys());
        // Gelecek aya bakarken vadesi henüz gelmemiş Aralık taksiti gecikmiş sayılmaz.
        $this->assertSame([$november->id], $this->get('/installments?month=2027-02')->viewData('overdue')->modelKeys());
        $this->assertCount(0, $this->get('/installments?month=2026-11')->viewData('overdue'));

        $this->put("/installment-payments/{$november->id}", ['paid' => 1]);
        $this->assertCount(0, $this->get('/installments?month=2026-12')->viewData('overdue'));
    }

    public function test_amount_change_only_affects_unpaid_installments(): void
    {
        $plan = $this->plan();
        $this->put("/installment-payments/{$plan->installments[0]->id}", ['paid' => 1]);

        $this->put("/installments/{$plan->id}", ['title' => 'Araba', 'amount' => '400'])->assertSessionHasNoErrors();

        $this->assertSame(['350.00', '400.00', '400.00', '400.00'], Installment::orderBy('number')->pluck('amount')->all());
        $this->assertSame(['Tutar' => ['350,00 €', '400,00 €']], ActivityLog::where('action', 'updated')->sole()->changes);
        $this->get("/installments/{$plan->id}")->assertOk()->assertSee('1.550,00 €');
    }

    public function test_delete_requires_password_and_hides_installments(): void
    {
        $plan = $this->plan();
        $this->delete("/installments/{$plan->id}", ['delete_password' => 'yanlis']);
        $this->assertNotSoftDeleted($plan);

        $this->delete("/installments/{$plan->id}", ['delete_password' => 'silme-sifresi']);
        $this->assertSoftDeleted($plan);
        $this->assertSame(4, Installment::count());
        $this->assertCount(0, $this->get('/installments?month=2026-12')->assertOk()->viewData('installments'));
        $this->put('/installment-payments/'.$plan->installments[1]->id, ['paid' => 1])->assertNotFound();
    }
}
