<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 与前台视觉一致的分页模板
        Paginator::defaultView('vendor.pagination.news');
        Paginator::defaultSimpleView('vendor.pagination.news');
    }
}
