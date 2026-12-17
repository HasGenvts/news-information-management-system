<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'actor_name', 'action', 'target_type', 'target_id', 'description', 'ip', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 写一条审计记录。审计失败不能影响主流程，所以这里兜底吞异常。
     */
    public static function record(string $action, ?Model $target = null, ?string $description = null): void
    {
        try {
            $user = auth()->user();

            static::create([
                'user_id' => $user?->getKey(),
                'actor_name' => $user?->name,
                'action' => $action,
                'target_type' => $target ? class_basename($target) : null,
                'target_id' => $target?->getKey(),
                'description' => $description ? mb_substr($description, 0, 255) : null,
                'ip' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
