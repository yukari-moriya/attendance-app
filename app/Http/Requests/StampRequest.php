<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class StampRequest extends FormRequest
{
    public const ACTION_CLOCK_IN = 'clock_in';

    public const ACTION_CLOCK_OUT = 'clock_out';

    public const ACTION_START_BREAK = 'break_in';

    public const ACTION_END_BREAK = 'break_out';

    private const ACTIONS_BY_ATTENDANCE_STATUS = [
        User::ATTENDANCE_STATUS_OFF_DUTY => [self::ACTION_CLOCK_IN],
        User::ATTENDANCE_STATUS_WORKING => [self::ACTION_CLOCK_OUT, self::ACTION_START_BREAK],
        User::ATTENDANCE_STATUS_ON_BREAK => [self::ACTION_END_BREAK],
        User::ATTENDANCE_STATUS_CLOCKED_OUT => [],
    ];

    protected $redirectRoute = 'stamp.show';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * 今の打刻ステータスで押せる打刻だけを通す（D17）
     *
     * @return array<string, array<int, string|In>>
     */
    public function rules(): array
    {
        $allowedActions = self::ACTIONS_BY_ATTENDANCE_STATUS[$this->user()->attendanceStatus()];

        return [
            'action' => ['required', Rule::in($allowedActions)],
        ];
    }
}
