<?php

namespace App\Models;

use App\Enums\Section;
use App\Models\Concerns\LogsActivity;
use App\Support\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Category extends Model
{
    use LogsActivity;

    public const INVENTORY = 'envanter';

    protected $fillable = ['section', 'name', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return array<string, string> section => label */
    public static function groups(): array
    {
        $groups = [];
        foreach (Section::enabled() as $section) {
            $groups[$section->value] = $section->label();
        }

        return $groups + [self::INVENTORY => __('Inventory (category group)')];
    }

    /**
     * Categories a form offers: the active ones, plus the record's current one when editing.
     * "Other" comes last; it was named in the default language when the app was set up.
     */
    public static function options(string $section, ?int $currentId = null): Collection
    {
        return static::where('section', $section)
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($currentId, fn ($q) => $q->orWhere('id', $currentId)))
            ->orderByRaw('CASE WHEN name = ? THEN 1 ELSE 0 END', [Language::inDefault(fn () => __('Other'))])
            ->orderBy('name')
            ->get();
    }

    protected static function logLabels(): array
    {
        return ['name' => __('Name'), 'is_active' => __('Active')];
    }

    public function logTitle(): string
    {
        return __(':group category: :name', ['group' => self::groups()[$this->section] ?? $this->section, 'name' => $this->name]);
    }
}
