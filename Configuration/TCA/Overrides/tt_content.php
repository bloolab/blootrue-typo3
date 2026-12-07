<?php

defined('TYPO3') or die();

// "Your widgets": the connected BlooTrue account's widgets (Site Management >
// BlooTrue), like the WordPress plugin. Empty = use the pasted widget below.
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_blootrue_picked' => [
        'label' => 'LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:picked',
        'description' => 'LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:picked.description',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [['label' => 'LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:picked.none', 'value' => '']],
            'itemsProcFunc' => \BlooLab\Blootrue\Connect\Client::class . '->items',
            'default' => '',
        ],
    ],
]);

// One content element, "BlooTrue widget". The widget ID or the pasted embed
// code goes in the bodytext field (no new database column); the renderer
// only ever prints an id matching [A-Za-z0-9_-]{6,40}.
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addRecordType(
    [
        'label' => 'LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:ctype.title',
        'description' => 'LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:ctype.description',
        'value' => 'blootrue_widget',
        'icon' => 'content-blootrue-widget',
        'group' => 'special',
    ],
    '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
        --palette--;;general,
        header;LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:header,
        tx_blootrue_picked,
        bodytext;LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:widget,
    --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,
        --palette--;;hidden,
        --palette--;;access',
    [
        'columnsOverrides' => [
            'bodytext' => [
                'description' => 'LLL:EXT:blootrue/Resources/Private/Language/locallang_db.xlf:widget.description',
                'config' => [
                    'type' => 'text',
                    'rows' => 3,
                    'enableRichtext' => false,
                    'placeholder' => 'AbCdEfGhIjKl',
                    // Not required since 1.1.0: a widget picked from the account fills it.
                    'eval' => 'trim',
                ],
            ],
        ],
    ],
    'after:html',
);
