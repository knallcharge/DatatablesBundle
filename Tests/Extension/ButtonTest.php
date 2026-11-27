<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Extension;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Extension\Button;

/**
 * Class ButtonTest
 *
 * @internal
 */
#[CoversClass(Button::class)]
final class ButtonTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $button = new Button();
        $button->set([]);

        self::assertNull($button->getAction());
        self::assertNull($button->getAvailable());
        self::assertNull($button->getClassName());
        self::assertNull($button->getDestroy());
        self::assertNull($button->getEnabled());
        self::assertNull($button->getExtend());
        self::assertNull($button->getInit());
        self::assertNull($button->getKey());
        self::assertNull($button->getName());
        self::assertNull($button->getNamespace());
        self::assertNull($button->getText());
        self::assertNull($button->getTitleAttr());
        self::assertNull($button->getButtonOptions());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSettersPopulateGetters(): void
    {
        $button = new Button();
        $button->set([
                         'class_name' => 'btn-primary',
                         'enabled'    => true,
                         'extend'     => 'copy',
                         'key'        => 'ctrl+c',
                         'name'       => 'copyButton',
                         'namespace'  => 'ns1',
                         'text'       => 'Copy',
                         'title_attr' => 'Copy to clipboard',
                     ]);

        self::assertSame('btn-primary', $button->getClassName());
        self::assertTrue($button->getEnabled());
        self::assertSame('copy', $button->getExtend());
        self::assertSame('ctrl+c', $button->getKey());
        self::assertSame('copyButton', $button->getName());
        self::assertSame('ns1', $button->getNamespace());
        self::assertSame('Copy', $button->getText());
        self::assertSame('Copy to clipboard', $button->getTitleAttr());
    }

    /**
     * @throws Exception
     */
    public function testActionRequiresTemplateOption(): void
    {
        $button = new Button();

        $this->expectException(Exception::class);
        $button->setAction(['vars' => []]);
    }

    /**
     * @return void
     * @throws Exception
     */
    public function testActionAcceptsTemplateAndVars(): void
    {
        $button = new Button();
        $button->setAction(['template' => '@App/button.html.twig', 'vars' => ['foo' => 'bar']]);

        self::assertSame(['template' => '@App/button.html.twig', 'vars' => ['foo' => 'bar']], $button->getAction());
    }
}
