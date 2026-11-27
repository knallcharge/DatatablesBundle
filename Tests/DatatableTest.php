<?php
declare(strict_types=1);

/*
 * This file is part of the SgDatatablesBundle package.
 *
 * (c) stwe <https://github.com/stwe/DatatablesBundle>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Exception;
use LogicException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use ReflectionClass;
use ReflectionException;
use Sg\DatatablesBundle\Datatable\AbstractDatatable;
use Sg\DatatablesBundle\Tests\Datatables\PostDatatable;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * Class DatatableTest
 *
 * @internal
 */
#[CoversNothing]
final class DatatableTest extends TestCase
{
    /**
     * @throws Exception
     *
     * @throws InvalidArgumentException|TypesException
     */
    public function testCreate(): void
    {
        $tableClass = PostDatatable::class;

        $authorizationChecker = self::createStub(AuthorizationCheckerInterface::class);
        $securityToken        = self::createStub(TokenStorageInterface::class);
        $translator           = self::createStub(TranslatorInterface::class);
        $router               = self::createStub(RouterInterface::class);
        $twig                 = self::createStub(Environment::class);

        $entityManager = $this->getMockBuilder(EntityManager::class)
                              ->disableOriginalConstructor()
                              ->onlyMethods(
                                  ['getClassMetadata'],
                              )
                              ->getMock();

        $entityManager->expects($this->once())
                      ->method('getClassMetadata')
                      ->willReturn($this->getClassMetadataMock());

        $table = new $tableClass($authorizationChecker, $securityToken, $translator, $router, $entityManager, $twig);

        self::assertSame('post_datatable', $table->getName());

        $table->buildDatatable();
    }

    /**
     * @throws ReflectionException
     */
    public function testInvalidName(): void
    {
        $authorizationChecker = self::createStub(AuthorizationCheckerInterface::class);
        $securityToken        = self::createStub(TokenStorageInterface::class);
        $translator           = self::createStub(TranslatorInterface::class);
        $router               = self::createStub(RouterInterface::class);
        $twig                 = self::createStub(Environment::class);

        $entityManager = $this->getMockBuilder(EntityManager::class)
                              ->disableOriginalConstructor()
                              ->onlyMethods(
                                  ['getClassMetadata'],
                              )
                              ->getMock();

        // The constructor is expected to throw in validateName() before ever reaching
        // $entityManager->getClassMetadata(), since the name 'invalid.name' fails NAME_REGEX.
        $entityManager->expects($this->never())
                      ->method('getClassMetadata');

        $mock = $this->getMockBuilder(AbstractDatatable::class)
                     ->disableOriginalConstructor()
                     ->onlyMethods(['getName', 'buildDatatable', 'getEntity'])
                     ->getMock();
        $mock->expects($this->once())
             ->method('getName')
             ->willReturn('invalid.name');

        $refledtionClass = new ReflectionClass(AbstractDatatable::class);
        $constructor     = $refledtionClass->getConstructor();
        self::assertNotNull($constructor);
        $this->expectException(LogicException::class);
        $constructor->invoke($mock, $authorizationChecker, $securityToken, $translator, $router, $entityManager, $twig);
    }

    /**
     * @return MockObject
     */
    public function getClassMetadataMock(): MockObject
    {
        $mock = $this->getMockBuilder(ClassMetadata::class)
                     ->disableOriginalConstructor()
                     ->onlyMethods(['getName'])
                     ->getMock();

        $mock->expects($this->once())
             ->method('getName')
             ->willReturn('AppBundle\Entity\Post');

        return $mock;
    }
}
