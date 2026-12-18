<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait GeneratesUniqueCodes
{
    protected static function generateUniqueDailyCode(string $column, string $prefix, int $randomLength = 4): string
    {
        $stamp = now()->format('ymd');

        do {
            $candidate = "{$prefix}-{$stamp}-".Str::upper(Str::random($randomLength));
        } while (static::where($column, $candidate)->exists());

        return $candidate;
    }
}
