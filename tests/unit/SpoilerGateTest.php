<?php

namespace TryHackX\AdvancedPages\Tests\unit;

use Flarum\Testing\unit\TestCase;
use PHPUnit\Framework\Attributes\Test;
use TryHackX\AdvancedPages\Renderer\SpoilerGate;

class SpoilerGateTest extends TestCase
{
    #[Test]
    public function every_kind_of_spoiler_loses_its_text_and_keeps_its_title(): void
    {
        $xml = '<r><p>open</p><SPOILER title="A title"><s>[spoiler]</s>secret <ISPOILER>deeper</ISPOILER><e>[/spoiler]</e></SPOILER><p>and <ISPOILER>inline</ISPOILER></p></r>';
        $locked = (new SpoilerGate())->prepare($xml, 'TOKEN');

        $this->assertSame('<r><p>open</p><SPOILER title="A title" page="1">TOKEN</SPOILER><p>and <ISPOILER>TOKEN</ISPOILER></p></r>', $locked);
    }

    #[Test]
    public function broken_text_shows_nothing(): void
    {
        $this->assertSame('<t>TOKEN</t>', (new SpoilerGate())->prepare('<r><SPOILER>secret', 'TOKEN'));
        $this->assertSame('<t>plain</t>', (new SpoilerGate())->prepare('<t>plain</t>', 'TOKEN'));
    }

    #[Test]
    public function a_reader_with_the_permission_sees_everything(): void
    {
        $this->assertSame('<r><SPOILER page="1">text <SPOILER page="1">more</SPOILER></SPOILER></r>', (new SpoilerGate())->prepare('<r><SPOILER>text <SPOILER>more</SPOILER></SPOILER></r>'));
    }
}
