<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Exception;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\DatatableFactory;
use Sg\DatatablesBundle\Tests\Datatables\PostDatatable;
use stdClass;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * Class DatatableFactoryTest
 *
 * @internal
 */
#[CoversClass(DatatableFactory::class)]
final class DatatableFactoryTest extends TestCase
{
    /**
     * @return DatatableFactory
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    private function createFactory(): DatatableFactory
    {
        $authorizationChecker = self::createStub(AuthorizationCheckerInterface::class);
        $securityToken        = self::createStub(TokenStorageInterface::class);
        $translator           = self::createStub(TranslatorInterface::class);
        $router               = self::createStub(RouterInterface::class);
        $twig                 = self::createStub(Environment::class);

        $classMetadata = DatatableFactoryTest::createConfiguredStub(ClassMetadata::class, [
            'getName' => 'AppBundle\Entity\Post',
        ]);

        $entityManager = DatatableFactoryTest::createConfiguredStub(EntityManager::class, [
            'getClassMetadata' => $classMetadata,
        ]);

        return new DatatableFactory($authorizationChecker, $securityToken, $translator, $router, $entityManager, $twig);
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testConstructorRejectsNonTranslator(): void
    {
        $authorizationChecker = self::createStub(AuthorizationCheckerInterface::class);
        $securityToken        = self::createStub(TokenStorageInterface::class);
        $router               = self::createStub(RouterInterface::class);
        $twig                 = self::createStub(Environment::class);
        $entityManager        = self::createStub(EntityManager::class);

        $this->expectException(InvalidArgumentException::class);
        /** @phpstan-ignore argument.type */
        new DatatableFactory($authorizationChecker, $securityToken, new stdClass(), $router, $entityManager, $twig);
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws Exception
     */
    public function testCreateReturnsInstanceOfRequestedDatatable(): void
    {
        $factory   = $this->createFactory();
        $datatable = $factory->create(PostDatatable::class);

        self::assertInstanceOf(PostDatatable::class, $datatable);
        self::assertSame('post_datatable', $datatable->getName());
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testCreateThrowsOnNonStringClass(): void
    {
        $factory = $this->createFactory();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('String expected');
        /** @phpstan-ignore argument.type */
        $factory->create(123);
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testCreateThrowsOnNonExistentClass(): void
    {
        $factory = $this->createFactory();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('does not exist');
        $factory->create('Sg\DatatablesBundle\Tests\Datatables\DoesNotExist');
    }

    /**
     * @return void
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testCreateThrowsWhenClassDoesNotImplementDatatableInterface(): void
    {
        $factory = $this->createFactory();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('should implement the DatatableInterface');
        $factory->create(stdClass::class);
    }
}
