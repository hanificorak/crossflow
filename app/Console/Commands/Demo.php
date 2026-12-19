<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\Section;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Models\InventoryItem;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Currency;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Sample data for trying the app out. It only runs on a database without any entries,
 * installments or products, and it never deletes or changes existing rows.
 */
class Demo extends Command
{
    protected $signature = 'crossflow:demo';

    protected $description = 'Fills an empty database with six months of sample data';

    public function handle(): int
    {
        if (Transaction::withTrashed()->exists() || InstallmentPlan::withTrashed()->exists() || InventoryItem::withTrashed()->exists()) {
            $this->error('The database already has data. Sample data is only added to an empty database.');

            return self::FAILURE;
        }

        if ($this->call('crossflow:install') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $admin = User::where('role', Role::Admin)->firstOrFail();
        Auth::setUser($admin);

        DB::transaction(fn () => $this->seed($admin));
        $this->info('Sample data added.');

        return self::SUCCESS;
    }

    private function seed(User $admin): void
    {
        $currencies = Currency::cases();
        $local = $currencies[0];
        $abroad = $currencies[1] ?? $local;
        $category = fn (string $section, int $index) => Category::where('section', $section)->orderBy('id')->skip($index)->value('id')
            ?? Category::where('section', $section)->value('id');
        $add = fn (Section $section, int $categoryIndex, string $date, string $title, float $amount, Currency $currency, ?string $description = null) => Transaction::create([
            'section' => $section, 'category_id' => $category($section->value, $categoryIndex), 'date' => $date, 'title' => $title,
            'amount' => $amount, 'currency' => $currency, 'description' => $description, 'created_by' => $admin->id,
        ]);

        $month = CarbonImmutable::now()->startOfMonth();
        $scale = [0.82, 0.6, 0.95, 1.1, 1.0, 0.9];
        foreach ($scale as $i => $factor) {
            $start = $month->subMonths(5 - $i);
            $day = fn (int $d) => $start->day(min($d, $start->isSameMonth(now()) ? now()->day : $start->daysInMonth))->toDateString();

            $add(Section::Income, 0, $day(10), __('Store sales'), round(11800 * $factor, 2), $local);
            $add(Section::Income, 1, $day(18), __('Order deposit'), round(1500 * $factor), $local);
            $add(Section::Expense, 0, $day(1), __('Rent'), 2800, $local);
            $add(Section::Expense, 1, $day(5), __('Salaries'), 3600, $local);
            $add(Section::OtherExpense, 0, $day(13), __('Fuel'), round(140 * $factor, 2), $local);
            if (Section::CrossIncome->isEnabled()) {
                $add(Section::CrossIncome, 0, $day(12), __('Wholesale order'), round(24000 * $factor), $abroad);
                $add(Section::CrossExpense, 0, $day(8), __('Supplier payment'), round(15000 * $factor), $abroad);
                $add(Section::CrossExpense, 1, $day(15), __('Shipping'), 2400, $abroad);
            }
        }
        $add(Section::Income, 0, $month->toDateString(), __('Corner sofa set'), 4250, $local, __('Delivery on the 22nd, second floor'));

        // The last paid installment of each plan falls in the current month.
        foreach ([[__('Delivery van'), 385, $local, 24, 9], [__('Workshop machine'), 1250, $abroad, 12, 3], [__('Warehouse shelves'), 210, $local, 6, 0]] as [$title, $amount, $currency, $count, $paid]) {
            $plan = InstallmentPlan::create([
                'title' => $title, 'amount' => $amount, 'currency' => $currency, 'installment_count' => $count,
                'first_due_date' => $month->subMonths(max(0, $paid - 1))->day(28)->toDateString(), 'created_by' => $admin->id,
            ]);
            $plan->generateInstallments();
            $plan->installments()->where('number', '<=', $paid)->update(['paid_at' => now(), 'paid_by' => $admin->id]);
        }

        foreach ([
            [__('Milano corner sofa'), 'SOF-01', 0, 4, 900, 1650],
            [__('Verona dining table'), 'DIN-12', 2, 7, 320.5, 690],
            [__('Siena bed 160×200'), 'BED-04', 1, 2, 410, 890],
            [__('Roma armchair'), 'SOF-08', 0, 0, 180, 395],
            [__('Torino sideboard'), 'STO-03', 4, 11, 145, 320],
        ] as [$name, $code, $categoryIndex, $quantity, $purchase, $sale]) {
            InventoryItem::create([
                'name' => $name, 'code' => $code, 'category_id' => $category(Category::INVENTORY, $categoryIndex), 'quantity' => $quantity,
                'purchase_price' => $purchase, 'sale_price' => $sale, 'currency' => $local, 'created_by' => $admin->id,
            ]);
        }
    }
}
