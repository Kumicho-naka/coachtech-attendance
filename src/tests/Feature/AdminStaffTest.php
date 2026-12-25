<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 管理者ユーザーが全一般ユーザーの「氏名」「メールアドレス」を確認できる
     */
    public function test_admin_can_view_all_staff_list(): void
    {
        $admin = $this->createAdmin();
        $user1 = $this->createUser(['name' => 'テスト太郎', 'email' => 'test1@example.com']);
        $user2 = $this->createUser(['name' => 'テスト花子', 'email' => 'test2@example.com']);

        $response = $this->actingAs($admin)->get('/admin/staff/list');

        $response->assertStatus(200);
        $response->assertSee('テスト太郎');
        $response->assertSee('test1@example.com');
        $response->assertSee('テスト花子');
        $response->assertSee('test2@example.com');
    }

    /**
     * ユーザーの勤怠情報が正しく表示される
     */
    public function test_admin_can_view_staff_attendance_list(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createUser(['name' => 'テスト太郎']);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => Carbon::now()->subHours(8),
            'end_time' => Carbon::now(),
            'status' => 'finished',
        ]);

        $response = $this->actingAs($admin)->get("/admin/attendance/staff/{$user->id}");

        $response->assertStatus(200);
        $response->assertSee('テスト太郎');
        $response->assertSee($attendance->start_time->format('H:i'));
        $response->assertSee($attendance->end_time->format('H:i'));
    }

    /**
     * 「前月」を押下した時に表示月の前月の情報が表示される
     */
    public function test_admin_can_navigate_staff_attendance_to_previous_month(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createUser();
        $lastMonth = Carbon::now()->subMonth();

        Attendance::create([
            'user_id' => $user->id,
            'date' => $lastMonth,
            'start_time' => $lastMonth->copy()->setTime(9, 0),
            'end_time' => $lastMonth->copy()->setTime(18, 0),
            'status' => 'finished',
        ]);

        $response = $this->actingAs($admin)->get("/admin/attendance/staff/{$user->id}?year={$lastMonth->year}&month={$lastMonth->month}");

        $response->assertStatus(200);
        $response->assertSee('前月');
        $response->assertSee('翌月');
    }

    /**
     * 「翌月」を押下した時に表示月の前月の情報が表示される
     */
    public function test_admin_can_navigate_staff_attendance_to_next_month(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createUser();
        $nextMonth = Carbon::now()->addMonth();

        $response = $this->actingAs($admin)->get("/admin/attendance/staff/{$user->id}?year={$nextMonth->year}&month={$nextMonth->month}");

        $response->assertStatus(200);
        $response->assertSee('前月');
        $response->assertSee('翌月');
    }

    /**
     * 「詳細」を押下すると、その日の勤怠詳細画面に遷移する
     */
    public function test_admin_can_navigate_to_attendance_detail_from_staff_page(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createUser();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => Carbon::today(),
            'start_time' => Carbon::now()->subHours(8),
            'end_time' => Carbon::now(),
            'status' => 'finished',
        ]);

        $response = $this->actingAs($admin)->get("/admin/attendance/{$attendance->id}");

        $response->assertStatus(200);
    }

    /**
     * 日付や年月の指定が不正な場合は今日・今月を表示する
     */
    public function test_invalid_date_shows_current_date(): void
    {
        $user = $this->createUser();
        $this->actingAs($this->createAdmin());

        $this->get('/admin/attendance/list?date=abc')->assertOk()->assertSee(Carbon::today()->format('Y/m/d'));
        $this->get('/admin/attendance/list?date=2026-02-31')->assertOk()->assertSee(Carbon::today()->format('Y/m/d'));
        $this->get("/admin/attendance/staff/{$user->id}?month=abc")->assertOk()->assertSee(Carbon::now()->format('Y/m'));
    }

    /**
     * CSVに対象月の勤怠が出力され、数式として実行される文字列は無効化される
     */
    public function test_admin_can_export_staff_attendance_csv(): void
    {
        $user = $this->createUser(['name' => '山田/太郎']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-01-05',
            'start_time' => '09:00',
            'end_time' => '18:00',
            'status' => 'finished',
            'remarks' => '=1+1',
        ]);
        $attendance->breaks()->create(['start_time' => '12:00', 'end_time' => '13:00']);

        // 画面では休憩1時間を引いた勤務時間が表示される
        $this->actingAs($this->createAdmin())
            ->get("/admin/attendance/staff/{$user->id}?year=2026&month=1")
            ->assertSee('8:00');

        $response = $this->actingAs($this->createAdmin())
            ->post("/admin/attendance/staff/{$user->id}/csv", ['year' => 2026, 'month' => 1]);

        $response->assertOk();
        $this->assertStringContainsString(
            rawurlencode('山田_太郎_2026年1月_勤怠データ.csv'),
            $response->headers->get('Content-Disposition')
        );

        $lines = explode("\n", trim($response->streamedContent()));
        $this->assertCount(32, $lines); // 見出し + 31日分
        $this->assertSame("2026-01-05,09:00:00,18:00:00,1時間0分,退勤済,'=1+1", $lines[5]);
    }
}
