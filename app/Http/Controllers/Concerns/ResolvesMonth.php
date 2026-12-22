<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;

trait ResolvesMonth
{
    private function resolveMonth(mixed $month): CarbonImmutable
    {
        $isValid = Validator::make(['month' => $month], ['month' => 'required|date_format:Y-m'])->passes();

        if (! $isValid) {
            return now()->startOfMonth()->toImmutable();
        }

        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }
}
