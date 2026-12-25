<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesTargetDate;
use Illuminate\Http\Request;

class AttendanceListController extends Controller
{
    use ResolvesTargetDate;

    public function index(Request $request)
    {
        $currentDate = $this->resolveMonth($request);
        $allDates = auth()->user()->monthlyAttendances($currentDate);

        return view('attendance.list', compact('allDates', 'currentDate'));
    }
}
