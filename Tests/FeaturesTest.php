<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Features;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class FeaturesTest
 *
 * @internal
 */
#[CoversClass(Features::class)]
final class FeaturesTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaultsAreAllNull(): void
    {
        $features = new Features();
        $features->set([]);

        self::assertNull($features->getAutoWidth());
        self::assertNull($features->getDeferRender());
        self::assertNull($features->getInfo());
        self::assertNull($features->getLengthChange());
        self::assertNull($features->getOrdering());
        self::assertNull($features->getPaging());
        self::assertNull($features->getProcessing());
        self::assertNull($features->getScrollX());
        self::assertNull($features->getScrollY());
        self::assertNull($features->getSearching());
        self::assertNull($features->getStateSave());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolver(): void
    {
        $features = new Features();
        $features->set([
                           'auto_width'    => false,
                           'defer_render'  => true,
                           'info'          => false,
                           'length_change' => false,
                           'ordering'      => false,
                           'paging'        => false,
                           'processing'    => true,
                           'scroll_x'      => true,
                           'scroll_y'      => '400px',
                           'searching'     => false,
                           'state_save'    => true,
                       ]);

        self::assertFalse($features->getAutoWidth());
        self::assertTrue($features->getDeferRender());
        self::assertFalse($features->getInfo());
        self::assertFalse($features->getLengthChange());
        self::assertFalse($features->getOrdering());
        self::assertFalse($features->getPaging());
        self::assertTrue($features->getProcessing());
        self::assertTrue($features->getScrollX());
        self::assertSame('400px', $features->getScrollY());
        self::assertFalse($features->getSearching());
        self::assertTrue($features->getStateSave());
    }

    /**
     * @return void
     */
    public function testDirectSetters(): void
    {
        $features = new Features();
        $features->setPaging(true);

        self::assertTrue($features->getPaging());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testScrollYRejectsNonStringType(): void
    {
        $features = new Features();

        $this->expectException(InvalidOptionsException::class);
        $features->set(['scroll_y' => 400]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAutoWidthRejectsNonBoolType(): void
    {
        $features = new Features();

        $this->expectException(InvalidOptionsException::class);
        $features->set(['auto_width' => 'yes']);
    }
}
