<?php

namespace App\Http\Requests;

class AttendanceUpdateRequest extends AttendanceCorrectionFormRequest
{
    protected function invalidWorkTimeError(): array
    {
        return ['start_time', '出勤時間が不適切な値です'];
    }
}
