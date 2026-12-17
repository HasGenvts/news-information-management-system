<?php

use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\AuditController as AdminAuditController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CollectionController as AdminCollectionController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\OpsController as AdminOpsController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\TrashController as AdminTrashController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordSetupController;
use App\Http\Controllers\SubscriberController;
use Illuminate\Support\Facades\Route;

// ---------- 前台 ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/category/{category:slug}', [HomeController::class, 'index'])->name('categories.show');
Route::get('/tag/{tag:slug}', [HomeController::class, 'tag'])->name('tags.show');
Route::get('/author/{user}', [HomeController::class, 'author'])->name('authors.show');
Route::get('/collection/{collection:slug}', [HomeController::class, 'collection'])->name('collections.show');
Route::get('/search', [HomeController::class, 'index'])->name('search');
Route::get('/article/{slug}', [HomeController::class, 'show'])->name('articles.show');
Route::get('/preview/{token}', [HomeController::class, 'preview'])->name('articles.preview');
Route::get('/api/suggest', [HomeController::class, 'suggest'])->name('api.suggest');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::post('/article/{slug}/comments', [CommentController::class, 'store'])
    ->middleware('throttle:8,1')
    ->name('comments.store');

Route::post('/subscribe', [SubscriberController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('subscribe.store');
Route::get('/unsubscribe/{token}', [SubscriberController::class, 'unsubscribe'])->name('subscribe.unsubscribe');

// ---------- 登录 ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- 一次性设密链接（签名 24 小时有效） ----------
Route::middleware('signed')->group(function () {
    Route::get('/password/set/{user}', [PasswordSetupController::class, 'edit'])->name('password.set');
    Route::post('/password/set/{user}', [PasswordSetupController::class, 'update'])->name('password.set.update');
});

// ---------- 后台 ----------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'session.fresh', 'role:admin,editor'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('search', AdminSearchController::class)->name('search');

    // 文章：看 / 建 / 改 / 删 / 发布 分开授权，编辑可以写稿但不能删
    Route::get('articles', [AdminArticleController::class, 'index'])->middleware('perm:articles.view')->name('articles.index');
    Route::get('articles/create', [AdminArticleController::class, 'create'])->middleware('perm:articles.create')->name('articles.create');
    Route::post('articles', [AdminArticleController::class, 'store'])->middleware('perm:articles.create')->name('articles.store');
    Route::get('articles/{article}/edit', [AdminArticleController::class, 'edit'])->middleware('perm:articles.edit')->name('articles.edit');
    Route::put('articles/{article}', [AdminArticleController::class, 'update'])->middleware('perm:articles.edit')->name('articles.update');
    Route::delete('articles/{article}', [AdminArticleController::class, 'destroy'])->middleware('perm:articles.delete')->name('articles.destroy');
    Route::patch('articles/{article}/pin', [AdminArticleController::class, 'togglePin'])->middleware('perm:articles.publish')->name('articles.pin');
    Route::post('articles/bulk', [AdminArticleController::class, 'bulk'])->middleware('perm:articles.edit')->name('articles.bulk');
    Route::post('articles/{article}/preview-token', [AdminArticleController::class, 'previewToken'])->middleware('perm:articles.edit')->name('articles.preview-token');

    // 图片上传（封面 + 正文内嵌图共用）与媒体库
    Route::get('media', [AdminMediaController::class, 'index'])->middleware('perm:media.manage')->name('media.index');
    Route::post('media', [AdminMediaController::class, 'store'])->middleware('perm:media.manage')->name('media.store');
    Route::delete('media/{media}', [AdminMediaController::class, 'destroy'])->middleware('perm:media.manage')->name('media.destroy');

    Route::middleware('perm:comments.moderate')->group(function () {
        Route::get('comments', [AdminCommentController::class, 'index'])->name('comments.index');
        Route::patch('comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
        Route::post('comments/{comment}/reply', [AdminCommentController::class, 'reply'])->name('comments.reply');
        Route::delete('comments/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');
    });

    // 标签与专题：内容组织，编辑也有
    Route::middleware('perm:tags.manage')->group(function () {
        Route::get('tags', [AdminTagController::class, 'index'])->name('tags.index');
        Route::post('tags', [AdminTagController::class, 'store'])->name('tags.store');
        Route::put('tags/{tag}', [AdminTagController::class, 'update'])->name('tags.update');
        Route::post('tags/{tag}/merge', [AdminTagController::class, 'merge'])->name('tags.merge');
        Route::delete('tags/{tag}', [AdminTagController::class, 'destroy'])->name('tags.destroy');
    });

    Route::middleware('perm:collections.manage')->group(function () {
        Route::get('collections', [AdminCollectionController::class, 'index'])->name('collections.index');
        Route::post('collections', [AdminCollectionController::class, 'store'])->name('collections.store');
        Route::get('collections/{collection}/edit', [AdminCollectionController::class, 'edit'])->name('collections.edit');
        Route::put('collections/{collection}', [AdminCollectionController::class, 'update'])->name('collections.update');
        Route::delete('collections/{collection}', [AdminCollectionController::class, 'destroy'])->name('collections.destroy');
    });

    // 结构：栏目 / 账号 / 角色
    Route::middleware('perm:categories.manage')->group(function () {
        Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('perm:users.manage')->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::patch('users/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
        Route::post('users/{user}/force-logout', [AdminUserController::class, 'forceLogout'])->name('users.force-logout');
        Route::post('users/{user}/reset-link', [AdminUserController::class, 'resetLink'])->name('users.reset-link');
    });

    Route::middleware('perm:roles.manage')->group(function () {
        Route::get('roles', [AdminRoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [AdminRoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [AdminRoleController::class, 'update'])->name('roles.update');
        Route::put('roles/{role}/permissions', [AdminRoleController::class, 'updatePermissions'])->name('roles.permissions');
        Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->name('roles.destroy');
    });

    // 运营：回收站 / 设置 / 订阅 / 敏感词 / 审计
    Route::middleware('perm:trash.manage')->group(function () {
        Route::get('trash', [AdminTrashController::class, 'index'])->name('trash.index');
        Route::post('trash/articles/{id}/restore', [AdminTrashController::class, 'restoreArticle'])->name('trash.articles.restore');
        Route::delete('trash/articles/{id}', [AdminTrashController::class, 'forceDeleteArticle'])->name('trash.articles.force');
        Route::post('trash/comments/{id}/restore', [AdminTrashController::class, 'restoreComment'])->name('trash.comments.restore');
        Route::delete('trash/comments/{id}', [AdminTrashController::class, 'forceDeleteComment'])->name('trash.comments.force');
    });

    Route::middleware('perm:settings.manage')->group(function () {
        Route::get('settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::post('settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('perm:subscribers.manage')->group(function () {
        Route::get('subscribers', [AdminOpsController::class, 'subscribers'])->name('subscribers.index');
        Route::delete('subscribers/{subscriber}', [AdminOpsController::class, 'destroySubscriber'])->name('subscribers.destroy');
    });

    Route::middleware('perm:banned.manage')->group(function () {
        Route::get('banned-words', [AdminOpsController::class, 'bannedWords'])->name('banned.index');
        Route::post('banned-words', [AdminOpsController::class, 'storeBannedWord'])->name('banned.store');
        Route::patch('banned-words/{bannedWord}/toggle', [AdminOpsController::class, 'toggleBannedWord'])->name('banned.toggle');
        Route::delete('banned-words/{bannedWord}', [AdminOpsController::class, 'destroyBannedWord'])->name('banned.destroy');
    });

    Route::get('audit', [AdminAuditController::class, 'index'])->middleware('perm:audit.view')->name('audit.index');
});
