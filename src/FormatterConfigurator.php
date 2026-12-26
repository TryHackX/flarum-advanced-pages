<?php

namespace TryHackX\AdvancedPages;

use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use s9e\TextFormatter\Configurator;

class FormatterConfigurator
{
    public const STAMP = 'tryhackx-advanced-pages.formatter';

    protected const SPOILER = '<details class="spoiler" data-s9e-livepreview-ignore-attrs="open">'
        .'<xsl:if test="@title"><summary><xsl:value-of select="@title"/></summary></xsl:if>'
        .'<xsl:apply-templates/>'
        .'</details>';

    protected const OWN_SPOILER = '<details class="AdvancedPages-spoiler" data-spoiler="1">'
        .'<summary><span class="AdvancedPages-spoilerIcon"><i class="fas fa-eye"></i></span> <span class="AdvancedPages-spoilerTitle">'
        .'<xsl:choose><xsl:when test="@title">Spoiler: <xsl:value-of select="@title"/></xsl:when><xsl:otherwise>Spoiler</xsl:otherwise></xsl:choose>'
        .'</span></summary>'
        .'<div class="AdvancedPages-spoilerContent"><xsl:apply-templates/></div>'
        .'</details>';

    public function __construct(protected SettingsRepositoryInterface $settings, protected Container $container)
    {
    }

    public function __invoke(Configurator $configurator): void
    {
        $this->container->make('cache.filestore')->forever(self::STAMP, bin2hex(random_bytes(8)));

        if ($this->settings->get('tryhackx-advanced-pages.bbcode_table')) {
            $configurator->BBCodes->addCustom('[table]{TEXT}[/table]', '<table class="AdvancedPages-table">{TEXT}</table>');
            $configurator->BBCodes->addCustom('[tr]{TEXT}[/tr]', '<tr>{TEXT}</tr>');

            foreach (['th', 'td'] as $cell) {
                $configurator->BBCodes->addCustom(
                    "[$cell align={CHOICE=left,center,right,justify?}]{TEXT}[/$cell]",
                    "<$cell><xsl:if test=\"@align\"><xsl:attribute name=\"style\">text-align:<xsl:value-of select=\"@align\"/></xsl:attribute></xsl:if>{TEXT}</$cell>"
                );
            }
        }

        if ($this->settings->get('tryhackx-advanced-pages.bbcode_spoiler')) {
            $tag = $configurator->tags->add('SPOILER');
            $tag->attributes->add('title')->required = false;
            $tag->template = $this->settings->get('tryhackx-advanced-pages.replace_forum_spoiler')
                ? self::OWN_SPOILER
                : '<xsl:choose><xsl:when test="@page">'.self::OWN_SPOILER.'</xsl:when><xsl:otherwise>'.self::SPOILER.'</xsl:otherwise></xsl:choose>';
            $configurator->BBCodes->add('SPOILER')->defaultAttribute = 'title';
        }

        if ($this->settings->get('tryhackx-advanced-pages.bbcode_center')) {
            $configurator->BBCodes->addCustom('[center]{TEXT}[/center]', '<div style="text-align:center">{TEXT}</div>');
        }
    }
}
