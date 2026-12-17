<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_it_keeps_allowed_formatting(): void
    {
        $html = '<h2>小标题</h2><p><strong>加粗</strong>与<em>斜体</em></p><ul><li>一</li><li>二</li></ul>';

        $clean = HtmlSanitizer::clean($html);

        $this->assertStringContainsString('<h2>小标题</h2>', $clean);
        $this->assertStringContainsString('<strong>加粗</strong>', $clean);
        $this->assertStringContainsString('<li>一</li>', $clean);
    }

    public function test_it_removes_script_blocks_entirely(): void
    {
        $clean = HtmlSanitizer::clean('<p>正文</p><script>alert(1)</script>');

        $this->assertStringContainsString('<p>正文</p>', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('alert', $clean);
    }

    public function test_it_strips_event_handlers_and_style(): void
    {
        $clean = HtmlSanitizer::clean('<p onclick="steal()" style="color:red">点我</p>');

        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('style', $clean);
        $this->assertStringContainsString('点我', $clean);
    }

    public function test_it_blocks_javascript_protocol(): void
    {
        $clean = HtmlSanitizer::clean('<a href="javascript:alert(1)">链接</a><a href="https://example.com">正常</a>');

        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('noopener', $clean);
    }

    public function test_it_drops_data_uri_images_but_keeps_real_ones(): void
    {
        $clean = HtmlSanitizer::clean(
            '<img src="data:image/png;base64,AAAA">'
            .'<img src="/storage/articles/2026/12/abc.webp" alt="图">'
        );

        $this->assertStringNotContainsString('base64', $clean);
        $this->assertStringContainsString('/storage/articles/2026/12/abc.webp', $clean);
        $this->assertStringContainsString('loading="lazy"', $clean);
    }

    public function test_it_unwraps_unknown_tags_but_keeps_text(): void
    {
        $clean = HtmlSanitizer::clean('<marquee>跑马灯</marquee>');

        $this->assertStringContainsString('跑马灯', $clean);
        $this->assertStringNotContainsString('marquee', $clean);
    }

    public function test_it_drops_iframe_and_form(): void
    {
        $clean = HtmlSanitizer::clean(
            '<iframe src="https://evil.test"></iframe><form action="/x"><input name="a"></form><p>留下</p>'
        );

        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringNotContainsString('<form', $clean);
        $this->assertStringNotContainsString('<input', $clean);
        $this->assertStringContainsString('留下', $clean);
    }

    public function test_to_text_flattens_html_for_excerpt(): void
    {
        $text = HtmlSanitizer::toText('<p>第一段</p><p>第二段 内容</p>');

        $this->assertStringContainsString('第一段', $text);
        $this->assertStringContainsString('第二段', $text);
        $this->assertStringNotContainsString('<p>', $text);
        $this->assertStringNotContainsString('  ', $text);
    }

    public function test_looks_like_html_detects_markup(): void
    {
        $this->assertTrue(HtmlSanitizer::looksLikeHtml('<p>hi</p>'));
        $this->assertFalse(HtmlSanitizer::looksLikeHtml('纯文本 a < b'));
    }
}
