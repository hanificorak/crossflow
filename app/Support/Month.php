<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** The month picked in the header. It is remembered in the session. */
final class Month
{
    private function __construct(public readonly CarbonImmutable $start) {}

    public static function parse(mixed $value): ?self
    {
        return is_string($value) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $value)
            ? new self(CarbonImmutable::createFromFormat('!Y-m', $value, config('app.timezone')))
            : null;
    }

    public static function current(): self
    {
        return new self(CarbonImmutable::now()->startOfMonth());
    }

    public static function fromRequest(Request $request): self
    {
        if ($month = self::parse($request->query('month'))) {
            $request->session()->put('month', $month->key());

            return $month;
        }

        return self::parse($request->session()->get('month')) ?? self::current();
    }

    public function key(): string
    {
        return $this->start->format('Y-m');
    }

    public function label(): string
    {
        return $this->start->translatedFormat('F Y');
    }

    /** The month is the range [start, end); end is the first day of the next month. */
    public function end(): CarbonImmutable
    {
        return $this->start->addMonth();
    }

    public function previous(): self
    {
        return new self($this->start->subMonth());
    }

    public function next(): self
    {
        return new self($this->start->addMonth());
    }

    public function isCurrent(): bool
    {
        return $this->start->isCurrentMonth();
    }

    /** Date suggested in a new entry form. */
    public function defaultDate(): string
    {
        return ($this->isCurrent() ? CarbonImmutable::today() : $this->start)->toDateString();
    }
}
