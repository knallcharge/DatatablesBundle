<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Extension\Buttons;
use Sg\DatatablesBundle\Datatable\Extensions;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class ExtensionsTest
 *
 * Extensions.php wires each extension's bool|array|null option to either a
 * plain bool/null passthrough or a delegated sub-object (Buttons, Responsive,
 * Select, RowGroup). This covers the delegation mechanism via Buttons (the
 * one sub-extension with no required options, so an empty array resolves
 * cleanly); the others are covered directly in their own Extension/ test
 * files.
 *
 * @internal
 */
#[CoversClass(Extensions::class)]
final class ExtensionsTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaultsAreAllNull(): void
    {
        $extensions = new Extensions();
        $extensions->set([]);

        self::assertNull($extensions->getButtons());
        self::assertNull($extensions->getResponsive());
        self::assertNull($extensions->getSelect());
        self::assertNull($extensions->getRowGroup());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testBooleanPassthrough(): void
    {
        $extensions = new Extensions();
        $extensions->set([
                             'buttons'    => true,
                             'responsive' => false,
                             'select'     => true,
                             'row_group'  => false,
                         ]);

        self::assertTrue($extensions->getButtons());
        self::assertFalse($extensions->getResponsive());
        self::assertTrue($extensions->getSelect());
        self::assertFalse($extensions->getRowGroup());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testArrayDelegatesToButtonsInstance(): void
    {
        $extensions = new Extensions();
        $extensions->setButtons([]);

        self::assertInstanceOf(Buttons::class, $extensions->getButtons());
    }

    // Note: a delegation test for 'select' (array -> Select instance) was
    // deliberately skipped - Select.php's 'items'/'style' options default to
    // null while their own setAllowedValues() rejects null, so Select can't
    // be constructed via any array short of fully specifying every such
    // option. That's a pre-existing quirk of Select.php itself (covered,
    // if at all, by its own dedicated Extension/ test), not of Extensions.

    /**
     * @return void
     * @throws TypesException
     */
    public function testInvalidOptionTypeThrows(): void
    {
        $extensions = new Extensions();

        $this->expectException(InvalidOptionsException::class);
        $extensions->set(['buttons' => 'yes']);
    }
}
