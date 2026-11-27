<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Controller;

use DateTime;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;
use Sg\DatatablesBundle\Controller\DatatableController;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Class DatatableControllerTest
 *
 * Tests the private helpers of `DatatableController` directly via reflection
 * (same pattern as `ArrayColumnTest::callMethod()`), since the full `editAction()`
 * HTTP flow needs a wired Symfony container (CSRF token manager, security voters,
 * entity manager) that would make this a functional/integration test rather than
 * a unit test.
 *
 * @internal
 */
#[CoversClass(DatatableController::class)]
final class DatatableControllerTest extends TestCase
{
    /**
     * This session found and fixed a real, severe regression here:
     * `assertFieldIsEditable()` used to reject every to-many inline edit, because it
     * split the property path only on `.`, never stripping the `[n]` array-index
     * suffix that `Helper::getPropertyPathObjectNotation()` produces for a to-many
     * field (e.g. `'comments[3].createdBy.username'`). This pins down the fix: the
     * exact same path that used to throw must now pass.
     *
     * @throws ReflectionException
     */
    public function testAssertFieldIsEditableAcceptsTheToManyBracketIndexSuffix(): void
    {
        $postMetadata = self::createStub(ClassMetadata::class);
        $postMetadata->method('hasField')->willReturn(false);
        $postMetadata->method('hasAssociation')->willReturnMap([
                                                                   ['comments', true],
                                                               ]);
        $postMetadata->method('getAssociationTargetClass')->willReturnMap([
                                                                              ['comments', 'App\Entity\Comment'],
                                                                          ]);

        $commentMetadata = self::createStub(ClassMetadata::class);
        $commentMetadata->method('hasField')->willReturn(false);
        $commentMetadata->method('hasAssociation')->willReturnMap([
                                                                      ['createdBy', true],
                                                                  ]);
        $commentMetadata->method('getAssociationTargetClass')->willReturnMap([
                                                                                 ['createdBy', 'App\Entity\User'],
                                                                             ]);

        $userMetadata = self::createStub(ClassMetadata::class);
        $userMetadata->method('hasField')->willReturnMap([
                                                             ['username', true],
                                                         ]);
        $userMetadata->method('hasAssociation')->willReturn(false);

        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturnMap([
                                                                      ['App\Entity\Post', $postMetadata],
                                                                      ['App\Entity\Comment', $commentMetadata],
                                                                      ['App\Entity\User', $userMetadata],
                                                                  ]);

        $controller = new DatatableController();

        // Must not throw: this is the exact path shape 'comments[3].createdBy.username'
        // that was unconditionally rejected before the fix.
        self::callMethod($controller, 'assertFieldIsEditable', [
            'App\Entity\Post',
            'comments[3].createdBy.username',
            $entityManager,
        ]);

        self::assertTrue(true); // no exception thrown
    }

    /**
     * @throws ReflectionException
     */
    public function testAssertFieldIsEditableRejectsAnUnmappedField(): void
    {
        $metadata = self::createStub(ClassMetadata::class);
        $metadata->method('hasField')->willReturn(false);
        $metadata->method('hasAssociation')->willReturn(false);

        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturn($metadata);

        $controller = new DatatableController();

        $this->expectException(AccessDeniedException::class);
        self::callMethod($controller, 'assertFieldIsEditable', [
            'App\Entity\Post',
            'notARealField',
            $entityManager,
        ]);
    }

    /**
     * This session's own datetime null-handling fix: clearing a datetime field now
     * sets `null` instead of `new DateTime('')` silently defaulting to "now".
     *
     * @throws ReflectionException
     * @throws Exception
     */
    public function testNormalizeValueMapsEmptyDatetimeToNull(): void
    {
        $controller = new DatatableController();

        $result = self::callMethod($controller, 'normalizeValue', [Types::DATETIME_MUTABLE, '']);

        self::assertNull($result);
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testNormalizeValueParsesARealDatetimeString(): void
    {
        $controller = new DatatableController();

        $result = self::callMethod($controller, 'normalizeValue', [Types::DATETIME_MUTABLE, '2024-01-15 10:30:00']);

        self::assertInstanceOf(DateTime::class, $result);
        self::assertSame('2024-01-15 10:30:00', $result->format('Y-m-d H:i:s'));
    }

    /**
     * @return array<string, array{0: string, 1: mixed, 2: mixed}>
     */
    public static function normalizeValueProvider(): array
    {
        return [
            'integer'  => [Types::INTEGER, '42', 42],
            'smallint' => [Types::SMALLINT, '7', 7],
            'bigint'   => [Types::BIGINT, '9999999999', '9999999999'],
            'float'    => [Types::FLOAT, '3.5', 3.5],
            'decimal'  => [Types::DECIMAL, '3.5', 3.5],
            'string'   => [Types::STRING, 'hello', 'hello'],
            'text'     => [Types::TEXT, 'hello', 'hello'],
        ];
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    #[DataProvider('normalizeValueProvider')]
    public function testNormalizeValueConvertsEachKnownType(string $type, mixed $input, mixed $expected): void
    {
        $controller = new DatatableController();

        self::assertSame($expected, self::callMethod($controller, 'normalizeValue', [$type, $input]));
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testNormalizeValueRejectsAnUneditableType(): void
    {
        $controller = new DatatableController();

        $this->expectException(Exception::class);
        self::callMethod($controller, 'normalizeValue', [Types::BLOB, 'x']);
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testStrToBoolConvertsTrueVariants(): void
    {
        $controller = new DatatableController();

        self::assertTrue(self::callMethod($controller, 'strToBool', ['true']));
        self::assertTrue(self::callMethod($controller, 'strToBool', ['1']));
        self::assertTrue(self::callMethod($controller, 'strToBool', ['TRUE']));
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testStrToBoolConvertsFalseVariants(): void
    {
        $controller = new DatatableController();

        self::assertFalse(self::callMethod($controller, 'strToBool', ['false']));
        self::assertFalse(self::callMethod($controller, 'strToBool', ['0']));
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testStrToBoolConvertsNullVariant(): void
    {
        $controller = new DatatableController();

        self::assertNull(self::callMethod($controller, 'strToBool', ['null']));
    }

    /**
     * @throws ReflectionException
     * @throws Exception
     */
    public function testStrToBoolRejectsAnUnknownString(): void
    {
        $controller = new DatatableController();

        $this->expectException(Exception::class);
        self::callMethod($controller, 'strToBool', ['maybe']);
    }

    /**
     * @throws ReflectionException
     */
    public function testGetEntityByPkReturnsTheFoundEntity(): void
    {
        $entity = new class {};

        $repository = self::createStub(EntityRepository::class);
        $repository->method('find')->willReturn($entity);

        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        $controller = new DatatableController();

        self::assertSame($entity, self::callMethod($controller, 'getEntityByPk', ['App\Entity\Post', 1, $entityManager]));
    }

    /**
     * @param array<int, mixed> $args
     *
     * @throws ReflectionException
     */
    private static function callMethod(object $obj, string $name, array $args): mixed
    {
        $class = new ReflectionClass($obj);

        return $class->getMethod($name)->invokeArgs($obj, $args);
    }
}
