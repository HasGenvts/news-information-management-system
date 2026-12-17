<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * 富文本白名单清洗。
 *
 * 编辑器交给前端生成 HTML，服务端不能信它。这里用 allowlist 而不是
 * blacklist：不在名单里的标签一律「拆壳保内容」，脚本类标签直接整段丢弃。
 * 顺带处理五类常见 XSS 载体：
 *   script / style / iframe / object / embed / svg / math  → 整段删除
 *   所有 on* 事件属性、style 属性                          → 删除
 *   javascript: / vbscript: / data: 协议的 href、src        → 删除
 *   表单元素（form/input/button/textarea/select）           → 整段删除
 *   外链 a 自动补 rel="noopener noreferrer nofollow"
 */
class HtmlSanitizer
{
    /** 允许保留的标签。 */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins',
        'h2', 'h3', 'h4', 'blockquote', 'ol', 'ul', 'li',
        'a', 'img', 'figure', 'figcaption', 'code', 'pre', 'hr', 'span',
    ];

    /** 整段丢弃（连同子节点）的标签。 */
    private const DROP_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'frame', 'frameset',
        'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'option',
        'link', 'meta', 'base', 'template', 'noscript', 'video', 'audio', 'canvas',
    ];

    /** 标签 → 允许的属性。 */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'width', 'height'],
        'span' => ['class'],
        'code' => ['class'],
        'pre' => ['class'],
    ];

    /** 允许的 URL 协议（相对路径另判）。 */
    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto'];

    /** 判断一段内容是不是富文本 HTML（含标签就当 HTML）。 */
    public static function looksLikeHtml(?string $value): bool
    {
        return (bool) preg_match('/<[a-z][a-z0-9]*(\s[^>]*)?>/i', (string) $value);
    }

    /** 清洗并返回安全的 HTML 片段。 */
    public static function clean(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="__sanitize_root">'.$html.'</div>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__sanitize_root');

        if (! $root instanceof DOMElement) {
            return e($html);
        }

        self::walk($root);

        $out = '';

        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    /** 富文本转纯文本，用于生成摘要、搜索结果。 */
    public static function toText(?string $html): string
    {
        $text = strip_tags((string) $html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    private static function walk(DOMNode $node): void
    {
        // 逆向遍历，方便边遍历边删
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_TAGS, true)) {
                $node->removeChild($child);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // 不在白名单：拆掉外壳，保留里面的内容
                self::walk($child);
                self::unwrap($child);

                continue;
            }

            self::cleanAttributes($child, $tag);
            self::walk($child);
        }
    }

    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if (! $parent) {
            return;
        }

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];

        for ($i = $element->attributes->length - 1; $i >= 0; $i--) {
            $attr = $element->attributes->item($i);
            $name = strtolower($attr->nodeName);

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attr->nodeName);

                continue;
            }

            if (in_array($name, ['href', 'src'], true) && ! self::isSafeUrl($attr->nodeValue)) {
                $element->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'img' && ! $element->getAttribute('src')) {
            $element->parentNode?->removeChild($element);

            return;
        }

        if ($tag === 'a') {
            $href = $element->getAttribute('href');

            if ($href !== '') {
                $element->setAttribute('rel', 'noopener noreferrer nofollow');
            }
        }

        if ($tag === 'img') {
            $element->setAttribute('loading', 'lazy');
            $element->setAttribute('decoding', 'async');
        }
    }

    private static function isSafeUrl(?string $url): bool
    {
        $url = trim((string) $url);

        if ($url === '') {
            return false;
        }

        // 去掉所有不可见字符与制表换行，防止 "java\tscript:" 绕过
        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $url) ?? $url);

        if (str_contains($normalized, 'javascript:')
            || str_contains($normalized, 'vbscript:')
            || str_contains($normalized, 'data:')
            || str_contains($normalized, 'file:')) {
            return false;
        }

        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($scheme === null) {
            return true; // 相对路径，如 storage/articles/xx.webp
        }

        return in_array(strtolower($scheme), self::ALLOWED_SCHEMES, true);
    }
}
