<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            // Mã của điện thoại đang giữ đội này (mỗi đội chỉ 1 điện thoại)
            $table->string('device_token', 64)->nullable()->after('bonus');
            // Lần cuối điện thoại đó liên lạc với server (để MC biết đội còn kết nối không)
            $table->timestamp('device_seen_at')->nullable()->after('device_token');
        });
    }

    public function down(): void
    {
        Schema::table('teams', fn (Blueprint $t) => $t->dropColumn(['device_token', 'device_seen_at']));
    }
};
