<?php

declare(strict_types=1);

namespace Avh\Contao\FaqStructuredBundle\Tests\Controller\ContentElement;

use Avh\Contao\FaqStructuredBundle\Controller\ContentElement\FaqStructuredController;
use Contao\ContentModel;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\CoreBundle\String\HtmlDecoder;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class FaqStructuredControllerTest extends ContaoTestCase
{
    public function testSetsAnElementSpecificSchemaIdentifier(): void
    {
        $template = $this->renderTemplate(42, [
            ['faqQuestion' => 'Frage Eins?', 'faqAnswer' => '<p>Antwort Eins.</p>'],
        ]);

        $schemaOrgData = $template->get('schema_org_data');

        $this->assertSame('FAQPage', $schemaOrgData['@type']);
        $this->assertSame('#/schema/faq-structured/42', $schemaOrgData['identifier']);
        $this->assertCount(1, $schemaOrgData['mainEntity']);
        $this->assertSame('Frage Eins?', $schemaOrgData['mainEntity'][0]['name']);
    }

    public function testSkipsEmptyAndMalformedEntries(): void
    {
        $template = $this->renderTemplate(42, [
            ['faqQuestion' => 'Frage?', 'faqAnswer' => 'Antwort.'],
            ['faqQuestion' => '', 'faqAnswer' => 'Antwort ohne Frage.'],
            ['faqQuestion' => 'Frage ohne Antwort?', 'faqAnswer' => '   '],
            'korrupter Eintrag',
        ]);

        $this->assertCount(1, $template->get('faq_items'));
        $this->assertCount(1, $template->get('schema_org_data')['mainEntity']);
    }

    public function testResolvesInsertTagsAndRevertsInputEncodingInTheJsonLd(): void
    {
        $template = $this->renderTemplate(42, [
            ['faqQuestion' => 'Wie viel kostet das?', 'faqAnswer' => '<p>Seit {{date::Y}} kostenlos &#40;wirklich&#41;.</p>'],
        ]);

        $answer = $template->get('schema_org_data')['mainEntity'][0]['acceptedAnswer']['text'];

        $this->assertStringNotContainsString('{{date', $answer);
        $this->assertStringNotContainsString('&#40;', $answer);
        $this->assertStringNotContainsString('<p>', $answer);
        $this->assertSame('Seit 2026 kostenlos (wirklich).', $answer);
    }

    /**
     * @param list<mixed> $faqItems
     */
    private function renderTemplate(int $id, array $faqItems): FragmentTemplate
    {
        $insertTagParser = $this->createStub(InsertTagParser::class);
        $insertTagParser
            ->method('replaceInline')
            ->willReturnCallback(static fn (string $value): string => str_replace('{{date::Y}}', '2026', $value))
        ;

        $model = $this->createClassWithPropertiesStub(ContentModel::class, [
            'id' => $id,
            'faqItems' => serialize($faqItems),
        ]);

        $template = new FragmentTemplate(
            'content_element/faq_structured',
            static fn (FragmentTemplate $template, Response|null $response): Response => $response ?? new Response(),
        );

        $controller = new FaqStructuredController(new HtmlDecoder($insertTagParser));

        $method = new \ReflectionMethod($controller, 'getResponse');
        $method->invoke($controller, $template, $model, new Request());

        return $template;
    }
}
