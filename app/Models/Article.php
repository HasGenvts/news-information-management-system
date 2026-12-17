<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT = 'draft';

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'cover_image',
        'author', 'category_id', 'user_id', 'status', 'published_at',
        'is_pinned', 'pinned_at', 'preview_token',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'pinned_at' => 'datetime',
            'views' => 'integer',
            'is_pinned' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function approvedComments(): HasMany
    {
        return $this->hasMany(Comment::class)->where('is_approved', true);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('sort')->withTimestamps();
    }

    public function dailyViews(): HasMany
    {
        return $this->hasMany(ArticleDailyView::class);
    }

    /** 已发布但发布时间还没到：后台显示“定时”，前台不可见。 */
    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    /** 草稿分享链接用的 token，按需生成，可随时重置。 */
    public function ensurePreviewToken(): string
    {
        if (! filled($this->preview_token)) {
            $this->forceFill(['preview_token' => Str::random(48)])->save();
        }

        return $this->preview_token;
    }

    public function resetPreviewToken(): string
    {
        $this->forceFill(['preview_token' => Str::random(48)])->save();

        return $this->preview_token;
    }

    public function previewUrl(): ?string
    {
        return filled($this->preview_token) ? route('articles.preview', $this->preview_token) : null;
    }

    /** 前台只展示已发布且发布时间不晚于当前的文章。 */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public static function makeSlug(string $title, ?int $ignoreId = null): string
    {
        // 纯中文标题 slug 会变成空串，这里给个可读的兜底，而不是清一色的 article
        $base = Str::slug($title);

        if ($base === '') {
            $base = 'news-'.now()->format('Ymd').'-'.Str::lower(Str::random(5));
        }

        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getExcerptTextAttribute(): string
    {
        return $this->excerpt ?: Str::limit(HtmlSanitizer::toText($this->content), 80);
    }

    /** 置顶文章排最前，多条置顶按置顶时间倒序。 */
    public function scopePinnedFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')
            ->orderByDesc('pinned_at')
            ->orderByDesc('published_at');
    }

    public function pin(): void
    {
        if (! $this->is_pinned) {
            $this->forceFill(['is_pinned' => true, 'pinned_at' => now()])->save();
        }
    }

    public function unpin(): void
    {
        if ($this->is_pinned) {
            $this->forceFill(['is_pinned' => false, 'pinned_at' => null])->save();
        }
    }

    /** 封面地址：兼容 storage 相对路径、public 下的旧路径和完整外链。 */
    public function getCoverUrlAttribute(): ?string
    {
        return self::resolveMediaUrl($this->cover_image);
    }

    /** 列表用缩略图；老数据没有缩略图就退回大图。 */
    public function getCoverThumbUrlAttribute(): ?string
    {
        $thumb = ImageStore::thumbPathFor($this->cover_image);

        return $thumb ? Storage::disk('public')->url($thumb) : $this->cover_url;
    }

    /**
     * 正文输出：富文本走白名单清洗，纯文本保留换行并转义。
     * 视图里统一用 {!! $article->rendered_content !!}，不再自己拼。
     */
    public function getRenderedContentAttribute(): string
    {
        if (HtmlSanitizer::looksLikeHtml($this->content)) {
            return HtmlSanitizer::clean($this->content);
        }

        return nl2br(e($this->content));
    }

    public static function resolveMediaUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        if (preg_match('#^(https?:)?//#i', $path)) {
            return $path;
        }

        if (str_starts_with($path, 'articles/') || str_starts_with($path, 'media/')) {
            return Storage::disk('public')->url($path);
        }

        return asset($path);
    }
}