<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('preview_token', 64)->nullable()->unique()->after('slug');
            $table->softDeletes();
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('article_id')
                ->constrained('comments')->nullOnDelete();
            $table->boolean('is_staff')->default(false)->after('is_approved');
            $table->boolean('is_flagged')->default(false)->after('is_staff');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['preview_token']);
            $table->dropColumn('preview_token');
            $table->dropSoftDeletes();
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn(['parent_id', 'is_staff', 'is_flagged']);
            $table->dropSoftDeletes();
        });
    }
};
