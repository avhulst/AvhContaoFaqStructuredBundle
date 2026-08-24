<?php

declare(strict_types=1);

namespace Avh\Contao\FaqStructuredBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\String\HtmlDecoder;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsContentElement(type: 'faq_structured', category: 'texts')]
class FaqStructuredController extends AbstractContentElementController
{
    /**
     * Identifier prefix for the schema.org graph.
     *
     * Deliberately not "#/schema/faq/", because contao/faq-bundle already occupies
     * that namespace with tl_module IDs (ModuleFaqPage::getSchemaOrgData()). Our IDs
     * come from tl_content, so the two would collide on matching numbers.
     */
    private const string SCHEMA_IDENTIFIER_PREFIX = '#/schema/faq-structured/';

    public function __construct(private readonly HtmlDecoder $htmlDecoder)
    {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $items = StringUtil::deserialize($model->faqItems, true);

        // Filter empty and malformed entries. The parameter must stay "mixed": a corrupt blob
        // can deserialize into scalars, which an "array" type hint turns into a TypeError.
        $faqItems = array_values(array_filter(
            $items,
            static fn (mixed $item): bool => \is_array($item)
                && '' !== trim((string) ($item['faqQuestion'] ?? ''))
                && '' !== trim((string) ($item['faqAnswer'] ?? '')),
        ));

        // Build the schema.org FAQPage data. Questions and answers are converted to
        // plain text the same way contao/faq-bundle does it
        // (ModuleFaq::getSchemaOrgData()), so insert tags are resolved and input
        // encoding is reverted instead of leaking into the JSON-LD.
        $mainEntity = [];

        foreach ($faqItems as $item) {
            $mainEntity[] = [
                '@type' => 'Question',
                'name' => $this->htmlDecoder->inputEncodedToPlainText($item['faqQuestion']),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $this->htmlDecoder->htmlToPlainText(StringUtil::encodeEmail($item['faqAnswer'])),
                ],
            ];
        }

        // The identifier is what keeps two FAQ elements on the same page apart: Contao
        // stores the node under $jsonLd['identifier'] ?? Graph::IDENTIFIER_DEFAULT, and
        // Spatie\SchemaOrg\Graph::set() overwrites silently on a collision. Without it
        // the last element on a page would replace all previous ones.
        $schemaOrgData = [
            '@type' => 'FAQPage',
            'identifier' => self::SCHEMA_IDENTIFIER_PREFIX.$model->id,
            'mainEntity' => $mainEntity,
        ];

        $template->set('faq_items', $faqItems);
        $template->set('schema_org_data', $schemaOrgData);
        $template->set('accordion_id', $model->id);

        return $template->getResponse();
    }
}
