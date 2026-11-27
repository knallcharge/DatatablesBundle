<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Column;

use Doctrine\DBAL\Types\Exception\TypesException;
use Doctrine\ORM\Mapping\ClassMetadata;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Column\AbstractColumn;
use Sg\DatatablesBundle\Datatable\Column\Column;
use Sg\DatatablesBundle\Datatable\Editable\TextEditable;

/**
 * Class AbstractColumnTest
 *
 * Tests the shared AbstractColumn behavior through the simplest concrete
 * subclass, Column.
 *
 * @internal
 */
#[CoversClass(AbstractColumn::class)]
final class AbstractColumnTest extends TestCase
{
    /**
     * @throws TypesException
     */
    public function testIndexGetterSetter(): void
    {
        $column = new Column();
        $column->initOptions();

        $column->setIndex(3);
        self::assertSame(3, $column->getIndex());
    }

    /**
     * @throws TypesException
     */
    public function testAddTypeOfAssociationAppendsToNullProperty(): void
    {
        $column = new Column();
        $column->initOptions();

        self::assertNull($column->getTypeOfAssociation());

        $column->addTypeOfAssociation(ClassMetadata::ONE_TO_MANY);
        $column->addTypeOfAssociation(ClassMetadata::MANY_TO_ONE);

        self::assertSame(
            [ClassMetadata::ONE_TO_MANY, ClassMetadata::MANY_TO_ONE],
            $column->getTypeOfAssociation(),
        );
    }

    /**
     * @throws TypesException
     * @throws Exception
     * @throws Exception
     */
    public function testIsAssociationIsTrueOnlyWhenDqlContainsADot(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $column->setDql('createdBy.username');
        self::assertTrue($column->isAssociation());

        $column2 = new Column();
        $column2->initOptions();
        $column2->setCustomDql(false);
        $column2->setDql('title');
        self::assertFalse($column2->isAssociation());
    }

    /**
     * @throws TypesException
     * @throws Exception
     */
    public function testIsToManyAssociationRequiresBothAssociationAndType(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);
        $column->setDql('comments.text');

        // no typeOfAssociation set yet => false
        self::assertFalse($column->isToManyAssociation());

        $column->setTypeOfAssociation([ClassMetadata::ONE_TO_MANY]);
        self::assertTrue($column->isToManyAssociation());

        $column->setTypeOfAssociation([ClassMetadata::MANY_TO_ONE]);
        self::assertFalse($column->isToManyAssociation());
    }

    /**
     * @throws TypesException
     */
    public function testDqlConstraintAllowsCustomDqlOrSimplePropertyPath(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        self::assertTrue($column->dqlConstraint('valid_property-path.sub'));
        self::assertFalse($column->dqlConstraint('invalid property path!'));

        $column->setCustomDql(true);
        self::assertTrue($column->dqlConstraint('anything at all!'));
    }

    /**
     * @throws Exception|TypesException
     */
    public function testSetDqlThrowsForAnInvalidDql(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->setCustomDql(false);

        $this->expectException(Exception::class);
        $column->setDql('not a valid dql!');
    }

    /**
     * @throws TypesException
     */
    public function testIsEditableContentRequiredIsFalseWithoutAnEditable(): void
    {
        $column = new Column();
        $column->initOptions();

        self::assertFalse($column->isEditableContentRequired([]));
    }

    /**
     * @throws TypesException
     * @throws Exception
     * @throws Exception
     */
    public function testIsEditableContentRequiredDelegatesToTheEditableClosure(): void
    {
        $column = new Column();
        $column->initOptions();

        $column->setEditable(new TextEditable());
        self::assertTrue($column->isEditableContentRequired([]));

        $editable = new TextEditable();
        $editable->setEditableIf(static fn(array $row) => false);
        $column->setEditable($editable);
        self::assertFalse($column->isEditableContentRequired([]));
    }

    /**
     * @throws TypesException
     */
    public function testDefaultColumnOptionsAreResolved(): void
    {
        $column = new Column();
        $column->initOptions();
        $column->set([]);

        self::assertTrue($column->getOrderable());
        self::assertTrue($column->getSearchable());
        self::assertTrue($column->getVisible());
        self::assertSame('leftJoin', $column->getJoinType());
        self::assertTrue($column->getSentInResponse());
        self::assertNull($column->getTitle());
    }
}
