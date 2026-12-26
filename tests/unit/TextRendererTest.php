<?php

namespace TryHackX\AdvancedPages\Tests\unit;

use Flarum\Testing\unit\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TryHackX\AdvancedPages\Page;
use TryHackX\AdvancedPages\Renderer\TextRenderer;

class TextRendererTest extends TestCase
{
    public static function links(): array
    {
        return [
            'query' => ['https://example.com/?a=1&b=2', 'https://example.com/?a=1&amp;b=2', ''],
            'end of a sentence' => ['https://example.com/a.', 'https://example.com/a', '.'],
            'in brackets' => ['(https://example.com/a)', 'https://example.com/a', ')'],
            'brackets inside' => ['https://en.wikipedia.org/wiki/Mercury_(planet)', 'https://en.wikipedia.org/wiki/Mercury_(planet)', ''],
            'many signs' => ['https://example.com/a?!', 'https://example.com/a', '?!'],
        ];
    }

    #[Test]
    #[DataProvider('links')]
    public function links_take_the_whole_address_and_nothing_more(string $text, string $address, string $after): void
    {
        $page = new Page();
        $page->content = $text;

        $this->assertStringContainsString('<a href="'.$address.'" target="_blank" rel="noopener noreferrer">'.$address.'</a>'.$after, (new TextRenderer())->render($page));
    }

    #[Test]
    public function markup_stays_text(): void
    {
        $page = new Page();
        $page->content = "<b>x</b>\n<script>alert(1)</script>";

        $this->assertStringNotContainsString('<b>', (new TextRenderer())->render($page));
        $this->assertStringNotContainsString('<script', (new TextRenderer())->render($page));
    }
}
