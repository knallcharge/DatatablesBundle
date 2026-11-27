<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\ImageColumn;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class ImageColumnTest
 *
 * @internal
 */
#[CoversClass(ImageColumn::class)]
final class ImageColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testImagineFilterAndRelativePathAreRequired(): void
    {
        $column = new ImageColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(MissingOptionsException::class);
        $column->set(['dql' => 'image', 'data' => 'image']);
    }

    /**
     * @throws TypesException
     */
    public function testEnlargeThrowsWithoutAnImagineFilterEnlarged(): void
    {
        $column = new ImageColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $column->set([
                         'dql'            => 'image',
                         'data'           => 'image',
                         'imagine_filter' => 'thumb',
                         'relative_path'  => '/uploads',
                         'enlarge'        => true,
                     ]);
    }

    /**
     * @throws TypesException
     */
    public function testEnlargeIsAcceptedWithAnImagineFilterEnlarged(): void
    {
        $column = new ImageColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'                     => 'image',
                         'data'                    => 'image',
                         'imagine_filter'          => 'thumb',
                         'relative_path'           => '/uploads',
                         'imagine_filter_enlarged' => 'thumb_big',
                         'enlarge'                 => true,
                     ]);

        self::assertTrue($column->isEnlarge());
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testRenderSingleFieldRendersTheThumbTemplate(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/thumb.html.twig',
                 self::callback(
                     static fn(array $vars) => $vars['data'] === 'photo.jpg' && $vars['image_class'] === 'sg-datatables-my_table-image',
                 ),
             )
             ->willReturn('<img src="photo.jpg">');

        $column = new ImageColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'            => 'image',
                         'data'           => 'image',
                         'imagine_filter' => 'thumb',
                         'relative_path'  => '/uploads',
                     ]);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');

        $row = ['image' => 'photo.jpg'];
        $column->renderSingleField($row);

        self::assertSame('<img src="photo.jpg">', $row['image']);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testRenderToManyRendersAPlaceholderWhenThereAreNoImages(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/thumb.html.twig',
                 self::callback(
                     static fn(array $vars) => $vars['data'] === null && $vars['image_class'] === 'sg-datatables-my_table-gallery-image',
                 ),
             )
             ->willReturn('<img class="placeholder">');

        $column = new ImageColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'            => 'images.fileName',
                         'data'           => 'images[].fileName',
                         'imagine_filter' => 'thumb',
                         'relative_path'  => '/uploads',
                     ]);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');

        $row = ['images' => []];
        $column->renderToMany($row);

        self::assertSame('<img class="placeholder">', $row['images'][0]['fileName']);
    }

    /**
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderToManyRendersEveryImage(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturn('<img>');

        $column = new ImageColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'            => 'images.fileName',
                         'data'           => 'images[].fileName',
                         'imagine_filter' => 'thumb',
                         'relative_path'  => '/uploads',
                     ]);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');

        $row = ['images' => [['fileName' => 'a.jpg'], ['fileName' => 'b.jpg']]];
        $column->renderToMany($row);

        self::assertSame('<img>', $row['images'][0]['fileName']);
        self::assertSame('<img>', $row['images'][1]['fileName']);
    }
}
