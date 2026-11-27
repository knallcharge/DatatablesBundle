<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Extension;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Extension\Button;
use Sg\DatatablesBundle\Datatable\Extension\Buttons;

/**
 * Class ButtonsTest
 *
 * @internal
 */
#[CoversClass(Buttons::class)]
final class ButtonsTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     * @throws JsonException
     */
    public function testDefaults(): void
    {
        $buttons = new Buttons();
        $buttons->set([]);

        self::assertNull($buttons->getShowButtons());
        self::assertNull($buttons->getCreateButtons());
    }

    /**
     * @throws JsonException
     * @throws TypesException
     */
    public function testGetShowButtonsReturnsJsonEncodedArray(): void
    {
        $buttons = new Buttons();
        $buttons->set(['show_buttons' => ['copy', 'csv']]);

        self::assertSame('["copy","csv"]', $buttons->getShowButtons());
    }

    /**
     * @throws TypesException
     */
    public function testSetCreateButtonsBuildsButtonInstances(): void
    {
        $buttons = new Buttons();
        $buttons->set(['create_buttons' => [['name' => 'copyButton']]]);

        $createButtons = $buttons->getCreateButtons();
        self::assertNotNull($createButtons);
        self::assertCount(1, $createButtons);
        self::assertInstanceOf(Button::class, $createButtons[0]);
        self::assertSame('copyButton', $createButtons[0]->getName());
    }

    /**
     * @throws TypesException
     */
    public function testSetCreateButtonsRejectsEmptyArray(): void
    {
        $buttons = new Buttons();

        $this->expectException(Exception::class);
        $buttons->setCreateButtons([]);
    }
}
