<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesTargetDate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Carbon\Carbon;

class StaffAttendanceController extends Controller
{
    use ResolvesTargetDate;

    public function show(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentDate = $this->resolveMonth($request);
        $allDates = $this->monthlyAttendances($user, $currentDate);

        return view('admin.staff.attendance', compact('user', 'allDates', 'currentDate'));
    }

    public function exportCsv(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentDate = $this->resolveMonth($request);
        $allDates = $this->monthlyAttendances($user, $currentDate);

        $filename = sprintf('%s_%d年%d月_勤怠データ.csv', str_replace(['/', '\\'], '_', $user->name), $currentDate->year, $currentDate->month);

        $callback = function () use ($allDates) {
            $stream = fopen('php://output', 'w');

            fprintf($stream, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // ヘッダー
            fputcsv($stream, ['日付', '出勤時刻', '退勤時刻', '休憩時間', 'ステータス', '備考']);

            foreach ($allDates as $dateData) {
                $attendance = $dateData['attendance'];
                $breakTime = $attendance ? $this->calculateBreakTime($attendance->breaks) : '';

                fputcsv($stream, [
                    $dateData['date'],
                    $attendance && $attendance->start_time ? $attendance->start_time : '',
                    $attendance && $attendance->end_time ? $attendance->end_time : '',
                    $breakTime,
                    $attendance ? $this->getStatusLabel($attendance->status) : '',
                    $attendance && $attendance->remarks ? $this->escapeCsvFormula($attendance->remarks) : '',
                ]);
            }

            fclose($stream);
        };

        return response()->streamDownload($callback, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * 指定した月の全日付と勤怠（ない日はnull）を返す
     */
    private function monthlyAttendances(User $user, Carbon $month): array
    {
        $attendances = $user->attendances()
            ->whereYear('date', $month->year)
            ->whereMonth('date', $month->month)
            ->with('breaks')
            ->get()
            ->keyBy(fn ($attendance) => $attendance->date->format('Y-m-d'));

        $allDates = [];
        for ($day = 1; $day <= $month->daysInMonth; $day++) {
            $date = $month->copy()->day($day)->format('Y-m-d');
            $allDates[] = ['date' => $date, 'attendance' => $attendances->get($date)];
        }

        return $allDates;
    }

    /**
     * Excelで数式として実行されないよう、記号で始まる文字列の先頭に「'」を付ける
     */
    private function escapeCsvFormula(string $value): string
    {
        return preg_match('/\A[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function calculateBreakTime($breaks)
    {
        $totalMinutes = 0;

        foreach ($breaks as $break) {
            if ($break->start_time && $break->end_time) {
                $start = Carbon::parse($break->start_time);
                $end = Carbon::parse($break->end_time);
                $totalMinutes += $end->diffInMinutes($start);
            }
        }

        $hours = floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;

        return sprintf('%d時間%d分', $hours, $minutes);
    }

    private function getStatusLabel($status)
    {
        $labels = [
            'outside' => '勤務外',
            'working' => '出勤中',
            'resting' => '休憩中',
            'finished' => '退勤済',
        ];

        return $labels[$status] ?? '';
    }
}
