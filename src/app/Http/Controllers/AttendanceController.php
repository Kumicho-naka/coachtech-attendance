<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use App\Models\Attendance;
use App\Models\RestBreak;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $today = Carbon::today()->toDateString();

        $todayAttendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        $onBreak = false;
        if ($todayAttendance) {
            $onBreak = $todayAttendance->status === 'resting';
        }

        $currentDateTime = Carbon::now();

        return view('attendance.index', compact('todayAttendance', 'onBreak', 'currentDateTime'));
    }

    public function start()
    {
        $today = Carbon::today()->toDateString();

        try {
            Attendance::create([
                'user_id' => auth()->id(),
                'date' => $today,
                'start_time' => Carbon::now()->format('H:i:s'),
                'status' => 'working',
            ]);
        } catch (QueryException $e) {
            // 二重送信などで本日の勤怠が既にある場合（一意制約違反）は、最初の打刻を残す
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return redirect()->route('attendance.index')->with('message', '本日は既に出勤済みです。');
        }

        return redirect()->route('attendance.index');
    }

    public function breakStart()
    {
        return $this->stamp('working', function (Attendance $attendance) {
            RestBreak::create([
                'attendance_id' => $attendance->id,
                'start_time' => Carbon::now()->format('H:i:s'),
            ]);

            $attendance->update(['status' => 'resting']);
        });
    }

    public function breakEnd()
    {
        return $this->stamp('resting', function (Attendance $attendance) {
            $attendance->breaks()
                ->whereNull('end_time')
                ->update(['end_time' => Carbon::now()->format('H:i:s')]);

            $attendance->update(['status' => 'working']);
        });
    }

    public function end()
    {
        return $this->stamp('working', function (Attendance $attendance) {
            $attendance->update([
                'end_time' => Carbon::now()->format('H:i:s'),
                'status' => 'finished',
            ]);
        });
    }

    /**
     * 本日の勤怠が指定した状態のときだけ打刻する
     *
     * 連打や別タブからの送信で状態が食い違わないよう、行をロックしてから判定する。
     */
    private function stamp(string $requiredStatus, callable $callback)
    {
        $stamped = DB::transaction(function () use ($requiredStatus, $callback) {
            $attendance = Attendance::where('user_id', auth()->id())
                ->where('date', Carbon::today()->toDateString())
                ->lockForUpdate()
                ->first();

            if (!$attendance || $attendance->status !== $requiredStatus) {
                return false;
            }

            $callback($attendance);

            return true;
        });

        $redirect = redirect()->route('attendance.index');

        return $stamped ? $redirect : $redirect->with('message', '現在の状態ではこの打刻はできません。');
    }
}
