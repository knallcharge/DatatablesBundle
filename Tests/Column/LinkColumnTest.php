<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\LinkColumn;
use Symfony\Component\Routing\RouterInterface;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class LinkColumnTest
 *
 * @internal
 */
#[CoversClass(LinkColumn::class)]
final class LinkColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testRenderSingleFieldGeneratesARouteLink(): void
    {
        $router = self::createStub(RouterInterface::class);
        $router->method('generate')->willReturn('/post/show/5');

        $column = new LinkColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'          => 'title',
                         'data'         => 'title',
                         'route'        => 'post_show',
                         'route_params' => ['id' => 5],
                     ]);
        $column->setRouter($router);

        $row = ['title' => 'Hello World'];
        $column->renderSingleField($row);

        self::assertSame('<a href="/post/show/5">Hello World</a>', $row['title']);
    }

    /**
     * @throws TypesException
     */
    public function testRenderSingleFieldGeneratesAnEmailLink(): void
    {
        $column = new LinkColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'   => 'email',
                         'data'  => 'email',
                         'email' => true,
                     ]);

        $row = ['email' => 'user@example.com'];
        $column->renderSingleField($row);

        self::assertSame('<a href="mailto:user@example.com">user@example.com</a>', $row['email']);
    }

    /**
     * @throws TypesException
     */
    public function testRenderSingleFieldUsesEmptyValueWhenARouteParamIsNull(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->never())->method('generate');

        $column = new LinkColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'          => 'title',
                         'data'         => 'title',
                         'route'        => 'post_show',
                         'route_params' => ['id' => null],
                         'empty_value'  => 'n/a',
                     ]);
        $column->setRouter($router);

        $row = ['title' => 'Hello'];
        $column->renderSingleField($row);

        self::assertSame('n/a', $row['title']);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     * @throws Exception
     */
    public function testRenderToManyJoinsEntriesWithTheSeparator(): void
    {
        $router = self::createStub(RouterInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn($route, $params) => '/post/show/' . $params['id'],
        );

        $column = new LinkColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'          => 'posts.title',
                         'data'         => 'posts[].title',
                         'route'        => 'post_show',
                         'route_params' => static fn(array $entry) => ['id' => $entry['id']],
                         'separator'    => ', ',
                     ]);
        $column->setRouter($router);

        $row = [
            'posts' => [
                ['title' => 'First', 'id' => 1],
                ['title' => 'Second', 'id' => 2],
            ],
        ];

        $column->renderToMany($row);

        self::assertSame(
            '<a href="/post/show/1">First</a>, <a href="/post/show/2">Second</a>',
            $row['posts'],
        );
    }

    /**
     * @throws TypesException
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderToManyUsesEmptyValueWhenThereAreNoEntries(): void
    {
        $column = new LinkColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'         => 'posts.title',
                         'data'        => 'posts[].title',
                         'route'       => 'post_show',
                         'empty_value' => 'none',
                     ]);

        $row = ['posts' => []];
        $column->renderToMany($row);

        self::assertSame('none', $row['posts']);
    }

    /**
     * @return void
     */
    public function testGetCellContentTemplate(): void
    {
        $column = new LinkColumn();

        self::assertSame('@SgDatatables/render/link.html.twig', $column->getCellContentTemplate());
    }

    /**
     * @return void
     */
    public function testGetColumnTypeIsAction(): void
    {
        $column = new LinkColumn();

        self::assertSame('action', $column->getColumnType());
    }
}
