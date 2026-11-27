<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Filter;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Filter\Select2Filter;
use TypeError;

/**
 * @internal
 */
#[CoversClass(Select2Filter::class)]
final class Select2FilterTest extends TestCase
{
    /**
     * @return void
     */
    public function testGetTemplate(): void
    {
        self::assertSame('@SgDatatables/filter/select2.html.twig', new Select2Filter()->getTemplate());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $filter = new Select2Filter();
        $filter->set([]);

        self::assertNull($filter->getPlaceholder());
        self::assertNull($filter->getAllowClear());
        self::assertNull($filter->getTags());
        self::assertNull($filter->getLanguage());
        self::assertNull($filter->getUrl());
        self::assertSame(250, $filter->getDelay());
        self::assertTrue($filter->isCache());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testOverridingDefaults(): void
    {
        $filter = new Select2Filter();
        $filter->set([
                         'placeholder' => 'Choose...',
                         'tags'        => true,
                         'language'    => 'de',
                         'url'         => '/search',
                         'delay'       => 500,
                         'cache'       => false,
                     ]);

        self::assertSame('Choose...', $filter->getPlaceholder());
        self::assertTrue($filter->getTags());
        self::assertSame('de', $filter->getLanguage());
        self::assertSame('/search', $filter->getUrl());
        self::assertSame(500, $filter->getDelay());
        self::assertFalse($filter->isCache());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAllowClearRequiresAPlaceholder(): void
    {
        $filter = new Select2Filter();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Select2Filter::configureOptions(): The allow_clear option will only work if a placeholder is set.');
        $filter->set(['allow_clear' => true]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testAllowClearIsAcceptedWhenAPlaceholderIsSet(): void
    {
        $filter = new Select2Filter();
        $filter->set([
                         'placeholder' => 'Choose...',
                         'allow_clear' => true,
                     ]);

        self::assertTrue($filter->getAllowClear());
    }

    /**
     * Documents a real, still-open latent bug (not fixed here, by design —
     * this test pins down the existing broken behavior rather than papering
     * over it): Select2Filter redeclares the inherited `$placeholder`
     * property with an incompatible type (AbstractFilter's is `bool`,
     * Select2Filter's is `string|null`), but never overrides the inherited
     * `isPlaceholder(): bool`, which does `return $this->placeholder;`.
     * AbstractFilter.php has `declare(strict_types=1)`, so once a Select2Filter
     * is configured with a placeholder *string*, calling the inherited
     * `isPlaceholder()` throws a TypeError (string returned from a `: bool`
     * method) instead of ever reaching the "is a placeholder configured"
     * question it was meant to answer.
     *
     * @throws TypesException
     */
    public function testIsPlaceholderThrowsOnceAStringPlaceholderIsConfigured(): void
    {
        $filter = new Select2Filter();
        $filter->set(['placeholder' => 'Choose...']);

        $this->expectException(TypeError::class);
        $filter->isPlaceholder();
    }

    /**
     * Without a placeholder configured, `$this->placeholder` is still `null`
     * (the Select2Filter-level default), so the same inherited `isPlaceholder()`
     * fatals identically even in the "nothing configured" baseline case.
     *
     * @throws TypesException
     */
    public function testIsPlaceholderAlsoThrowsWithNoPlaceholderConfiguredAtAll(): void
    {
        $filter = new Select2Filter();
        $filter->set([]);

        $this->expectException(TypeError::class);
        $filter->isPlaceholder();
    }
}
