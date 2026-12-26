<?php

namespace TryHackX\AdvancedPages\Listener;

use Flarum\Formatter\Formatter;
use Flarum\Settings\Event\Reset;
use Flarum\Settings\Event\Saved;
use Illuminate\Contracts\Events\Dispatcher;

class RefreshFormatter
{
    public function __construct(protected Formatter $formatter)
    {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Saved::class, fn (Saved $event) => $this->refresh(array_keys($event->settings)));
        $events->listen(Reset::class, fn (Reset $event) => $this->refresh((array) ($event->settings ?? $event->keys ?? [])));
    }

    /**
     * @param array<int, string> $keys
     */
    protected function refresh(array $keys): void
    {
        foreach ($keys as $key) {
            if (preg_match('/^tryhackx-advanced-pages\.(?:bbcode_|replace_forum_spoiler)/', (string) $key)) {
                $this->formatter->flush();

                return;
            }
        }
    }
}
