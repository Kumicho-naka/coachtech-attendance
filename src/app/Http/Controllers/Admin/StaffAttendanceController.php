<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesTargetDate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class StaffAttendanceController extends Controller
{
    use ResolvesTargetDate;

    public function show(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentDate = $this->resolveMonth($request);
        $allDates = $user->monthlyAttendances($currentDate);

        return view('admin.staff.attendance', compact('user', 'allDates', 'currentDate'));
    }

    public function exportCsv(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentDate = $this->resolveMonth($request);
        $allDates = $user->monthlyAttendances($currentDate);

        $filename = sprintf('%s_%d年%d月_勤怠データ.csv', str_replace(['/', '\\'], '_', $user->name), $currentDate->year, $currentDate->month);

        $callback = function () use ($allDates) {
            $stream = fopen('php://output', 'w');

            fprintf($stream, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // ヘッダー
            fputcsv($stream, ['日付', '出勤時刻', '退勤時刻', '休憩時間', 'ステータス', '備考']);

            foreach ($allDates as $dateData) {
                $attendance = $dateData['attendance'];
                $breakTime = $attendance ? $this->formatBreakTime($attendance->breakMinutes()) : '';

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
     * Excelで数式として実行されないよう、記号で始まる文字列の先頭に「'」を付ける
     */
    private function escapeCsvFormula(string $value): string
    {
        return preg_match('/\A[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function formatBreakTime(int $minutes): string
    {
        return sprintf('%d時間%d分', intdiv($minutes, 60), $minutes % 60);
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
