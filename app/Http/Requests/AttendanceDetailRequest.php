<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class AttendanceDetailRequest extends FormRequest
{
    private const CLOCK_IN_MESSAGE = '出勤時間が不適切な値です';

    private const CLOCK_OUT_MESSAGE = '退勤時間が不適切な値です';

    private const CLOCK_ORDER_MESSAGE = '出勤時間もしくは退勤時間が不適切な値です';

    private const BREAK_MESSAGE = '休憩時間が不適切な値です';

    private const BREAK_END_MESSAGE = '休憩時間もしくは退勤時間が不適切な値です';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => ['required', 'date_format:H:i'],
            'new_clock_out' => ['required', 'date_format:H:i'],
            'new_break_in.*' => ['required_with:new_break_out.*', 'date_format:H:i'],
            'new_break_out.*' => ['required_with:new_break_in.*', 'date_format:H:i', 'after:new_break_in.*'],
            'comment' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_clock_in.required' => self::CLOCK_IN_MESSAGE,
            'new_clock_in.date_format' => self::CLOCK_IN_MESSAGE,
            'new_clock_out.required' => self::CLOCK_OUT_MESSAGE,
            'new_clock_out.date_format' => self::CLOCK_OUT_MESSAGE,
            'new_break_in.*.required_with' => self::BREAK_MESSAGE,
            'new_break_in.*.date_format' => self::BREAK_MESSAGE,
            'new_break_out.*.required_with' => self::BREAK_MESSAGE,
            'new_break_out.*.date_format' => self::BREAK_MESSAGE,
            'new_break_out.*.after' => self::BREAK_MESSAGE,
            'comment.required' => '備考を記入してください',
            'comment.max' => '備考は255文字以内で入力してください',
        ];
    }

    /**
     * 項目どうしを比べる検証（出勤と退勤の前後、休憩の範囲と重なり）を足す
     *
     * @param  Validator  $validator  rules() の検証を行うバリデーター
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['new_clock_in', 'new_clock_out'])) {
                return;
            }

            if (self::toTime($this->input('new_clock_in'))->gte(self::toTime($this->input('new_clock_out')))) {
                $validator->errors()->add('new_clock_out', self::CLOCK_ORDER_MESSAGE);

                return;
            }

            $this->validateBreaksWithinWorkingHours($validator);
            $this->validateBreaksDoNotOverlap($validator);
        });
    }

    /**
     * 検証を通った出勤・退勤・備考を、カラムの名前にして返す（D15）
     *
     * @return array<string, string>  clock_in_at、clock_out_at、comment
     */
    public function attendanceAttributes(): array
    {
        return [
            'clock_in_at' => $this->validated('new_clock_in'),
            'clock_out_at' => $this->validated('new_clock_out'),
            'comment' => $this->validated('comment'),
        ];
    }

    /**
     * 検証を通った休憩を、行ごとにカラムの名前の組にして返す（D15）
     *
     * @return array<int, array<string, string>>  started_at と ended_at の組
     */
    public function breakRows(): array
    {
        $breakOuts = $this->validated('new_break_out', []);

        return collect($this->validated('new_break_in', []))
            ->map(fn ($breakIn, $index) => ['started_at' => $breakIn, 'ended_at' => $breakOuts[$index]])
            ->values()
            ->all();
    }

    /**
     * 開始・終了とも空欄の休憩の行を、検証の前に除く（D29）
     */
    protected function prepareForValidation(): void
    {
        $breakIns = (array) $this->input('new_break_in');
        $breakOuts = (array) $this->input('new_break_out');

        $filledIndexes = collect(array_keys($breakIns + $breakOuts))
            ->filter(fn ($index) => filled($breakIns[$index] ?? null) || filled($breakOuts[$index] ?? null));

        $this->merge([
            'new_break_in' => $filledIndexes->mapWithKeys(fn ($index) => [$index => $breakIns[$index] ?? null])->all(),
            'new_break_out' => $filledIndexes->mapWithKeys(fn ($index) => [$index => $breakOuts[$index] ?? null])->all(),
        ]);
    }

    /**
     * 休憩が、出勤から退勤までの間にあるかを確かめる
     *
     * @param  Validator  $validator  エラーを足すバリデーター
     */
    private function validateBreaksWithinWorkingHours(Validator $validator): void
    {
        $clockInAt = self::toTime($this->input('new_clock_in'));
        $clockOutAt = self::toTime($this->input('new_clock_out'));

        $breakOuts = $this->input('new_break_out');

        collect($this->input('new_break_in'))->each(function ($breakIn, $index) use ($validator, $breakOuts, $clockInAt, $clockOutAt): void {
            $startedKey = "new_break_in.$index";
            $endedKey = "new_break_out.$index";

            if (! $validator->errors()->has($startedKey)) {
                $startedAt = self::toTime($breakIn);

                if ($startedAt->lt($clockInAt) || $startedAt->gt($clockOutAt)) {
                    $validator->errors()->add($startedKey, self::BREAK_MESSAGE);
                }
            }

            if (! $validator->errors()->has($endedKey) && self::toTime($breakOuts[$index])->gt($clockOutAt)) {
                $validator->errors()->add($endedKey, self::BREAK_END_MESSAGE);
            }
        });
    }

    /**
     * 休憩どうしが重なっていないかを、開始の順に確かめる（D21）
     *
     * @param  Validator  $validator  エラーを足すバリデーター
     */
    private function validateBreaksDoNotOverlap(Validator $validator): void
    {
        $breakOuts = $this->input('new_break_out');

        collect($this->input('new_break_in'))
            ->reject(fn ($breakIn, $index) => $validator->errors()->hasAny(["new_break_in.$index", "new_break_out.$index"]))
            ->map(fn ($breakIn, $index) => [self::toTime($breakIn), self::toTime($breakOuts[$index])])
            ->sortBy(fn ($times) => $times[0]->timestamp)
            ->reduce(function (?Carbon $latestEndedAt, array $times, $index) use ($validator): Carbon {
                [$startedAt, $endedAt] = $times;

                if ($latestEndedAt && $startedAt->lt($latestEndedAt)) {
                    $validator->errors()->add("new_break_in.$index", self::BREAK_MESSAGE);
                }

                return $latestEndedAt?->gt($endedAt) ? $latestEndedAt : $endedAt;
            });
    }

    private static function toTime(string $time): Carbon
    {
        return Carbon::createFromFormat('!H:i', $time);
    }
}
