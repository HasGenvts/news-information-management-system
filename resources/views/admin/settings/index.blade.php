@extends('layouts.admin')

@section('title', '站点设置')
@section('crumb', '后台 / 运营')
@section('heading', '站点设置')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf

        <div class="split">
            <section class="panel">
                <div class="panel-head"><h2>站点信息</h2></div>
                <div class="panel-body">
                    <div class="field">
                        <label for="site_name">站点名称</label>
                        <input class="input" id="site_name" name="site_name" maxlength="60" required
                               value="{{ $values['site_name'] }}">
                    </div>

                    <div class="field">
                        <label for="site_notice">全站公告（留空不显示）</label>
                        <textarea class="textarea" id="site_notice" name="site_notice" maxlength="200"
                                  style="min-height:64px" placeholder="例如：本站已迁移到新域名">{{ $values['site_notice'] }}</textarea>
                    </div>

                    <div class="field">
                        <label for="home_per_page">首页每页文章数（3~24）</label>
                        <input class="input" id="home_per_page" type="number" name="home_per_page" min="3" max="24"
                               value="{{ $values['home_per_page'] }}">
                    </div>
                </div>
            </section>

            <div style="display:grid;gap:18px;align-content:start">
                <section class="panel">
                    <div class="panel-head"><h2>首页模块</h2></div>
                    <div class="panel-body">
                        @foreach([
                            'home_show_hero' => ['头条大卡', '首页顶部展示最新置顶文章'],
                            'home_show_popular' => ['热门文章', '右侧栏按阅读量排序'],
                            'home_show_comments' => ['最新评论', '右侧栏展示已审核评论'],
                            'home_show_tags' => ['标签云', '右侧栏标签入口'],
                            'home_show_subscribe' => ['订阅表单', '页脚上方的邮件订阅框'],
                        ] as $key => $item)
                            <label class="switch-row" for="{{ $key }}">
                                <input type="hidden" name="{{ $key }}" value="0">
                                <input type="checkbox" id="{{ $key }}" name="{{ $key }}" value="1"
                                       @checked($values[$key] === '1')>
                                <span>
                                    <strong>{{ $item[0] }}</strong>
                                    <small>{{ $item[1] }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-head"><h2>互动策略</h2></div>
                    <div class="panel-body">
                        <label class="switch-row" for="subscribe_enabled">
                            <input type="hidden" name="subscribe_enabled" value="0">
                            <input type="checkbox" id="subscribe_enabled" name="subscribe_enabled" value="1"
                                   @checked($values['subscribe_enabled'] === '1')>
                            <span>
                                <strong>开放邮件订阅</strong>
                                <small>关闭后订阅接口直接 404</small>
                            </span>
                        </label>

                        <label class="switch-row" for="comment_require_approval">
                            <input type="hidden" name="comment_require_approval" value="0">
                            <input type="checkbox" id="comment_require_approval" name="comment_require_approval" value="1"
                                   @checked($values['comment_require_approval'] === '1')>
                            <span>
                                <strong>评论先审后发</strong>
                                <small>关闭后评论立即公开（命中敏感词仍会被拦下）</small>
                            </span>
                        </label>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-body">
                        <button class="btn btn-primary" type="submit">保存设置</button>
                        <span class="hint" style="margin-left:10px">保存后前台刷新即生效，无需重启</span>
                    </div>
                </section>
            </div>
        </div>
    </form>
@endsection
