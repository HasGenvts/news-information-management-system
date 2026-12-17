<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleDailyView extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['article_id', 'viewed_on', 'views'];

    protected function casts(): array
    {
        return [
            'viewed_on' => 'date',
            'views' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** 记录一次浏览：同一天同一篇只累加一行，方便做趋势图。 */
    public static function bump(int $articleId): void
    {
        $today = now()->toDateString();
        $row = static::query()
            ->where('article_id', $articleId)
            ->whereDate('viewed_on', $today)
            ->first();

        if (! $row) {
            $row = static::create([
                'article_id' => $articleId,
                'viewed_on' => $today,
                'views' => 0,
            ]);
        }

        $row->increment('views');
    }

    /** 近 N 天的每日总浏览，缺的日期补 0。 */
    public static function trend(int $days = 14): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = static::query()
            ->where('viewed_on', '>=', $from->toDateString())
            ->selectRaw('viewed_on, sum(views) as total')
            ->groupBy('viewed_on')
            ->pluck('total', 'viewed_on')
            ->mapWithKeys(fn ($total, $day) => [substr((string) $day, 0, 10) => (int) $total]);

        $out = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $from->copy()->addDays($i)->toDateString();
            $out[$day] = (int) ($rows[$day] ?? 0);
        }

        return $out;
    }
}
