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

namespace Sg\DatatablesBundle\Datatable;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use InvalidArgumentException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

use function get_debug_type;
use function gettype;
use function in_array;
use function is_string;
use function sprintf;

/**
 * Class DatatableFactory
 */
final class DatatableFactory
{
    /**
     * The AuthorizationChecker service.
     *
     * @var AuthorizationCheckerInterface
     */
    protected $authorizationChecker;

    /**
     * The SecurityTokenStorage service.
     *
     * @var TokenStorageInterface
     */
    protected $securityToken;

    /**
     * The Translator service.
     *
     * @var TranslatorInterface
     */
    protected $translator;

    /**
     * The Router service.
     *
     * @var RouterInterface
     */
    protected $router;

    /**
     * The doctrine orm entity manager service.
     *
     * @var EntityManagerInterface
     */
    protected $entityManager;

    /**
     * The Twig Environment.
     *
     * @var Environment
     */
    protected $twig;

    /**
     * @param AuthorizationCheckerInterface $authorizationChecker
     * @param TokenStorageInterface         $securityToken
     * @param TranslatorInterface           $translator
     * @param RouterInterface               $router
     * @param EntityManagerInterface        $entityManager
     * @param Environment                   $twig
     */
    public function __construct(
        AuthorizationCheckerInterface $authorizationChecker,
        TokenStorageInterface         $securityToken,
                                      $translator,
        RouterInterface               $router,
        EntityManagerInterface        $entityManager,
        Environment                   $twig,
    ) {
        $this->authorizationChecker = $authorizationChecker;
        $this->securityToken        = $securityToken;

        if (!($translator instanceof TranslatorInterface)) {
            throw new InvalidArgumentException(
                sprintf(
                    'The $translator argument of %s must be an instance of %s, a %s was given.',
                    __CLASS__,
                    TranslatorInterface::class,
                    get_debug_type($translator),
                ),
            );
        }
        $this->translator    = $translator;
        $this->router        = $router;
        $this->entityManager = $entityManager;
        $this->twig          = $twig;
    }

    //-------------------------------------------------
    // Create Datatable
    //-------------------------------------------------

    /**
     * @param class-string<DatatableInterface> $class
     *
     * @return DatatableInterface
     * @throws Exception
     *
     */
    public function create($class): DatatableInterface
    {
        if (!is_string($class)) {
            $type = gettype($class);

            throw new Exception("DatatableFactory::create(): String expected, $type given");
        }

        if (class_exists($class) === false) {
            throw new Exception("DatatableFactory::create(): $class does not exist");
        }

        if (in_array(DatatableInterface::class, class_implements($class), true)) {
            return new $class(
                $this->authorizationChecker,
                $this->securityToken,
                $this->translator,
                $this->router,
                $this->entityManager,
                $this->twig,
            );
        }

        throw new Exception("DatatableFactory::create(): The class $class should implement the DatatableInterface.");
    }
}
