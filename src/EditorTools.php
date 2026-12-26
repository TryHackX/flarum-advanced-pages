<?php

namespace TryHackX\AdvancedPages;

use Flarum\Extension\ExtensionManager;
use Flarum\Settings\SettingsRepositoryInterface;

class EditorTools
{
    public function __construct(protected ExtensionManager $extensions, protected SettingsRepositoryInterface $settings)
    {
    }

    /**
     * @return array<int, string>
     */
    public function available(): array
    {
        $bbcode = $this->extensions->isEnabled('flarum-bbcode');
        $formatting = $this->extensions->isEnabled('fof-formatting');

        return array_keys(array_filter([
            'bbcode' => $bbcode,
            'emoji' => $this->extensions->isEnabled('flarum-emoji'),
            'magnet' => $this->extensions->isEnabled('tryhackx-magnet-link'),
            'table' => $this->settings->get('tryhackx-advanced-pages.bbcode_table'),
            'spoiler' => $this->settings->get('tryhackx-advanced-pages.bbcode_spoiler'),
            'center' => $bbcode || $this->settings->get('tryhackx-advanced-pages.bbcode_center'),
            'pipetables' => $formatting && $this->settings->get('fof-formatting.plugin.pipetables'),
            'tasklists' => $formatting && $this->settings->get('fof-formatting.plugin.tasklists'),
        ]));
    }
}
