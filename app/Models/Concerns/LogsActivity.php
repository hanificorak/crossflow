<?php

namespace App\Models\Concerns;

use App\Support\Currency;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Support\Format;
use App\Support\Language;
use App\Support\Money;
use BackedEnum;
use DateTimeInterface;

/**
 * Logs additions, edits and deletions with old and new values.
 * The model lists the fields to log, with their labels, in logLabels().
 * Labels and values are written in the default language, so every user reads the
 * same log whichever language they picked.
 */
trait LogsActivity
{
    /** @return array<string, string> field => label */
    abstract protected static function logLabels(): array;

    abstract public function logTitle(): string;

    public static function bootLogsActivity(): void
    {
        static::created(fn (self $model) => Language::inDefault(function () use ($model) {
            $changes = [];
            foreach (static::logLabels() as $field => $label) {
                if (filled($model->getAttribute($field))) {
                    $changes[$label] = [null, $model->logValue($field, $model->getAttribute($field))];
                }
            }
            ActivityLog::record('created', $model->logTitle(), $model, $changes);
        }));

        static::updated(fn (self $model) => Language::inDefault(function () use ($model) {
            $changes = [];
            foreach (array_intersect_key(static::logLabels(), $model->getChanges()) as $field => $label) {
                $changes[$label] = [
                    $model->logValue($field, $model->getOriginal($field), old: true),
                    $model->logValue($field, $model->getAttribute($field)),
                ];
            }
            if ($changes) {
                ActivityLog::record('updated', $model->logTitle(), $model, $changes);
            }
        }));

        static::deleted(fn (self $model) => Language::inDefault(function () use ($model) {
            $changes = [];
            foreach (static::logLabels() as $field => $label) {
                if (filled($model->getAttribute($field))) {
                    $changes[$label] = [$model->logValue($field, $model->getAttribute($field)), null];
                }
            }
            ActivityLog::record('deleted', $model->logTitle(), $model, $changes);
        }));
    }

    protected function logValue(string $field, mixed $value, bool $old = false): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match (true) {
            $field === 'password' => '••••••',
            $field === 'category_id' => Category::find($value)?->name ?? "#{$value}",
            in_array($field, ['amount', 'purchase_price', 'sale_price'], true) => Money::format(
                $value,
                $old ? $this->getOriginal('currency') : $this->currency,
            ),
            $value instanceof Currency => $value->label(),
            $value instanceof BackedEnum => method_exists($value, 'label') ? $value->label() : (string) $value->value,
            $value instanceof DateTimeInterface => Format::date($value),
            is_bool($value) => $value ? __('Yes') : __('No'),
            default => (string) $value,
        };
    }
}
