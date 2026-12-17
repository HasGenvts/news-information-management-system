<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'path', 'thumb_path', 'original_name', 'mime',
        'width', 'height', 'size', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute(): string
    {
        return Article::resolveMediaUrl($this->path) ?? '';
    }

    public function getThumbUrlAttribute(): string
    {
        return Article::resolveMediaUrl($this->thumb_path ?: $this->path) ?? '';
    }

    /** 人类可读的体积，列表里直接显示。 */
    public function getSizeTextAttribute(): string
    {
        $size = (int) $this->size;

        if ($size >= 1048576) {
            return round($size / 1048576, 1).' MB';
        }

        return max(1, (int) round($size / 1024)).' KB';
    }
}
