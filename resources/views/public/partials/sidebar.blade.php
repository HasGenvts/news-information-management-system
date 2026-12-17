{{-- 统一侧栏：首页 / 列表页 / 文章页共用，顺序固定为 相关阅读 → 热门 → 最新评论 → 标签或栏目 --}}
<aside class="sidebar">
    @isset($related)
        @if($related->isNotEmpty())
            <section class="side-card">
                <h3>相关阅读</h3>
                <ul class="comment-mini">
                    @foreach($related as $item)
                        <li>
                            <a href="{{ route('articles.show', $item->slug) }}">{{ $item->title }}</a>
                            <div class="who" style="margin-top:2px">
                                <span>{{ $item->author }}</span>
                                <span>{{ $item->published_at?->format('Y-m-d H:i') }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endisset

    @if(isset($popular) && $popular->isNotEmpty())
        <section class="side-card">
            <h3>热门文章 <span>按阅读量</span></h3>
            <ol class="rank-list">
                @foreach($popular as $item)
                    <li><a href="{{ route('articles.show', $item->slug) }}">{{ $item->title }}</a></li>
                @endforeach
            </ol>
        </section>
    @endif

    @if(isset($latestComments) && $latestComments->isNotEmpty())
        <section class="side-card">
            <h3>最新评论 <span>已审核</span></h3>
            <ul class="comment-mini">
                @foreach($latestComments as $comment)
                    <li>
                        <div class="who">
                            <span>{{ $comment->nickname }}</span>
                            <span>{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <a href="{{ route('articles.show', $comment->article->slug) }}">{{ \Illuminate\Support\Str::limit($comment->content, 42) }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if(isset($tags) && $tags->isNotEmpty())
        <section class="side-card">
            <h3>标签云</h3>
            <div class="tag-cloud">
                @foreach($tags as $tag)
                    <a href="{{ route('tags.show', $tag->slug) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        </section>
    @elseif(isset($categories) && $categories->isNotEmpty())
        <section class="side-card">
            <h3>栏目导航</h3>
            <div class="tag-cloud">
                @foreach($categories as $item)
                    <a href="{{ route('categories.show', $item->slug) }}">{{ $item->name }}（{{ $item->articles_count }}）</a>
                @endforeach
            </div>
        </section>
    @endif
</aside>
