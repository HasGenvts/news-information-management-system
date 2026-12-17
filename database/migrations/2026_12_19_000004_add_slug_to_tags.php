<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 标签页需要可读的 URL，给 tags 补上 slug 并回填历史数据。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->string('slug', 80)->nullable()->after('name');
        });

        $used = [];

        foreach (DB::table('tags')->orderBy('id')->get(['id', 'name']) as $tag) {
            $base = Str::slug((string) $tag->name);

            // 中文标签 Str::slug 会得到空串，退回 id 保证唯一可读
            if ($base === '') {
                $base = 'tag-'.$tag->id;
            }

            $slug = $base;
            $i = 2;
            while (isset($used[$slug])) {
                $slug = $base.'-'.$i++;
            }

            $used[$slug] = true;
            DB::table('tags')->where('id', $tag->id)->update(['slug' => $slug]);
        }

        Schema::table('tags', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
