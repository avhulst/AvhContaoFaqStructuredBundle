<?php

declare(strict_types=1);

namespace Avh\Contao\FaqStructuredBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement(type: 'faq_structured', category: 'texts')]
class FaqStructuredController extends AbstractContentElementController
{
    private const ALLOWED_TAGS = '<a><b><strong><i><em><br><p><ul><ol><li>';

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $items = StringUtil::deserialize($model->faqItems, true);

        // Filter empty entries
        $faqItems = array_filter($items, static function (array $item): bool {
            return !empty($item['faqQuestion']) && !empty($item['faqAnswer']);
        });

        $faqItems = array_values($faqItems);

        // Build Schema.org FAQPage data
        $mainEntity = [];

        foreach ($faqItems as $item) {
            $mainEntity[] = [
                '@type' => 'Question',
                'name' => $item['faqQuestion'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($item['faqAnswer'], self::ALLOWED_TAGS),
                ],
            ];
        }

        $schemaOrgData = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity,
        ];

        $template->set('faq_items', $faqItems);
        $template->set('schema_org_data', $schemaOrgData);
        $template->set('accordion_id', $model->id);

        return $template->getResponse();
    }
}
