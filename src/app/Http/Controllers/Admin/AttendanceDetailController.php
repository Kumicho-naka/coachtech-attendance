<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Http\Requests\AdminAttendanceUpdateRequest;

class AttendanceDetailController extends Controller
{
    public function show($id)
    {
        $attendance = Attendance::with(['user', 'breaks'])->findOrFail($id);

        // 休憩データに空の入力欄を1つ追加
        $breaksWithBlank = $attendance->breaks->toArray();
        $breaksWithBlank[] = null; // 空の休憩入力欄

        return view('admin.attendance.detail', compact('attendance', 'breaksWithBlank'));
    }

    public function update(AdminAttendanceUpdateRequest $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        $attendance->applyCorrection(
            $request->start_time,
            $request->end_time,
            $request->remarks,
            $request->input('breaks') ?? []
        );

        return redirect()->route('admin.attendance.list')->with('message', '勤怠情報を修正しました。');
    }
}
