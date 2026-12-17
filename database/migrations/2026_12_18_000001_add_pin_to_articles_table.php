<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // 置顶标记 + 置顶时间（多条置顶时按置顶时间倒序，先置顶的在前）
            $table->boolean('is_pinned')->default(false)->after('views');
            $table->timestamp('pinned_at')->nullable()->after('is_pinned');

            $table->index(['is_pinned', 'pinned_at']);
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['is_pinned', 'pinned_at']);
            $table->dropColumn(['is_pinned', 'pinned_at']);
        });
    }
};
