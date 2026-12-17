<?php

namespace App\Support;

/**
 * 搜索关键词高亮：先转义，再包 <mark>，顺序不能反，否则会带出可执行标签。
 */
class Highlighter
{
    public static function mark(?string $text, string $keyword = ''): string
    {
        $text = (string) $text;
        $escaped = e($text);

        if ($keyword === '' || $escaped === '') {
            return $escaped;
        }

        $needle = e($keyword);

        return str_ireplace($needle, '<mark class="hit">'.$needle.'</mark>', $escaped);
    }
}
