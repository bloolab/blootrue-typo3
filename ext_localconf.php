<?php

defined('TYPO3') or die();

// Rendering of the "BlooTrue widget" content element (CType blootrue_widget).
// Added to the default TypoScript, so no static template has to be included.
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTypoScriptSetup(
    'tt_content.blootrue_widget = USER
tt_content.blootrue_widget.userFunc = BlooLab\Blootrue\Frontend\WidgetRenderer->render'
);
