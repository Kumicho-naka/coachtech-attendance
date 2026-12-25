<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

trait ResolvesTargetDate
{
    /**
     * 表示する月の1日を返す（年月の指定がない、または不正な場合は今月）
     */
    protected function resolveMonth(Request $request): Carbon
    {
        $now = Carbon::now();
        $input = [
            'year' => $request->input('year', $now->year),
            'month' => $request->input('month', $now->month),
        ];

        $validator = Validator::make($input, [
            'year' => 'required|integer|between:2000,2100',
            'month' => 'required|integer|between:1,12',
        ]);

        return $validator->fails()
            ? $now->startOfMonth()
            : Carbon::create((int) $input['year'], (int) $input['month'], 1);
    }

    /**
     * 表示する日を返す（日付の指定がない、または不正な場合は今日）
     */
    protected function resolveDate(Request $request): Carbon
    {
        $input = ['date' => $request->input('date')];
        $validator = Validator::make($input, ['date' => 'required|date_format:Y-m-d']);

        return $validator->fails() ? Carbon::today() : Carbon::parse($input['date']);
    }
}
