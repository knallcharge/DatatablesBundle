<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Extension;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Extension\RowGroup;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * Class RowGroupTest
 *
 * Covers this session's `empty.notAllowed` rewrite: `is_string($x) && ($x === '' || $x === '0')`
 * must behave exactly like the `empty()` call it replaced for every string setter here.
 *
 * @internal
 */
#[CoversClass(RowGroup::class)]
final class RowGroupTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDataSrcIsRequired(): void
    {
        $rowGroup = new RowGroup();

        $this->expectException(MissingOptionsException::class);
        $rowGroup->set([]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $rowGroup = new RowGroup();
        $rowGroup->set(['data_src' => 'group']);

        self::assertSame('group', $rowGroup->getDataSrc());
        self::assertTrue($rowGroup->getEnable());
    }

    /**
     * @return array<string, array{0: non-empty-string}>
     */
    public static function emptyStringSetterProvider(): array
    {
        return [
            'setDataSrc'        => ['setDataSrc'],
            'setClassName'      => ['setClassName'],
            'setEmptyDataGroup' => ['setEmptyDataGroup'],
            'setEndClassName'   => ['setEndClassName'],
            'setStartClassName' => ['setStartClassName'],
        ];
    }

    /**
     * @throws Exception
     */
    #[DataProvider('emptyStringSetterProvider')]
    public function testSetterRejectsEmptyString(string $setter): void
    {
        $rowGroup = new RowGroup();

        $this->expectException(Exception::class);
        $rowGroup->{$setter}('');
    }

    /**
     * @throws Exception
     */
    #[DataProvider('emptyStringSetterProvider')]
    public function testSetterRejectsStringZero(string $setter): void
    {
        $rowGroup = new RowGroup();

        $this->expectException(Exception::class);
        $rowGroup->{$setter}('0');
    }

    /**
     * @throws Exception
     */
    #[DataProvider('emptyStringSetterProvider')]
    public function testSetterAcceptsNonEmptyString(string $setter): void
    {
        $rowGroup = new RowGroup();

        $rowGroup->{$setter}('a-real-value');

        self::assertTrue(true); // no exception thrown
    }

    /**
     * @throws Exception
     */
    public function testSetStartRenderRequiresTemplate(): void
    {
        $rowGroup = new RowGroup();

        $this->expectException(Exception::class);
        $rowGroup->setStartRender(['vars' => []]);
    }

    /**
     * @throws Exception
     */
    public function testSetStartRenderAcceptsTemplateAndVars(): void
    {
        $rowGroup = new RowGroup();
        $rowGroup->setStartRender(['template' => '@App/start.html.twig', 'vars' => ['x' => 1]]);

        self::assertSame(['template' => '@App/start.html.twig', 'vars' => ['x' => 1]], $rowGroup->getStartRender());
    }

    /**
     * @throws Exception
     */
    public function testSetEndRenderRejectsUnknownKey(): void
    {
        $rowGroup = new RowGroup();

        $this->expectException(Exception::class);
        $rowGroup->setEndRender(['template' => '@App/end.html.twig', 'bogus' => true]);
    }
}
