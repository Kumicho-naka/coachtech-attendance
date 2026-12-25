<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'start_time',
        'end_time',
        'status',
        'remarks',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function breaks()
    {
        return $this->hasMany(RestBreak::class);
    }

    public function attendanceCorrectionRequests()
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }

    /**
     * 修正内容を勤怠と休憩にまとめて反映する（途中で失敗した場合はすべて取り消す）
     *
     * @param iterable $breaks start_time と end_time を持つ配列またはモデルの一覧
     */
    public function applyCorrection(?string $startTime, ?string $endTime, ?string $remarks, iterable $breaks): void
    {
        DB::transaction(function () use ($startTime, $endTime, $remarks, $breaks) {
            $this->update([
                'start_time' => $startTime,
                'end_time' => $endTime,
                'remarks' => $remarks,
                // 退勤忘れの修正後に「出勤中」「休憩中」のまま残らないようにする
                'status' => $endTime ? 'finished' : $this->status,
            ]);

            $this->breaks()->delete();

            foreach ($breaks as $break) {
                if (!empty($break['start_time']) && !empty($break['end_time'])) {
                    $this->breaks()->create([
                        'start_time' => $break['start_time'],
                        'end_time' => $break['end_time'],
                    ]);
                }
            }
        });
    }
}
