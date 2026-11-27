<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\AttributeColumn;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class AttributeColumnTest
 *
 * @internal
 */
#[CoversClass(AttributeColumn::class)]
final class AttributeColumnTest extends TestCase
{
    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     */
    public function testRenderSingleFieldWrapsTheDataWithAttributes(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/attributeColumn.html.twig',
                 ['attributes' => ['class' => 'highlight'], 'data' => 'Hello'],
             )
             ->willReturn('<span class="highlight">Hello</span>');

        $column = new AttributeColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'title', 'data' => 'title', 'attributes' => ['class' => 'highlight']]);
        $column->setTwig($twig);

        $row = ['title' => 'Hello'];
        $column->renderSingleField($row);

        self::assertSame('<span class="highlight">Hello</span>', $row['title']);
    }

    /**
     * Regression test: renderToMany() used to be permanently dead code,
     * guarded by isEditableContentRequired() which is always false for this
     * column (it only uses FilterableTrait, never EditableTrait). This
     * session's fix made the method body actually execute for a to-many
     * association. Confirm it really renders every entry.
     *
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     */
    public function testRenderToManyActuallyRendersEveryEntry(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturn('<span>wrapped</span>');

        $column = new AttributeColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'comments.text', 'data' => 'comments[].text']);
        $column->setTwig($twig);

        $row = [
            'comments' => [
                ['text' => 'first'],
                ['text' => 'second'],
            ],
        ];

        $column->renderToMany($row);

        self::assertSame('<span>wrapped</span>', $row['comments'][0]['text']);
        self::assertSame('<span>wrapped</span>', $row['comments'][1]['text']);
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     */
    public function testRenderToManyLeavesRowUntouchedWhenPathIsNotReadable(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->never())->method('render');

        $column = new AttributeColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'comments.text', 'data' => 'comments[].text']);
        $column->setTwig($twig);

        $row = [];
        $column->renderToMany($row);

        self::assertSame([], $row);
    }

    /**
     * @throws TypesException
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testAttributesOptionAcceptsAClosure(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            static fn($template, array $vars) => json_encode($vars['attributes'], JSON_THROW_ON_ERROR),
        );

        $column = new AttributeColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'        => 'title',
                         'data'       => 'title',
                         'attributes' => static fn(array $row) => ['data-id' => $row['id']],
                     ]);
        $column->setTwig($twig);

        $row = ['title' => 'Hello', 'id' => 7];
        $column->renderSingleField($row);

        self::assertSame('{"data-id":7}', $row['title']);
    }

    /**
     * @return void
     */
    public function testGetColumnTypeIsAction(): void
    {
        $column = new AttributeColumn();

        self::assertSame('action', $column->getColumnType());
    }
}
