<?php

namespace App\Support;

use Carbon\Carbon;

class AnalyticsPeriod
{
    // Two months still reads fine day by day, anything longer is grouped by month
    public const MAX_DAILY_DAYS = 62;

    private function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly bool $monthly,
    ) {}

    public static function forRange(string $range): self
    {
        return match ($range) {
            'year' => new self(now()->startOfMonth()->subMonths(11), now()->endOfDay(), true),
            'month' => new self(now()->startOfDay()->subDays(29), now()->endOfDay(), false),
            default => new self(now()->startOfDay()->subDays(6), now()->endOfDay(), false),
        };
    }

    public static function between(Carbon $from, Carbon $to): self
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        return new self($from, $to, $from->diffInDays($to->copy()->startOfDay()) >= self::MAX_DAILY_DAYS);
    }

    public function key(Carbon $date): string
    {
        return $date->format($this->monthly ? 'Y-m' : 'Y-m-d');
    }

    // One empty bucket per day (or month) in the period, keyed so rows can be dropped in by date
    public function buckets(array $fields): array
    {
        $date = $this->monthly ? $this->start->copy()->startOfMonth() : $this->start->copy();
        $count = $this->monthly
            ? $date->diffInMonths($this->end->copy()->startOfMonth()) + 1
            : $date->diffInDays($this->end->copy()->startOfDay()) + 1;

        $labelFormat = match (true) {
            $this->monthly => $count > 12 ? 'M y' : 'M',
            $count <= 7 => 'D j',
            default => 'j M',
        };

        $buckets = [];
        while ($date <= $this->end) {
            $buckets[$this->key($date)] = [
                'label' => $date->format($labelFormat),
                'title' => $date->format($this->monthly ? 'F Y' : 'l, j M Y'),
                ...array_fill_keys($fields, 0.0),
            ];

            $this->monthly ? $date->addMonthNoOverflow() : $date->addDay();
        }

        return $buckets;
    }

    public function summarise(array $buckets, array $fields): array
    {
        $buckets = array_map(function ($bucket) use ($fields) {
            foreach ($fields as $field) {
                $bucket[$field] = round($bucket[$field], 2);
            }

            return $bucket;
        }, array_values($buckets));

        $totals = [];
        foreach ($fields as $field) {
            $totals[$field] = round(array_sum(array_column($buckets, $field)), 2);
        }

        return ['buckets' => $buckets, 'totals' => $totals];
    }

    public function from(): string
    {
        return $this->start->toDateString();
    }

    public function to(): string
    {
        return $this->end->toDateString();
    }

    public function description(): string
    {
        return $this->start->format('j M Y').' to '.$this->end->format('j M Y');
    }
}
