<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BannedWord extends Model
{
    use HasFactory;

    protected $fillable = ['word', 'is_active', 'hits'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hits' => 'integer',
        ];
    }

    /** 命中任意敏感词就返回该词，没命中返回 null；命中数顺手累加。 */
    public static function matchIn(string $text): ?string
    {
        $words = static::query()->where('is_active', true)->pluck('word');

        foreach ($words as $word) {
            if ($word !== '' && mb_stripos($text, $word) !== false) {
                static::where('word', $word)->increment('hits');

                return $word;
            }
        }

        return null;
    }
}
