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
use InvalidArgumentException;
use LogicException;
use Override;
use Sg\DatatablesBundle\Datatable\Column\ColumnBuilder;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

use function array_key_exists;
use function get_debug_type;
use function sprintf;

/**
 * Class AbstractDatatable
 */
abstract class AbstractDatatable implements DatatableInterface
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
    protected $em;

    /**
     * The Twig Environment.
     *
     * @var Environment
     */
    protected $twig;

    /**
     * A ColumnBuilder instance.
     *
     * @var ColumnBuilder
     */
    protected $columnBuilder;

    /**
     * An Ajax instance.
     *
     * @var Ajax
     */
    protected $ajax;

    /**
     * An Options instance.
     *
     * @var Options
     */
    protected $options;

    /**
     * A Features instance.
     *
     * @var Features
     */
    protected $features;

    /**
     * A Callbacks instance.
     *
     * @var Callbacks
     */
    protected $callbacks;

    /**
     * A Events instance.
     *
     * @var Events
     */
    protected $events;

    /**
     * An Extensions instance.
     *
     * @var Extensions
     */
    protected $extensions;

    /**
     * A Language instance.
     *
     * @var Language
     */
    protected $language;

    /**
     * The unique id for this instance.
     *
     * @var int
     */
    protected $uniqueId;

    /**
     * The PropertyAccessor.
     *
     * @var PropertyAccessor
     */
    protected $accessor;

    //-------------------------------------------------

    /**
     * Used to generate unique names.
     *
     * @var array<string, int>
     */
    protected static $uniqueCounter = [];

    /**
     * @param TranslatorInterface $translator
     *
     * @throws LogicException
     */
    public function __construct(
        AuthorizationCheckerInterface $authorizationChecker,
        TokenStorageInterface         $securityToken,
                                      $translator,
        RouterInterface               $router,
        EntityManagerInterface        $em,
        Environment                   $twig,
    ) {
        $this->validateName();

        if (array_key_exists($this->getName(), self::$uniqueCounter)) {
            $this->uniqueId = ++self::$uniqueCounter[$this->getName()];
        } else {
            self::$uniqueCounter[$this->getName()] = 1;
            $this->uniqueId                        = 1;
        }

        $this->authorizationChecker = $authorizationChecker;
        $this->securityToken        = $securityToken;

        if (!($translator instanceof TranslatorInterface)) {
            throw new InvalidArgumentException(
                sprintf(
                    'The $translator argument of %s must be an instance of %s, a %s was given.',
                    static::class,
                    TranslatorInterface::class,
                    get_debug_type($translator),
                ),
            );
        }
        $this->translator = $translator;
        $this->router     = $router;
        $this->em         = $em;
        $this->twig       = $twig;

        $metadata            = $em->getClassMetadata($this->getEntity());
        $this->columnBuilder = new ColumnBuilder($metadata, $twig, $router, $this->getName(), $em);

        $this->ajax       = new Ajax();
        $this->options    = new Options();
        $this->features   = new Features();
        $this->callbacks  = new Callbacks();
        $this->events     = new Events();
        $this->extensions = new Extensions();
        $this->language   = new Language();

        $this->accessor = PropertyAccess::createPropertyAccessor();
    }

    //-------------------------------------------------
    // DatatableInterface
    //-------------------------------------------------

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getLineFormatter()
    {
        return null;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getColumnBuilder()
    {
        return $this->columnBuilder;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getAjax()
    {
        return $this->ajax;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getOptions()
    {
        return $this->options;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getFeatures()
    {
        return $this->features;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getCallbacks()
    {
        return $this->callbacks;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getEvents()
    {
        return $this->events;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getExtensions()
    {
        return $this->extensions;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getLanguage()
    {
        return $this->language;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getEntityManager()
    {
        return $this->em;
    }

    /**
     * {@inheritdoc}
     *
     * @param array<object> $entities
     *
     * @return array<int|string, mixed>
     */
    #[Override]
    public function getOptionsArrayFromEntities($entities, $keyFrom = 'id', $valueFrom = 'name')
    {
        $options = [];

        foreach ($entities as $entity) {
            if ($this->accessor->isReadable($entity, $keyFrom) === true && $this->accessor->isReadable($entity, $valueFrom) === true) {
                $options[$this->accessor->getValue($entity, $keyFrom)] = $this->accessor->getValue($entity, $valueFrom);
            }
        }

        return $options;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getUniqueId()
    {
        return $this->uniqueId;
    }

    /**
     * {@inheritdoc}
     */
    #[Override]
    public function getUniqueName()
    {
        return $this->getName() . ($this->getUniqueId() > 1 ? '-' . $this->getUniqueId() : '');
    }

    //-------------------------------------------------
    // Private
    //-------------------------------------------------

    /**
     * Checks the name only contains letters, numbers, underscores or dashes.
     *
     * @throws LogicException
     */
    private function validateName(): void
    {
        $name = $this->getName();
        if (preg_match(self::NAME_REGEX, $name) !== 1) {
            throw new LogicException(
                sprintf('AbstractDatatable::validateName(): "%s" is invalid Datatable Name. Name can only contain letters, numbers, underscore and dashes.', $name),
            );
        }
    }
}
