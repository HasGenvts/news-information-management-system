<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'article_id', 'parent_id', 'nickname', 'email', 'content',
        'is_approved', 'is_staff', 'is_flagged', 'ip',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'is_staff' => 'boolean',
            'is_flagged' => 'boolean',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    /** 只展示两层：顶层评论 + 各自回复，避免无限嵌套。 */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }
}
