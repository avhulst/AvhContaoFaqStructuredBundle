<?php

declare(strict_types=1);

namespace Avh\Contao\FaqStructuredBundle\Tests\JsonLd;

use Contao\CoreBundle\Routing\ResponseContext\JsonLd\JsonLdManager;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContext;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\CoreBundle\Twig\Runtime\SchemaOrgRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Pins the overwrite bug by running the real Contao chain:
 * SchemaOrgRuntime::add() stores the node under $jsonLd['identifier'] ??
 * Graph::IDENTIFIER_DEFAULT, and Spatie\SchemaOrg\Graph::set() overwrites
 * silently on a collision.
 */
class FaqPageGraphTest extends TestCase
{
    public function testTwoElementsProduceTwoFaqPageNodes(): void
    {
        [$manager, $runtime] = $this->bootResponseContext();

        $runtime->add($this->schemaOrgData(42, 'Frage Eins?'));
        $runtime->add($this->schemaOrgData(43, 'Frage Zwei?'));

        $faqPages = $this->faqPageNodes($manager);

        // Without the identifier both nodes share Graph::IDENTIFIER_DEFAULT and the
        // second one replaces the first — this assertion would then fail with 1.
        $this->assertCount(2, $faqPages);
        $this->assertSame('#/schema/faq-structured/42', $faqPages[0]['@id']);
        $this->assertSame('#/schema/faq-structured/43', $faqPages[1]['@id']);
        $this->assertSame('Frage Eins?', $faqPages[0]['mainEntity'][0]['name']);
        $this->assertSame('Frage Zwei?', $faqPages[1]['mainEntity'][0]['name']);
    }

    public function testIdentifierIsSerializedAsAtId(): void
    {
        [$manager, $runtime] = $this->bootResponseContext();

        $runtime->add($this->schemaOrgData(42, 'Frage?'));

        $node = $this->faqPageNodes($manager)[0];

        $this->assertSame('#/schema/faq-structured/42', $node['@id']);
        $this->assertArrayNotHasKey('identifier', $node);
    }

    public function testDoesNotCollideWithTheCoreFaqBundleNamespace(): void
    {
        [$manager, $runtime] = $this->bootResponseContext();

        // contao/faq-bundle writes "#/schema/faq/<tl_module.id>" — our tl_content ID
        // may be the same number, so the prefixes have to differ.
        $runtime->add(['@type' => 'FAQPage', 'identifier' => '#/schema/faq/42', 'mainEntity' => []]);
        $runtime->add($this->schemaOrgData(42, 'Frage?'));

        $this->assertCount(2, $this->faqPageNodes($manager));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function faqPageNodes(JsonLdManager $manager): array
    {
        $graph = $manager->getGraphForSchema(JsonLdManager::SCHEMA_ORG)->toArray();

        return array_values(array_filter(
            $graph['@graph'],
            static fn (array $node): bool => 'FAQPage' === ($node['@type'] ?? null),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function schemaOrgData(int $id, string $question): array
    {
        return [
            '@type' => 'FAQPage',
            'identifier' => '#/schema/faq-structured/'.$id,
            'mainEntity' => [
                [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Antwort.'],
                ],
            ],
        ];
    }

    /**
     * @return array{JsonLdManager, SchemaOrgRuntime}
     */
    private function bootResponseContext(): array
    {
        $responseContext = new ResponseContext();
        $manager = new JsonLdManager($responseContext);
        $responseContext->add($manager);

        $requestStack = new RequestStack();
        $requestStack->push(new Request());

        $accessor = new ResponseContextAccessor($requestStack);
        $accessor->setResponseContext($responseContext);

        return [$manager, new SchemaOrgRuntime($accessor)];
    }
}
