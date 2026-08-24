<?php

declare(strict_types=1);

use Doctrine\DBAL\Platforms\MySQLPlatform;

$GLOBALS['TL_DCA']['tl_content']['palettes']['faq_structured'] = '{type_legend},type,headline;{faq_legend},faqItems;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop';

$GLOBALS['TL_DCA']['tl_content']['fields']['faqItems'] = [
    'exclude' => true,
    'inputType' => 'group',
    'palette' => ['faqQuestion', 'faqAnswer'],
    'fields' => [
        'faqQuestion' => [
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 512, 'tl_class' => 'long'],
        ],
        'faqAnswer' => [
            'inputType' => 'textarea',
            'eval' => ['mandatory' => true, 'rte' => 'tinyMCE', 'allowHtml' => true, 'tl_class' => 'clr'],
        ],
    ],
    'min' => 1,
    'sql' => [
        'type' => 'blob',
        'length' => MySQLPlatform::LENGTH_LIMIT_BLOB,
        'notnull' => false,
    ],
];
