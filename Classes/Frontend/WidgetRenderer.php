<?php

declare(strict_types=1);

namespace BlooLab\Blootrue\Frontend;

use BlooLab\Blootrue\Embed;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Renders the "BlooTrue widget" content element (tt_content.blootrue_widget,
 * a USER object set up in ext_localconf.php): the mount element in place, the
 * loader through the AssetCollector (footer, async, once per page however many
 * elements use it). The AssetCollector state is cached with the page, so a
 * cached page keeps its loaders.
 */
final class WidgetRenderer
{
    private ?ContentObjectRenderer $cObj = null;

    public function setContentObjectRenderer(ContentObjectRenderer $cObj): void
    {
        $this->cObj = $cObj;
    }

    /** TYPO3 13.4 / 14 only call userFuncs that carry #[AsAllowedCallable]. */
    #[AsAllowedCallable]
    public function render(string $content, array $conf, ServerRequestInterface $request): string
    {
        $data = $this->cObj?->data ?? [];
        // A widget picked from the connected account first, else the pasted ID or code.
        $w = Embed::parse((string)($data['tx_blootrue_picked'] ?? '')) ?? Embed::parse((string)($data['bodytext'] ?? ''));
        if ($w === null) {
            return '';
        }
        GeneralUtility::makeInstance(AssetCollector::class)->addJavaScript(Embed::assetName($w), Embed::loader($w), ['async' => 'async']);
        return '<div id="c' . (int)($data['uid'] ?? 0) . '" class="frame frame-default blootrue-ce">' . Embed::mount($w) . '</div>';
    }
}
