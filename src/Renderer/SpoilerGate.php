<?php

namespace TryHackX\AdvancedPages\Renderer;

class SpoilerGate
{
    /**
     * @param string|null $token put in place of closed text, null when the reader may see it
     */
    public function prepare(string $xml, ?string $token = null): string
    {
        if (! str_contains($xml, 'SPOILER')) {
            return $xml;
        }

        $dom = new \DOMDocument();

        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE)) {
            return $token === null ? $xml : "<t>$token</t>";
        }

        $path = new \DOMXPath($dom);

        foreach ($path->query('//SPOILER') as $spoiler) {
            $spoiler->setAttribute('page', '1');
        }

        foreach ($token === null ? [] : iterator_to_array($path->query('//*[self::SPOILER or self::ISPOILER][not(ancestor::SPOILER or ancestor::ISPOILER)]')) as $spoiler) {
            while ($spoiler->firstChild) {
                $spoiler->removeChild($spoiler->firstChild);
            }

            $spoiler->appendChild($dom->createTextNode($token));
        }

        return (string) $dom->saveXML($dom->documentElement);
    }
}
