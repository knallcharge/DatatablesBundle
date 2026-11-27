<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Editable;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Editable\SelectEditable;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * @internal
 */
#[CoversClass(SelectEditable::class)]
final class SelectEditableTest extends TestCase
{
    /**
     * @return void
     */
    public function testGetType(): void
    {
        self::assertSame('select', new SelectEditable()->getType());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSourceIsRequired(): void
    {
        $editable = new SelectEditable();

        $this->expectException(MissingOptionsException::class);
        $editable->set([]);
    }

    /**
     * Regression test for this session's `empty.countComparison` fix:
     * setSource() now rejects an empty array via `count($source) === 0`,
     * the exact type-sensitive equivalent of the previous `empty($source)`.
     */
    public function testSetSourceRejectsAnEmptyArray(): void
    {
        $editable = new SelectEditable();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('SelectEditable::setSource(): The source array should contain at least one element.');
        $editable->setSource([]);
    }

    /**
     * @return void
     * @throws JsonException
     * @throws Exception
     */
    public function testSetSourceAcceptsANonEmptyArray(): void
    {
        $editable = new SelectEditable();
        $editable->setSource(['1' => 'Yes', '0' => 'No']);

        self::assertSame('{"1":"Yes","0":"No"}', $editable->getSource());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testConfiguringViaSetGoesThroughTheSameValidation(): void
    {
        $editable = new SelectEditable();

        $this->expectException(Exception::class);
        $editable->set(['source' => []]);
    }

    /**
     * @return void
     * @throws TypesException
     * @throws JsonException
     */
    public function testGetSourceReturnsJsonNotTheRawArray(): void
    {
        $editable = new SelectEditable();
        $editable->set(['source' => ['a' => 'Alpha', 'b' => 'Beta']]);

        $source = $editable->getSource();

        self::assertIsString($source);
        self::assertSame(['a' => 'Alpha', 'b' => 'Beta'], json_decode($source, true, 512, JSON_THROW_ON_ERROR));
    }
}
