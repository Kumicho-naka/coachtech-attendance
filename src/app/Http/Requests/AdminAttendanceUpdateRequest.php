<?php

namespace App\Http\Requests;

class AdminAttendanceUpdateRequest extends AttendanceCorrectionFormRequest
{
    protected function invalidWorkTimeError(): array
    {
        return ['end_time', '出勤時間もしくは退勤時間が不適切な値です'];
    }
}
