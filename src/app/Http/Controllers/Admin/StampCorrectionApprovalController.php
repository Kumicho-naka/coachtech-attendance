<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\AttendanceCorrectionRequest;
use Carbon\Carbon;

class StampCorrectionApprovalController extends Controller
{
    public function show($id)
    {
        $correctionRequest = AttendanceCorrectionRequest::with([
            'user',
            'attendance',
            'breakCorrectionRequests'
        ])->findOrFail($id);

        // 休憩データを配列に変換
        $breaks = $correctionRequest->breakCorrectionRequests->toArray();

        // 休憩の数が3未満の場合、空の休憩を追加
        $breakCount = count($breaks);
        for ($i = $breakCount; $i < 3; $i++) {
            $breaks[] = [
                'start_time' => null,
                'end_time' => null,
            ];
        }

        return view('admin.requests.detail', [
            'request' => $correctionRequest,
            'breaks' => $breaks
        ]);
    }

    public function approve($id)
    {
        $approved = DB::transaction(function () use ($id) {
            $correctionRequest = AttendanceCorrectionRequest::lockForUpdate()->findOrFail($id);

            // 承認済みの申請を再度反映すると、その後の修正を上書きしてしまうため処理しない
            if ($correctionRequest->status !== 'pending') {
                return false;
            }

            $correctionRequest->attendance->applyCorrection(
                $correctionRequest->start_time,
                $correctionRequest->end_time,
                $correctionRequest->remarks,
                $correctionRequest->breakCorrectionRequests
            );

            $correctionRequest->update([
                'status' => 'approved',
                'approved_at' => Carbon::now(),
                'approved_by' => auth()->id(),
            ]);

            return true;
        });

        return redirect()->route('admin.stamp-correction-request.list')
            ->with('message', $approved ? '修正申請を承認しました。' : 'この修正申請は既に承認済みです。');
    }
}
