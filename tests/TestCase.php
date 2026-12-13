<?php

namespace Tests;

use App\Models\Article;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): User
    {
        return $this->makeUser('admin', 'admin');
    }

    protected function editor(): User
    {
        return $this->makeUser('editor', 'editor');
    }

    protected function makeUser(string $roleSlug, string $name = 'tester', array $attributes = []): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => $roleSlug === 'admin' ? '超级管理员' : '栏目编辑']
        );

        return User::create(array_merge([
            'name' => $name,
            'email' => $name.'@news.test',
            'password' => 'password123',
            'role_id' => $role->id,
            'is_active' => true,
        ], $attributes));
    }

    protected function category(string $name = '测试栏目'): Category
    {
        return Category::firstOrCreate(
            ['slug' => 'cat-'.md5($name)],
            ['name' => $name, 'sort' => 0]
        );
    }

    protected function article(array $attributes = []): Article
    {
        $categoryId = $attributes['category_id'] ?? $this->category()->id;

        return Article::create(array_merge([
            'title' => '一篇测试文章',
            'slug' => 'test-article-'.uniqid(),
            'excerpt' => '摘要',
            'content' => '这是一段用于测试的正文内容，长度足够。',
            'author' => '测试作者',
            'category_id' => $categoryId,
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ], $attributes));
    }

    protected function assertBcrypt(string $hash): void
    {
        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertTrue(Hash::isHashed($hash));
        $this->assertNotSame(md5('password123'), $hash);
    }
}