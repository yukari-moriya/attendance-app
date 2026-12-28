<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * 提供 Blade の勤怠詳細は old() を使わないので、渡す値のほうを、入力した値に置き換える（D14）。
 */
trait RestoresDetailInput
{
    /**
     * エラーで戻ったときに、勤怠詳細の値を、入力した値に置き換える
     *
     * @param  Request  $request  リクエスト
     * @param  array<string, mixed>  $detail  勤怠詳細の値（toDetail() の結果）
     * @return array<string, mixed>  エラーで戻ったのでなければ、渡した値のまま
     */
    private function restoreDetailInput(Request $request, array $detail): array
    {
        if (! $request->session()->hasOldInput()) {
            return $detail;
        }

        return array_merge($detail, [
            'clock_in' => $request->old('new_clock_in'),
            'clock_out' => $request->old('new_clock_out'),
            'breaks' => $this->restoreBreaks($request),
            'comment' => $request->old('comment'),
        ]);
    }

    /**
     * 入力した休憩を、勤怠詳細の行の形に戻す
     *
     * @param  Request  $request  リクエスト
     * @return array<int, array<string, mixed>>  break_in と break_out の組
     */
    private function restoreBreaks(Request $request): array
    {
        $breakIns = (array) $request->old('new_break_in');
        $breakOuts = (array) $request->old('new_break_out');

        $breaks = collect(array_keys($breakIns + $breakOuts))->map(fn ($index) => [
            'break_in' => $breakIns[$index] ?? null,
            'break_out' => $breakOuts[$index] ?? null,
        ]);

        // 空の1行は提供 Blade がいつも足すので、末尾の空の行だけを除く。途中の空の行は、エラーの行がずれないように残す
        $lastFilledIndex = $breaks
            ->filter(fn ($break) => filled($break['break_in']) || filled($break['break_out']))
            ->keys()
            ->last();

        return $lastFilledIndex === null ? [] : $breaks->take($lastFilledIndex + 1)->all();
    }
}
