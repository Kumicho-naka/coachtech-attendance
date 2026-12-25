<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Attendance;
use App\Models\RestBreak;
use App\Models\AttendanceCorrectionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class CorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 出勤時間が退勤時間より後になっている場合、エラーメッセージが表示される
     */
    public function test_validation_fails_when_start_time_after_end_time(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        $response = $this->actingAs($user)->post("/attendance/detail/{$attendance->id}", [
            'start_time' => '18:00',
            'end_time' => '09:00',
            'remarks' => '修正理由',
        ]);

        $response->assertSessionHasErrors('start_time');

        // メッセージ内容を確認
        $response = $this->actingAs($user)->get("/attendance/detail/{$attendance->id}");
        $response->assertSee('出勤時間が不適切な値です');
    }

    /**
     * 休憩開始時間が退勤時間より後になっている場合、エラーメッセージが表示される
     */
    public function test_validation_fails_when_break_start_after_end_time(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        $break = RestBreak::create([
            'attendance_id' => $attendance->id,
            'start_time' => '12:00',
            'end_time' => '13:00',
        ]);

        $response = $this->actingAs($user)->post("/attendance/detail/{$attendance->id}", [
            'start_time' => '09:00',
            'end_time' => '18:00',
            'breaks' => [
                [
                    'id' => $break->id,
                    'start_time' => '19:00',
                    'end_time' => '20:00',
                ]
            ],
            'remarks' => '修正理由',
        ]);

        $response->assertSessionHasErrors('breaks.0.start_time');

        // メッセージ内容を確認
        $response = $this->actingAs($user)->get("/attendance/detail/{$attendance->id}");
        $response->assertSee('休憩時間が不適切な値です');
    }

    /**
     * 休憩終了時間が退勤時間より後になっている場合、エラーメッセージが表示される
     */
    public function test_validation_fails_when_break_end_after_end_time(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        $break = RestBreak::create([
            'attendance_id' => $attendance->id,
            'start_time' => '12:00',
            'end_time' => '13:00',
        ]);

        $response = $this->actingAs($user)->post("/attendance/detail/{$attendance->id}", [
            'start_time' => '09:00',
            'end_time' => '18:00',
            'breaks' => [
                [
                    'id' => $break->id,
                    'start_time' => '17:00',
                    'end_time' => '19:00',
                ]
            ],
            'remarks' => '修正理由',
        ]);

        $response->assertSessionHasErrors('breaks.0.end_time');

        // メッセージ内容を確認
        $response = $this->actingAs($user)->get("/attendance/detail/{$attendance->id}");
        $response->assertSee('休憩時間もしくは退勤時間が不適切な値です');
    }

    /**
     * 備考欄が未入力の場合のエラーメッセージが表示される
     */
    public function test_validation_fails_without_remarks(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        $response = $this->actingAs($user)->post("/attendance/detail/{$attendance->id}", [
            'start_time' => '09:30',
            'end_time' => '18:30',
            'remarks' => '',
        ]);

        $response->assertSessionHasErrors('remarks');

        // メッセージ内容を確認
        $response = $this->actingAs($user)->get("/attendance/detail/{$attendance->id}");
        $response->assertSee('備考を記入してください');
    }

    /**
     * 修正申請を送信できる
     */
    public function test_can_submit_correction_request(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        $response = $this->actingAs($user)->post("/attendance/detail/{$attendance->id}", [
            'start_time' => '09:30',
            'end_time' => '18:30',
            'remarks' => '修正理由',
        ]);

        $response->assertRedirect(route('stamp-correction-request.list'));
        $this->get(route('stamp-correction-request.list'))->assertSee('修正申請を送信しました。');

        $this->assertDatabaseHas('attendance_correction_requests', [
            'attendance_id' => $attendance->id,
            'user_id' => $user->id,
            'start_time' => '09:30:00',
            'end_time' => '18:30:00',
            'remarks' => '修正理由',
            'status' => 'pending',
        ]);
    }

    /**
     * ユーザーは自分の承認待ち申請一覧を閲覧できる
     */
    public function test_user_can_view_pending_requests(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'user_id' => $user->id,
            'start_time' => '10:00',
            'end_time' => '19:00',
            'remarks' => '修正理由',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->get('/stamp_correction_request/list?status=pending');

        $response->assertStatus(200);
        $response->assertSee('承認待ち');
    }

    /**
     * ユーザーは自分の承認済み申請一覧を閲覧できる
     */
    public function test_user_can_view_approved_requests(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'user_id' => $user->id,
            'start_time' => '10:00',
            'end_time' => '19:00',
            'remarks' => '修正理由',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($user)->get('/stamp_correction_request/list?status=approved');

        $response->assertStatus(200);
        $response->assertSee('承認済み');
    }

    /**
     * 申請詳細ページに遷移できる
     */
    public function test_can_navigate_to_request_detail(): void
    {
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);

        // 承認待ちの申請を作成
        $request = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'user_id' => $user->id,
            'start_time' => '10:00',
            'end_time' => '19:00',
            'remarks' => '修正理由',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->get("/attendance/detail/{$attendance->id}");

        $response->assertStatus(200);
        $response->assertSee('承認待ちのため修正はできません');
    }

    /**
     * 承認待ちの申請がある勤怠には、重ねて申請できない
     */
    public function test_cannot_submit_while_request_is_pending(): void
    {
        $user = $this->createUser();
        $attendance = $this->createFinishedAttendance($user);
        $input = ['start_time' => '09:30', 'end_time' => '18:30', 'remarks' => '修正理由'];

        $this->actingAs($user);
        $this->post("/attendance/detail/{$attendance->id}", $input);
        $this->post("/attendance/detail/{$attendance->id}", $input)
            ->assertSessionHas('message', '承認待ちの申請があるため、新しい申請はできません。');

        $this->assertDatabaseCount('attendance_correction_requests', 1);
    }

    /**
     * 不正な時刻や不足のある入力では申請できない
     *
     * @dataProvider invalidInputProvider
     */
    public function test_invalid_input_is_rejected(array $input, string $errorKey): void
    {
        $user = $this->createUser();
        $attendance = $this->createFinishedAttendance($user);

        $this->actingAs($user)
            ->post("/attendance/detail/{$attendance->id}", array_merge([
                'start_time' => '09:00',
                'end_time' => '18:00',
                'remarks' => '修正理由',
            ], $input))
            ->assertSessionHasErrors($errorKey);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }

    public function invalidInputProvider(): array
    {
        return [
            '存在しない分' => [['start_time' => '09:60'], 'start_time'],
            '24時以降の出勤' => [['start_time' => '25:00', 'end_time' => '26:00'], 'start_time'],
            '24時以降の退勤' => [['end_time' => '24:00'], 'end_time'],
            '出勤が空' => [['start_time' => ''], 'start_time'],
            '退勤が空' => [['end_time' => ''], 'end_time'],
            '休憩が24時以降' => [['breaks' => [['start_time' => '12:00', 'end_time' => '99:99']]], 'breaks.0.end_time'],
            '休憩の開始と終了が逆' => [['breaks' => [['start_time' => '13:00', 'end_time' => '12:00']]], 'breaks.0.end_time'],
            '休憩の終了が空' => [['breaks' => [['start_time' => '12:00', 'end_time' => '']]], 'breaks.0.end_time'],
            '休憩が出勤より前' => [['breaks' => [['start_time' => '08:00', 'end_time' => '10:00']]], 'breaks.0.start_time'],
            '備考が長すぎる' => [['remarks' => str_repeat('あ', 1001)], 'remarks'],
        ];
    }

    /**
     * 画面からは送信されない形式の入力は400エラーになる
     */
    public function test_malformed_input_returns_bad_request(): void
    {
        $user = $this->createUser();
        $attendance = $this->createFinishedAttendance($user);
        $url = "/attendance/detail/{$attendance->id}";

        $this->actingAs($user);
        $this->post($url, ['start_time' => ['09:00'], 'remarks' => '修正理由'])->assertStatus(400);
        $this->post($url, ['breaks' => 'abc', 'remarks' => '修正理由'])->assertStatus(400);
    }

    /**
     * 他人の休憩や存在しない休憩を指定した申請はできない
     */
    public function test_cannot_specify_break_of_other_attendance(): void
    {
        $user = $this->createUser();
        $attendance = $this->createFinishedAttendance($user);
        $otherBreak = $this->createFinishedAttendance($this->createUser())
            ->breaks()->create(['start_time' => '12:00', 'end_time' => '13:00']);

        $this->actingAs($user);
        foreach ([$otherBreak->id, 999999] as $breakId) {
            $this->post("/attendance/detail/{$attendance->id}", [
                'start_time' => '09:00',
                'end_time' => '18:00',
                'breaks' => [['id' => $breakId, 'start_time' => '12:00', 'end_time' => '13:00']],
                'remarks' => '修正理由',
            ])->assertSessionHasErrors('breaks.0.start_time');
        }

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }

    /**
     * 1分未満の休憩（画面上は開始と終了が同時刻）があっても申請できる
     */
    public function test_can_submit_with_break_shorter_than_one_minute(): void
    {
        $user = $this->createUser();
        $attendance = $this->createFinishedAttendance($user);
        $break = $attendance->breaks()->create(['start_time' => '12:00:10', 'end_time' => '12:00:40']);

        $this->actingAs($user)->post("/attendance/detail/{$attendance->id}", [
            'start_time' => '09:00',
            'end_time' => '18:00',
            'breaks' => [
                ['id' => $break->id, 'start_time' => '12:00', 'end_time' => '12:00'],
                ['start_time' => '', 'end_time' => ''],
            ],
            'remarks' => '修正理由',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('break_correction_requests', 1);
    }

    private function createFinishedAttendance(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-01-05',
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);
    }
}
