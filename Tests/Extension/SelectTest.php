<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Extension;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Extension\Select;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class SelectTest
 *
 * @internal
 */
#[CoversClass(Select::class)]
final class SelectTest extends TestCase
{
    /**
     * `set([])` is deliberately not exercised here: `configureOptions()` defaults
     * `items`/`style` to `null`, but their `setAllowedValues()` lists don't include
     * `null` (pre-existing, not touched - caught while writing this test), so
     * `set([])` always throws `InvalidOptionsException`. The constructor itself
     * never calls `set()` (`initOptions()` only resolves when told to), so a plain
     * `new Select()` is the correct way to observe its real defaults.
     */
    public function testDefaults(): void
    {
        $select = new Select();

        self::assertNull($select->getBlurable());
        self::assertNull($select->getClassName());
        self::assertNull($select->getInfo());
        self::assertNull($select->getItems());
        self::assertNull($select->getSelector());
        self::assertNull($select->getStyle());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSettersPopulateGetters(): void
    {
        $select = new Select();
        $select->set([
                         'blurable'   => true,
                         'class_name' => 'sg-selected',
                         'info'       => false,
                         'items'      => 'row',
                         'selector'   => 'td:first-child',
                         'style'      => 'multi',
                     ]);

        self::assertTrue($select->getBlurable());
        self::assertSame('sg-selected', $select->getClassName());
        self::assertFalse($select->getInfo());
        self::assertSame('row', $select->getItems());
        self::assertSame('td:first-child', $select->getSelector());
        self::assertSame('multi', $select->getStyle());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testItemsRejectsUnknownValue(): void
    {
        $select = new Select();

        $this->expectException(InvalidOptionsException::class);
        $select->set(['items' => 'not-a-valid-item']);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testStyleRejectsUnknownValue(): void
    {
        $select = new Select();

        $this->expectException(InvalidOptionsException::class);
        $select->set(['style' => 'not-a-valid-style']);
    }
}
