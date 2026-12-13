<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * LIKE 关键字处理：把用户输入当成普通文本匹配。
 *
 * SQL 里的 % 和 _ 是通配符，如果不转义，用户搜 "%" 就会命中所有记录。
 * 这里统一转义并显式声明 ESCAPE '\'，SQLite 与 MySQL 行为一致。
 */
class LikeSearch
{
    public static function escape(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @param  array<int, string>  $columns  内部写死的列名，不接受外部输入
     */
    public static function apply(Builder $query, array $columns, string $keyword): Builder
    {
        $pattern = '%'.self::escape($keyword).'%';

        return $query->where(function (Builder $inner) use ($columns, $pattern) {
            foreach ($columns as $column) {
                $inner->orWhereRaw($column." LIKE ? ESCAPE '\\'", [$pattern]);
            }
        });
    }
}