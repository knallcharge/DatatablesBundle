<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use NumberFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\NumberColumn;
use stdClass;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class NumberColumnTest
 *
 * @internal
 */
#[CoversClass(NumberColumn::class)]
final class NumberColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testFormatterIsRequired(): void
    {
        $column = new NumberColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(MissingOptionsException::class);
        $column->set(['dql' => 'price', 'data' => 'price']);
    }

    /**
     * @throws TypesException
     */
    public function testFormatterMustBeANumberFormatterInstance(): void
    {
        $column = new NumberColumn();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(InvalidOptionsException::class);
        $column->set(['dql' => 'price', 'data' => 'price', 'formatter' => new stdClass()]);
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws TypesException
     */
    public function testRenderSingleFieldFormatsTheValue(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            static fn($template, array $vars) => (string)$vars['data'],
        );

        $column = new NumberColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'       => 'price',
                         'data'      => 'price',
                         'formatter' => new NumberFormatter('en_US', NumberFormatter::DECIMAL),
                     ]);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');

        $row = ['price' => 1234];
        $column->renderSingleField($row);

        self::assertSame('1,234', $row['price']);
    }

    /**
     * @throws TypesException
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function testRenderSingleFieldFormatsCurrencyWhenConfigured(): void
    {
        $twig = self::createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            static fn($template, array $vars) => (string)$vars['data'],
        );

        $column = new NumberColumn();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->set([
                         'dql'                 => 'price',
                         'data'                => 'price',
                         'formatter'           => new NumberFormatter('en_US', NumberFormatter::CURRENCY),
                         'use_format_currency' => true,
                         'currency'            => 'USD',
                     ]);
        $column->setTwig($twig);
        $column->setDatatableName('my_table');

        $row = ['price' => 19.99];
        $column->renderSingleField($row);

        self::assertStringContainsString('19.99', $row['price']);
    }
}
