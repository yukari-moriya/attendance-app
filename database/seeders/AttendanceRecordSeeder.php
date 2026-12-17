<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AttendanceRecordSeeder extends Seeder
{
    private const MONTHS_BEFORE_START = 2;

    private const DAY_OFF_PERCENT = 10;

    private const AFTERNOON_BREAK_PERCENT = 20;

    private const EARLIEST_CLOCK_IN = '08:45:00';

    private const LATEST_CLOCK_IN = '09:15:00';

    private const EARLIEST_CLOCK_OUT = '17:45:00';

    private const LATEST_CLOCK_OUT = '19:30:00';

    private const LUNCH_BREAK = ['started_at' => '12:00:00', 'ended_at' => '13:00:00'];

    private const AFTERNOON_BREAK = ['started_at' => '15:00:00', 'ended_at' => '15:15:00'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $weekdays = $this->weekdays();

        foreach (User::all() as $user) {
            foreach ($weekdays as $weekday) {
                if ($this->isChosenByChance(self::DAY_OFF_PERCENT)) {
                    continue;
                }

                $this->createAttendanceRecord($user, $weekday);
            }
        }
    }

    /**
     * 前々月の1日から昨日までの平日。
     *
     * @return array<int, CarbonInterface>
     */
    private function weekdays(): array
    {
        $firstDay = today()->subMonthsNoOverflow(self::MONTHS_BEFORE_START)->startOfMonth();

        return CarbonPeriod::create($firstDay, today()->subDay())
            ->filter(fn (CarbonInterface $day) => $day->isWeekday())
            ->toArray();
    }

    private function createAttendanceRecord(User $user, CarbonInterface $workedOn): void
    {
        $attendanceRecord = $user->attendanceRecords()->create([
            'worked_on' => $workedOn,
            'clock_in_at' => $this->randomTime(self::EARLIEST_CLOCK_IN, self::LATEST_CLOCK_IN),
            'clock_out_at' => $this->randomTime(self::EARLIEST_CLOCK_OUT, self::LATEST_CLOCK_OUT),
        ]);

        $attendanceRecord->breaks()->create(self::LUNCH_BREAK);

        if ($this->isChosenByChance(self::AFTERNOON_BREAK_PERCENT)) {
            $attendanceRecord->breaks()->create(self::AFTERNOON_BREAK);
        }
    }

    private function randomTime(string $earliest, string $latest): string
    {
        $earliestAt = Carbon::createFromTimeString($earliest);
        $rangeSeconds = $earliestAt->diffInSeconds(Carbon::createFromTimeString($latest));

        return $earliestAt->addSeconds(random_int(0, $rangeSeconds))->format('H:i:s');
    }

    private function isChosenByChance(int $percent): bool
    {
        return random_int(1, 100) <= $percent;
    }
}
