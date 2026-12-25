<?php

namespace App\Models;

use Carbon\Carbon;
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
     * 休憩の合計（分）
     */
    public function breakMinutes(): int
    {
        return $this->breaks
            ->filter(fn ($break) => $break->start_time && $break->end_time)
            ->sum(fn ($break) => Carbon::parse($break->end_time)->diffInMinutes(Carbon::parse($break->start_time)));
    }

    /**
     * 休憩の合計（例: 1:05）
     */
    public function getBreakTimeAttribute(): string
    {
        return $this->formatMinutes($this->breakMinutes());
    }

    /**
     * 休憩を除いた勤務時間（例: 7:45）。退勤していない場合は空文字
     */
    public function getWorkTimeAttribute(): string
    {
        if (!$this->start_time || !$this->end_time) {
            return '';
        }

        $minutes = Carbon::parse($this->end_time)->diffInMinutes(Carbon::parse($this->start_time));

        return $this->formatMinutes(max(0, $minutes - $this->breakMinutes()));
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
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
