<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * テーブル作成時の指定方法の誤りで作成されていなかった外部キーを追加する
 */
class AddForeignKeysToBreakCorrectionRequestsTable extends Migration
{
    public function up()
    {
        // 外部キーを追加できるよう、参照先が存在しないデータを先に整理する
        DB::table('break_correction_requests')
            ->whereNotIn('attendance_correction_request_id', DB::table('attendance_correction_requests')->select('id'))
            ->delete();
        DB::table('break_correction_requests')
            ->whereNotNull('break_id')
            ->whereNotIn('break_id', DB::table('breaks')->select('id'))
            ->update(['break_id' => null]);

        Schema::table('break_correction_requests', function (Blueprint $table) {
            $table->foreign('attendance_correction_request_id', 'fk_break_corrections_att_correction_req')
                ->references('id')->on('attendance_correction_requests')->cascadeOnDelete();
            // 承認時に元の休憩は作り直されるため、申請の履歴が消えないようnullにする
            $table->foreign('break_id', 'fk_break_corrections_break')
                ->references('id')->on('breaks')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('break_correction_requests', function (Blueprint $table) {
            $table->dropForeign('fk_break_corrections_att_correction_req');
            $table->dropForeign('fk_break_corrections_break');
        });
    }
}
