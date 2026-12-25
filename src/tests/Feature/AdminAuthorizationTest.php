<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createAttendance(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-01-05',
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
        ]);
    }

    /**
     * 一般ユーザーは管理者画面を閲覧できない
     */
    public function test_general_user_cannot_view_admin_pages(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $attendance = $this->createAttendance($other);

        $this->actingAs($user);

        $this->get('/admin/attendance/list')->assertForbidden();
        $this->get("/admin/attendance/{$attendance->id}")->assertForbidden();
        $this->get('/admin/staff/list')->assertForbidden();
        $this->get("/admin/attendance/staff/{$other->id}")->assertForbidden();
        $this->post("/admin/attendance/staff/{$other->id}/csv")->assertForbidden();
        $this->get('/admin/stamp_correction_request/list')->assertForbidden();
    }

    /**
     * 一般ユーザーは管理者用の更新処理で勤怠を変更できない
     */
    public function test_general_user_cannot_update_attendance_as_admin(): void
    {
        $attendance = $this->createAttendance($this->createUser());

        $this->actingAs($this->createUser())
            ->put("/admin/attendance/{$attendance->id}", [
                'start_time' => '01:00',
                'end_time' => '23:00',
                'remarks' => '不正な変更',
            ])
            ->assertForbidden();

        $this->assertSame('09:00:00', $attendance->fresh()->start_time);
    }

    /**
     * 一般ユーザーは自分の修正申請を承認できない
     */
    public function test_general_user_cannot_approve_own_request(): void
    {
        $user = $this->createUser();
        $attendance = $this->createAttendance($user);
        $correctionRequest = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'user_id' => $user->id,
            'start_time' => '05:00',
            'end_time' => '23:00',
            'remarks' => '自己承認',
            'status' => 'pending',
        ]);
        $url = "/admin/stamp_correction_request/approve/{$correctionRequest->id}";

        $this->actingAs($user);
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();

        $this->assertSame('pending', $correctionRequest->fresh()->status);
        $this->assertSame('09:00:00', $attendance->fresh()->start_time);
    }

    /**
     * 未ログインで管理者画面を開くと管理者ログインへ移動する
     */
    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin/attendance/list')->assertRedirect('/admin/login');
        $this->get('/attendance')->assertRedirect('/login');
    }
}
