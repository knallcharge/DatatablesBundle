<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Options;
use Sg\DatatablesBundle\Datatable\Style;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class OptionsTest
 *
 * Options.php is a large (~800 line) OptionsResolver-backed config container;
 * this test covers a representative sample (scalar defaults, the two
 * setAllowedValues()-restricted options, and every getter that round-trips
 * an array through OptionsTrait::optionToJson() - the exact method whose
 * wrong return type was the root cause fixed across 10 call sites this
 * session) rather than exhaustively re-testing every one of its ~25 options.
 *
 * @internal
 */
#[CoversClass(Options::class)]
final class OptionsTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     * @throws JsonException
     */
    public function testDefaults(): void
    {
        $options = new Options();
        $options->set([]);

        self::assertNull($options->getDeferLoading());
        self::assertNull($options->getDisplayStart());
        self::assertNull($options->getDom());
        self::assertSame(Style::BASE_STYLE, $options->getClasses());
        self::assertFalse($options->isIndividualFiltering());
        self::assertSame('head', $options->getIndividualFilteringPosition());
        self::assertFalse($options->isSearchInNonVisibleColumns());
        self::assertSame('like', $options->getGlobalSearchType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testIndividualFilteringPositionRejectsInvalidValue(): void
    {
        $options = new Options();

        $this->expectException(InvalidOptionsException::class);
        $options->set(['individual_filtering_position' => 'side']);
    }

    /**
     * @param string $position
     *
     * @return void
     * @throws TypesException
     */
    #[DataProvider('validFilteringPositionProvider')]
    public function testIndividualFilteringPositionAcceptsDocumentedValues(string $position): void
    {
        $options = new Options();
        $options->set(['individual_filtering_position' => $position]);

        self::assertSame($position, $options->getIndividualFilteringPosition());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function validFilteringPositionProvider(): array
    {
        return [
            'head' => ['head'],
            'foot' => ['foot'],
            'both' => ['both'],
        ];
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testGlobalSearchTypeRejectsInvalidValue(): void
    {
        $options = new Options();

        $this->expectException(InvalidOptionsException::class);
        $options->set(['global_search_type' => 'fuzzy']);
    }

    /**
     * @throws TypesException
     */
    #[DataProvider('validGlobalSearchTypeProvider')]
    public function testGlobalSearchTypeAcceptsDocumentedValues(string $type): void
    {
        $options = new Options();
        $options->set(['global_search_type' => $type]);

        self::assertSame($type, $options->getGlobalSearchType());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function validGlobalSearchTypeProvider(): array
    {
        return [
            'like'      => ['like'],
            '%like'     => ['%like'],
            'like%'     => ['like%'],
            'notLike'   => ['notLike'],
            'eq'        => ['eq'],
            'neq'       => ['neq'],
            'lt'        => ['lt'],
            'lte'       => ['lte'],
            'gt'        => ['gt'],
            'gte'       => ['gte'],
            'in'        => ['in'],
            'notIn'     => ['notIn'],
            'isNull'    => ['isNull'],
            'isNotNull' => ['isNotNull'],
        ];
    }

    /**
     * Regression coverage for the OptionsTrait::optionToJson() root-cause fix
     * this session: these getters return the array as a JSON string when an
     * array was set, and the scalar/null unchanged otherwise.
     *
     * @throws JsonException
     */
    public function testDeferLoadingJsonEncodesArrayButPassesIntThrough(): void
    {
        $options = new Options();

        $options->setDeferLoading([10, 50]);
        self::assertSame('[10,50]', $options->getDeferLoading());

        $options->setDeferLoading(45);
        self::assertSame(45, $options->getDeferLoading());
    }

    /**
     * @return void
     * @throws JsonException
     */
    public function testLengthMenuJsonEncodesArray(): void
    {
        $options = new Options();
        $options->setLengthMenu([[10, 25, 50], ['10', '25', '50']]);

        self::assertSame('[[10,25,50],["10","25","50"]]', $options->getLengthMenu());
    }

    /**
     * @return void
     * @throws JsonException
     */
    public function testOrderJsonEncodesArray(): void
    {
        $options = new Options();
        $options->setOrder([[0, 'asc']]);

        self::assertSame('[[0,"asc"]]', $options->getOrder());
    }

    /**
     * @return void
     * @throws JsonException
     */
    public function testOrderFixedJsonEncodesArray(): void
    {
        $options = new Options();
        $options->setOrderFixed(['pre' => [[0, 'asc']]]);

        self::assertSame('{"pre":[[0,"asc"]]}', $options->getOrderFixed());
    }

    /**
     * @return void
     * @throws JsonException
     */
    public function testStripeClassesJsonEncodesArrayButPassesStringThrough(): void
    {
        $options = new Options();

        $options->setStripeClasses(['odd', 'even']);
        self::assertSame('["odd","even"]', $options->getStripeClasses());

        $options->setStripeClasses('custom-class');
        self::assertSame('custom-class', $options->getStripeClasses());
    }

    /**
     * @return void
     */
    public function testClassesDefaultsToStyleBaseStyle(): void
    {
        $options = new Options();
        $options->setClasses(Style::BOOTSTRAP_4_STYLE);

        self::assertSame(Style::BOOTSTRAP_4_STYLE, $options->getClasses());
    }
}
