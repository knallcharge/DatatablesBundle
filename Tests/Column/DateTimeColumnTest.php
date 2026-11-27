<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\RandomException;
use Sg\DatatablesBundle\Datatable\Column\DateTimeColumn;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class DateTimeColumnTest
 *
 * @internal
 */
#[CoversClass(DateTimeColumn::class)]
final class DateTimeColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testDefaultDateFormatIsLll(): void
    {
        $column = new DateTimeColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'createdAt', 'data' => 'createdAt']);

        self::assertSame('lll', $column->getDateFormat());
        self::assertFalse($column->isTimeago());
    }

    /**
     * Regression test for this session's empty.notAllowed cleanup: the
     * type-sensitive replacement for empty($dateFormat) must still reject
     * both '' and the PHP-falsy string '0'.
     */
    public function testSetDateFormatRejectsAnEmptyString(): void
    {
        $column = new DateTimeColumn();

        $this->expectException(Exception::class);
        $column->setDateFormat('');
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testSetDateFormatRejectsTheStringZero(): void
    {
        $column = new DateTimeColumn();

        $this->expectException(Exception::class);
        $column->setDateFormat('0');
    }

    /**
     * @throws Exception
     */
    public function testSetDateFormatAcceptsANonEmptyString(): void
    {
        $column = new DateTimeColumn();
        $column->setDateFormat('YYYY-MM-DD');

        self::assertSame('YYYY-MM-DD', $column->getDateFormat());
    }

    /**
     * @throws TypesException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws RandomException
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderSingleFieldRendersTheDatetimeTemplate(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
             ->method('render')
             ->with(
                 '@SgDatatables/render/datetime.html.twig',
                 self::callback(
                     static fn(array $vars) => $vars['data'] === '2024-01-15' && $vars['date_format'] === 'lll',
                 ),
             )
             ->willReturn('<time>2024-01-15</time>');

        $column = new DateTimeColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set(['dql' => 'createdAt', 'data' => 'createdAt']);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');

        $row = ['createdAt' => '2024-01-15'];
        $column->renderSingleField($row);

        self::assertSame('<time>2024-01-15</time>', $row['createdAt']);
    }
}
