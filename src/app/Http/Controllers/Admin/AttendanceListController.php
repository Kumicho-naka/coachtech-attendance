<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesTargetDate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Attendance;

class AttendanceListController extends Controller
{
    use ResolvesTargetDate;

    public function index(Request $request)
    {
        $currentDate = $this->resolveDate($request);

        // その日の勤怠データを取得
        $attendances = Attendance::where('date', $currentDate->toDateString())
            ->with(['user', 'breaks'])
            ->orderBy('user_id', 'asc')
            ->get()
            ->keyBy('user_id'); // user_idをキーにする

        // 全ての一般ユーザーを取得
        $users = \App\Models\User::where('role', 'general')
            ->orderBy('id', 'asc')
            ->get();

        // 全ユーザーのデータを生成
        $allUserAttendances = [];
        foreach ($users as $user) {
            $allUserAttendances[] = [
                'user' => $user,
                'attendance' => $attendances->get($user->id), // 勤怠データがあればそれを使用、なければnull
            ];
        }

        return view('admin.attendance.index', compact('allUserAttendances', 'currentDate'));
    }
}
