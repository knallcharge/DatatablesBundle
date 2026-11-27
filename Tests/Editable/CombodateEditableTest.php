<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Editable;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Editable\CombodateEditable;

/**
 * @internal
 */
#[CoversClass(CombodateEditable::class)]
final class CombodateEditableTest extends TestCase
{
    /**
     * @return void
     */
    public function testGetType(): void
    {
        self::assertSame('combodate', new CombodateEditable()->getType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $editable = new CombodateEditable();
        $editable->set([]);

        self::assertSame('YYYY-MM-DD', $editable->getFormat());
        self::assertNull($editable->getViewFormat());
        self::assertSame(1970, $editable->getMinYear());
        self::assertSame(2035, $editable->getMaxYear());
        self::assertSame(5, $editable->getMinuteStep());
        self::assertSame(1, $editable->getSecondStep());
        self::assertFalse($editable->isSmartDays());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingDefaults(): void
    {
        $editable = new CombodateEditable();
        $editable->set([
                           'format'      => 'DD/MM/YYYY',
                           'view_format' => 'DD.MM.YYYY',
                           'min_year'    => 2000,
                           'max_year'    => 2030,
                           'minute_step' => 15,
                           'second_step' => 10,
                           'smart_days'  => true,
                       ]);

        self::assertSame('DD/MM/YYYY', $editable->getFormat());
        self::assertSame('DD.MM.YYYY', $editable->getViewFormat());
        self::assertSame(2000, $editable->getMinYear());
        self::assertSame(2030, $editable->getMaxYear());
        self::assertSame(15, $editable->getMinuteStep());
        self::assertSame(10, $editable->getSecondStep());
        self::assertTrue($editable->isSmartDays());
    }
}
