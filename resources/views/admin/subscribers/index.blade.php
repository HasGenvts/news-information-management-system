@extends('layouts.admin')

@section('title', '订阅用户')
@section('crumb', '后台 / 运营')
@section('heading', '订阅用户')

@section('content')
    <div class="stat-grid">
        <div class="stat">
            <span class="label">订阅总数</span>
            <span class="value">{{ number_format($total) }}</span>
            <span class="hint">前台页脚提交的邮箱</span>
        </div>
        <div class="stat">
            <span class="label">近 7 天新增</span>
            <span class="value">{{ number_format($recent) }}</span>
            <span class="hint">可用来判断内容是否吸引人</span>
        </div>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>订阅列表</h2>
            <span class="hint">每个用户都有独立退订链接，后台删除等于强制退订</span>
        </div>
        <table class="table">
            <thead>
            <tr>
                <th style="width:56px">ID</th>
                <th>邮箱</th>
                <th>来源</th>
                <th style="width:170px">订阅时间</th>
                <th style="width:120px">操作</th>
            </tr>
            </thead>
            <tbody>
            @forelse($subscribers as $subscriber)
                <tr>
                    <td style="color:var(--muted)">{{ $subscriber->id }}</td>
                    <td>{{ $subscriber->email }}</td>
                    <td><span class="badge badge-draft">{{ $subscriber->source }}</span></td>
                    <td style="color:var(--muted)">{{ $subscriber->created_at->format('Y-m-d H:i') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.subscribers.destroy', $subscriber) }}"
                              onsubmit="return armConfirm(this.querySelector('button'))">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认移除">移除</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty title="还没有人订阅，前台页脚的订阅框可以关掉或先做点宣传。" /></td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="panel-body">{{ $subscribers->links() }}</div>
    </section>
@endsection
