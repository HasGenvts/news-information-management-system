<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * 图片上传落盘。
 *
 * 设计要点：
 * 1. 文件永远不进 public/，只进 storage/app/public，靠 storage:link 暴露；
 * 2. 文件名由服务端生成（ULID），不采信客户端原名，避免路径穿越与信息泄露；
 * 3. 用 ImageMagick 重新编码成 webp，同时顺手丢掉 EXIF（GPS 坐标）与
 *    可能寄生在注释段里的脚本，这一步是防 polyglot 攻击的核心；
 * 4. 一次生成两档尺寸：正文大图 + 列表缩略图，列表页不用加载原图。
 */
class ImageStore
{
    /** 允许的真实图片类型（由 getimagesize 判定，不看扩展名）。 */
    private const ALLOWED_TYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_GIF,
        IMAGETYPE_WEBP,
    ];

    /** 像素总量上限，防止 "解压炸弹" 一张图把内存吃光。 */
    private const MAX_PIXELS = 40_000_000;

    private const LARGE_BOX = '1600x1600>';

    private const THUMB_BOX = '480x480>';

    public const LARGE_QUALITY = 84;

    public const THUMB_QUALITY = 78;

    /**
     * 保存一张上传的图片，返回落盘信息。
     *
     * @return array{path:string,thumb:string,url:string,thumb_url:string,width:int,height:int,bytes:int}
     */
    public static function store(UploadedFile $file, string $dir = 'articles'): array
    {
        $source = $file->getRealPath();

        if (! $source || ! is_file($source)) {
            throw new RuntimeException('上传的文件读不出来，请重试。');
        }

        $info = @getimagesize($source);

        if (! $info || ! in_array($info[2], self::ALLOWED_TYPES, true)) {
            throw new RuntimeException('只能上传 JPG / PNG / WEBP / GIF 格式的图片。');
        }

        [$width, $height] = $info;

        if ($width * $height > self::MAX_PIXELS) {
            throw new RuntimeException('图片像素过大（超过 4000 万像素），请先压缩再上传。');
        }

        $dir = trim($dir, '/');
        $sub = $dir.'/'.date('Y/m');
        $name = strtolower((string) Str::ulid());
        $absDir = Storage::disk('public')->path($sub);

        if (! is_dir($absDir) && ! mkdir($absDir, 0755, true) && ! is_dir($absDir)) {
            throw new RuntimeException('存储目录创建失败，请检查 storage 目录权限。');
        }

        $largeAbs = $absDir.'/'.$name.'.webp';
        $thumbAbs = $absDir.'/'.$name.'_thumb.webp';

        self::convert($source, $largeAbs, self::LARGE_BOX, self::LARGE_QUALITY);
        self::convert($source, $thumbAbs, self::THUMB_BOX, self::THUMB_QUALITY);

        $path = $sub.'/'.$name.'.webp';
        $thumb = $sub.'/'.$name.'_thumb.webp';

        return [
            'path' => $path,
            'thumb' => $thumb,
            'url' => Storage::disk('public')->url($path),
            'thumb_url' => Storage::disk('public')->url($thumb),
            'width' => $width,
            'height' => $height,
            'bytes' => (int) (@filesize($largeAbs) ?: 0),
        ];
    }

    /** 删除已落盘的图片（只允许删 storage 下的相对路径，防越权删系统文件）。 */
    public static function delete(?string $path, bool $withThumb = true): void
    {
        if (! filled($path) || str_contains($path, '..') || str_starts_with($path, '/')) {
            return;
        }

        if (! str_starts_with($path, 'articles/') && ! str_starts_with($path, 'media/')) {
            return;
        }

        Storage::disk('public')->delete($path);

        if ($withThumb && preg_match('/^(.*)\.webp$/', $path, $m)) {
            Storage::disk('public')->delete($m[1].'_thumb.webp');
        }
    }

    /** 由大图路径推缩略图路径，老数据没有缩略图时返回 null。 */
    public static function thumbPathFor(?string $path): ?string
    {
        if (! filled($path) || ! preg_match('/^(.*)\.webp$/', $path, $m)) {
            return null;
        }

        $thumb = $m[1].'_thumb.webp';

        return Storage::disk('public')->exists($thumb) ? $thumb : null;
    }

    private static function convert(string $source, string $target, string $box, int $quality): void
    {
        $binary = self::binary();

        $command = sprintf(
            '%s %s -auto-orient -strip -resize %s -quality %d %s 2>&1',
            $binary,
            escapeshellarg($source),
            escapeshellarg($box),
            $quality,
            escapeshellarg($target)
        );

        $output = [];
        $code = 0;
        exec($command, $output, $code);

        clearstatcache(true, $target);

        if ($code !== 0 || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            throw new RuntimeException('图片处理失败：'.mb_substr(implode(' ', $output), 0, 200));
        }
    }

    private static function binary(): string
    {
        static $resolved = null;

        if ($resolved !== null) {
            return $resolved;
        }

        foreach ([(string) config('media.convert_bin'), 'convert', 'magick convert', '/usr/bin/convert'] as $candidate) {
            if ($candidate === '') {
                continue;
            }

            $check = trim((string) @shell_exec('command -v '.escapeshellarg($candidate).' 2>/dev/null'));

            if ($check !== '') {
                return $resolved = $candidate;
            }
        }

        throw new RuntimeException('服务器缺少 ImageMagick（convert），无法处理图片。');
    }
}
