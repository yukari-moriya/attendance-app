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
            'clock_in_at' => ['required', 'date_format:H:i'],
            'clock_out_at' => ['required', 'date_format:H:i'],
            'breaks.*.started_at' => ['required_with:breaks.*.ended_at', 'date_format:H:i'],
            'breaks.*.ended_at' => ['required_with:breaks.*.started_at', 'date_format:H:i', 'after:breaks.*.started_at'],
            'comment' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'clock_in_at.required' => self::CLOCK_IN_MESSAGE,
            'clock_in_at.date_format' => self::CLOCK_IN_MESSAGE,
            'clock_out_at.required' => self::CLOCK_OUT_MESSAGE,
            'clock_out_at.date_format' => self::CLOCK_OUT_MESSAGE,
            'breaks.*.started_at.required_with' => self::BREAK_MESSAGE,
            'breaks.*.started_at.date_format' => self::BREAK_MESSAGE,
            'breaks.*.ended_at.required_with' => self::BREAK_MESSAGE,
            'breaks.*.ended_at.date_format' => self::BREAK_MESSAGE,
            'breaks.*.ended_at.after' => self::BREAK_MESSAGE,
            'comment.required' => '備考を記入してください',
            'comment.max' => '備考は255文字以内で入力してください',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['clock_in_at', 'clock_out_at'])) {
                return;
            }

            if (self::toTime($this->input('clock_in_at'))->gte(self::toTime($this->input('clock_out_at')))) {
                $validator->errors()->add('clock_out_at', self::CLOCK_ORDER_MESSAGE);

                return;
            }

            $this->validateBreaksWithinWorkingHours($validator);
            $this->validateBreaksDoNotOverlap($validator);
        });
    }

    protected function prepareForValidation(): void
    {
        $breaks = array_filter((array) $this->input('breaks'), fn ($break) => is_array($break)
            && (filled($break['started_at'] ?? null) || filled($break['ended_at'] ?? null)));

        $this->merge(['breaks' => $breaks]);
    }

    private function validateBreaksWithinWorkingHours(Validator $validator): void
    {
        $clockInAt = self::toTime($this->input('clock_in_at'));
        $clockOutAt = self::toTime($this->input('clock_out_at'));

        foreach ($this->input('breaks') as $index => $break) {
            $startedKey = "breaks.$index.started_at";
            $endedKey = "breaks.$index.ended_at";

            if (! $validator->errors()->has($startedKey)) {
                $startedAt = self::toTime($break['started_at']);

                if ($startedAt->lt($clockInAt) || $startedAt->gt($clockOutAt)) {
                    $validator->errors()->add($startedKey, self::BREAK_MESSAGE);
                }
            }

            if (! $validator->errors()->has($endedKey) && self::toTime($break['ended_at'])->gt($clockOutAt)) {
                $validator->errors()->add($endedKey, self::BREAK_END_MESSAGE);
            }
        }
    }

    private function validateBreaksDoNotOverlap(Validator $validator): void
    {
        $checkedBreaks = collect($this->input('breaks'))
            ->reject(fn ($break, $index) => $validator->errors()->hasAny(["breaks.$index.started_at", "breaks.$index.ended_at"]))
            ->map(fn ($break) => [self::toTime($break['started_at']), self::toTime($break['ended_at'])])
            ->sortBy(fn ($times) => $times[0]->timestamp);

        $latestEndedAt = null;

        foreach ($checkedBreaks as $index => [$startedAt, $endedAt]) {
            if ($latestEndedAt && $startedAt->lt($latestEndedAt)) {
                $validator->errors()->add("breaks.$index.started_at", self::BREAK_MESSAGE);
            }

            $latestEndedAt = $latestEndedAt?->gt($endedAt) ? $latestEndedAt : $endedAt;
        }
    }

    private static function toTime(string $time): Carbon
    {
        return Carbon::createFromFormat('!H:i', $time);
    }
}
