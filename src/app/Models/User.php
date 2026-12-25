<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceCorrectionRequests()
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }

    /**
     * 指定した月の全日付と勤怠（ない日はnull）を返す
     */
    public function monthlyAttendances(Carbon $month): array
    {
        $attendances = $this->attendances()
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

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isGeneral()
    {
        return $this->role === 'general';
    }
}
