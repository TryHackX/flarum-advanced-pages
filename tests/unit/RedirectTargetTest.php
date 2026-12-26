<?php

namespace TryHackX\AdvancedPages\Tests\unit;

use Flarum\Testing\unit\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TryHackX\AdvancedPages\RedirectTarget;

class RedirectTargetTest extends TestCase
{
    public static function targets(): array
    {
        return [
            'full address' => ['https://example.com/a?b=1#c', 'https://example.com/a?b=1#c'],
            'path of the forum' => ['/tags', '/forum/tags'],
            'path that has the folder' => ['/forum/tags', '/forum/tags'],
            'the folder itself' => ['/forum', '/forum'],
            'spaces around' => ['  https://example.com  ', 'https://example.com'],
            'another server without a protocol' => ['//evil.example', null],
            'script' => ['javascript:alert(1)', null],
            'no server name' => ['https://', null],
            'only a query' => ['https://?x', null],
            'backslash' => ['/\\evil.example', null],
            'new line' => ["/a\nb", null],
            'empty' => ['', null],
            'nothing' => [null, null],
        ];
    }

    #[Test]
    #[DataProvider('targets')]
    public function only_web_addresses_and_paths_of_the_forum(?string $url, ?string $expected): void
    {
        $this->assertSame($expected, RedirectTarget::resolve($url, '/forum'));
    }
}
