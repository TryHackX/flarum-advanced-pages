<?php

namespace TryHackX\AdvancedPages;

use Flarum\Foundation\Config;

class PhpPagesLock
{
    public const ON = 'on';
    public const LOCKED = 'locked';
    public const OFF = 'off';

    public function __construct(protected Config $config)
    {
    }

    public function mode(): string
    {
        $mode = $this->config['advancedPages']['php'] ?? self::ON;

        return in_array($mode, [self::ON, self::LOCKED, self::OFF], true) ? $mode : self::LOCKED;
    }

    public function canEdit(): bool
    {
        return $this->mode() === self::ON;
    }

    public function canRun(): bool
    {
        return $this->mode() !== self::OFF;
    }
}
