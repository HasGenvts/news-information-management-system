<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 细粒度权限（权限点 × 角色）、操作审计，以及账号的登录/下线字段。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('label', 80);
            $table->string('group', 40)->default('通用');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->unique(['permission_id', 'role_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 60)->nullable();
            $table->string('action', 60);
            $table->string('target_type', 60)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('description', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['action', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->timestamp('force_logout_at')->nullable()->after('last_login_ip');
        });

        $now = now();

        $permissions = [
            ['articles.view', '查看文章', '内容', 10],
            ['articles.create', '新建文章', '内容', 20],
            ['articles.edit', '编辑文章', '内容', 30],
            ['articles.publish', '发布 / 定时发布', '内容', 40],
            ['articles.delete', '删除文章（进回收站）', '内容', 50],
            ['comments.moderate', '审核与回复评论', '内容', 60],
            ['tags.manage', '管理标签', '内容', 70],
            ['collections.manage', '管理专题', '内容', 80],
            ['media.manage', '使用媒体库', '内容', 90],
            ['categories.manage', '管理栏目', '结构', 100],
            ['users.manage', '管理账号', '结构', 110],
            ['roles.manage', '管理角色与权限', '结构', 120],
            ['settings.manage', '修改站点设置', '运营', 130],
            ['subscribers.manage', '管理订阅用户', '运营', 140],
            ['banned.manage', '维护敏感词', '运营', 150],
            ['trash.manage', '回收站恢复 / 彻底删除', '运营', 160],
            ['audit.view', '查看操作审计', '运营', 170],
        ];

        foreach ($permissions as [$key, $label, $group, $sort]) {
            DB::table('permissions')->insert([
                'key' => $key,
                'label' => $label,
                'group' => $group,
                'sort' => $sort,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $adminId = DB::table('roles')->where('slug', 'admin')->value('id');
        $editorId = DB::table('roles')->where('slug', 'editor')->value('id');
        $all = DB::table('permissions')->pluck('id');

        // 超管拿全部；编辑沿用改造前的实际能力：写稿、审评论、管标签/专题/媒体
        $editorKeys = [
            'articles.view', 'articles.create', 'articles.edit', 'articles.publish',
            'comments.moderate', 'tags.manage', 'collections.manage', 'media.manage',
        ];

        foreach ($all as $permissionId) {
            if ($adminId) {
                DB::table('permission_role')->insert([
                    'permission_id' => $permissionId,
                    'role_id' => $adminId,
                ]);
            }
        }

        if ($editorId) {
            $editorIds = DB::table('permissions')->whereIn('key', $editorKeys)->pluck('id');

            foreach ($editorIds as $permissionId) {
                DB::table('permission_role')->insert([
                    'permission_id' => $permissionId,
                    'role_id' => $editorId,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['last_login_at', 'last_login_ip', 'force_logout_at']);
        });

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
    }
};
