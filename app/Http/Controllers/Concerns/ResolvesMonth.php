<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;

trait ResolvesMonth
{
    /**
     * ?date= の値から表示月を決める
     *
     * @param  mixed  $month  ?date= の値（2026-12 の形）
     * @return CarbonImmutable  表示月の1日。値がないときと形が違うときは今月の1日
     */
    private function resolveMonth(mixed $month): CarbonImmutable
    {
        $isValid = Validator::make(['month' => $month], ['month' => 'required|date_format:Y-m'])->passes();

        if (! $isValid) {
            return now()->startOfMonth()->toImmutable();
        }

        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }
}
