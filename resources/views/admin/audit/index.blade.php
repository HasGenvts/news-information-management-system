@extends('layouts.admin')

@section('title', '操作审计')
@section('crumb', '后台 / 运营')
@section('heading', '操作审计')

@section('content')
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>最近操作</h2>
                <p class="panel-sub">账号、角色、文章与设置的关键动作都会留痕，按时间倒序展示。</p>
            </div>
        </div>

        <div class="filter-bar">
            <form class="filter-search" method="GET" action="{{ route('admin.audit.index') }}">
                <input class="input" type="search" name="q" value="{{ $keyword }}" placeholder="按操作人、对象或说明搜索">
                @if($action)<input type="hidden" name="action" value="{{ $action }}">@endif
                <button class="btn btn-sm" type="submit">搜索</button>
            </form>

            <div class="chips">
                <a class="chip {{ $action === '' ? 'is-on' : '' }}"
                   href="{{ route('admin.audit.index', array_filter(['q' => $keyword])) }}">全部动作</a>
                @foreach($actions as $key)
                    <a class="chip {{ $action === $key ? 'is-on' : '' }}"
                       href="{{ route('admin.audit.index', array_filter(['q' => $keyword, 'action' => $key])) }}">
                        {{ $labels[$key] ?? $key }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="table-scroll">
            <table class="table table-sticky">
                <thead>
                <tr>
                    <th style="width:160px">时间</th>
                    <th style="width:150px">操作人</th>
                    <th style="width:150px">动作</th>
                    <th>详情</th>
                </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="cell-muted">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td>
                            <span class="cell-strong">{{ $log->actor_name ?: '系统' }}</span>
                            @if($log->ip)<div class="cell-sub">{{ $log->ip }}</div>@endif
                        </td>
                        <td><span class="badge badge-draft">{{ $labels[$log->action] ?? $log->action }}</span></td>
                        <td class="cell-muted">{{ $log->description }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty title="还没有审计记录" hint="触发一次账号或权限变更后，这里会出现记录。"
                                     :action="route('admin.audit.index')" action-label="刷新" />
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel-body">{{ $logs->links() }}</div>
    </section>
@endsection
