<?php

namespace App\Http\Requests;

use App\Models\RestBreak;
use Illuminate\Foundation\Http\FormRequest;

/**
 * 勤怠の修正（一般ユーザーの申請・管理者の直接修正）に共通する入力チェック
 */
abstract class AttendanceCorrectionFormRequest extends FormRequest
{
    // 00:00〜23:59（秒付きも許可）
    private const TIME_RULE = 'regex:/\A([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?\z/';

    private const BREAK_START_ERROR = '休憩時間が不適切な値です';
    private const BREAK_END_ERROR = '休憩時間もしくは退勤時間が不適切な値です';

    /**
     * 出勤時間が退勤時間より後の場合の [項目名, メッセージ]
     */
    abstract protected function invalidWorkTimeError(): array;

    public function authorize()
    {
        return true;
    }

    /**
     * 画面からは送信されない形式（時刻が配列など）は、入力エラーではなく不正なリクエストとして扱う
     */
    protected function prepareForValidation()
    {
        $breaks = $this->input('breaks') ?? [];
        abort_unless(is_array($breaks), 400);

        $values = [$this->input('start_time'), $this->input('end_time'), $this->input('remarks')];
        foreach ($breaks as $break) {
            abort_unless(is_array($break), 400);
            array_push($values, $break['id'] ?? null, $break['start_time'] ?? null, $break['end_time'] ?? null);
        }

        foreach ($values as $value) {
            abort_if(is_array($value), 400);
        }
    }

    public function rules()
    {
        return [
            'start_time' => ['required', self::TIME_RULE],
            'end_time' => ['required', self::TIME_RULE],
            'breaks.*.start_time' => ['nullable', self::TIME_RULE],
            'breaks.*.end_time' => ['nullable', self::TIME_RULE],
            'remarks' => ['required', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $errors = $validator->errors();

            if ($errors->hasAny(['start_time', 'end_time'])) {
                return;
            }

            $startTime = $this->toHourMinute($this->input('start_time'));
            $endTime = $this->toHourMinute($this->input('end_time'));

            if ($startTime > $endTime) {
                $errors->add(...$this->invalidWorkTimeError());
            }

            $ownBreakIds = RestBreak::where('attendance_id', $this->route('id'))->pluck('id');

            foreach ($this->input('breaks') ?? [] as $index => $break) {
                $startKey = "breaks.{$index}.start_time";
                $endKey = "breaks.{$index}.end_time";

                if ($errors->hasAny([$startKey, $endKey])) {
                    continue;
                }

                $breakStart = $this->toHourMinute($break['start_time'] ?? null);
                $breakEnd = $this->toHourMinute($break['end_time'] ?? null);

                // 空の休憩はスキップ
                if ($breakStart === null && $breakEnd === null) {
                    continue;
                }

                // 別の勤怠の休憩や、既に削除された休憩は指定できない
                if (!empty($break['id']) && !$ownBreakIds->contains($break['id'])) {
                    $errors->add($startKey, '休憩の情報が更新されています。画面を開き直してください');
                    continue;
                }

                if ($breakStart === null || $breakStart < $startTime || $breakStart > $endTime) {
                    $errors->add($startKey, self::BREAK_START_ERROR);
                }

                // 1分未満の休憩は画面上で開始と終了が同じ時刻になるため、同時刻は許可する
                if ($breakEnd === null || ($breakStart !== null && $breakEnd < $breakStart) || $breakEnd > $endTime) {
                    $errors->add($endKey, self::BREAK_END_ERROR);
                }
            }
        });
    }

    public function messages()
    {
        return [
            'start_time.required' => '出勤時間を入力してください',
            'start_time.regex' => '出勤時間が不適切な値です',
            'end_time.required' => '退勤時間を入力してください',
            'end_time.regex' => '退勤時間が不適切な値です',
            'breaks.*.start_time.regex' => self::BREAK_START_ERROR,
            'breaks.*.end_time.regex' => self::BREAK_END_ERROR,
            'remarks.required' => '備考を記入してください',
            'remarks.max' => '備考は1000文字以内で記入してください',
        ];
    }

    /**
     * 秒を除き、画面の表示と同じ「時:分」にそろえて比較する
     */
    private function toHourMinute(?string $time): ?string
    {
        return $time === null || $time === '' ? null : substr($time, 0, 5);
    }
}
