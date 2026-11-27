<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Callbacks;

/**
 * Class CallbacksTest
 *
 * @internal
 */
#[CoversClass(Callbacks::class)]
final class CallbacksTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function setterGetterProvider(): array
    {
        return [
            'created_row'         => ['setCreatedRow', 'getCreatedRow'],
            'draw_callback'       => ['setDrawCallback', 'getDrawCallback'],
            'footer_callback'     => ['setFooterCallback', 'getFooterCallback'],
            'format_number'       => ['setFormatNumber', 'getFormatNumber'],
            'header_callback'     => ['setHeaderCallback', 'getHeaderCallback'],
            'info_callback'       => ['setInfoCallback', 'getInfoCallback'],
            'init_complete'       => ['setInitComplete', 'getInitComplete'],
            'pre_draw_callback'   => ['setPreDrawCallback', 'getPreDrawCallback'],
            'row_callback'        => ['setRowCallback', 'getRowCallback'],
            'state_load_callback' => ['setStateLoadCallback', 'getStateLoadCallback'],
            'state_loaded'        => ['setStateLoaded', 'getStateLoaded'],
            'state_load_params'   => ['setStateLoadParams', 'getStateLoadParams'],
            'state_save_callback' => ['setStateSaveCallback', 'getStateSaveCallback'],
            'state_save_params'   => ['setStateSaveParams', 'getStateSaveParams'],
        ];
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaultsAreAllNull(): void
    {
        $callbacks = new Callbacks();
        $callbacks->set([]);

        foreach (self::setterGetterProvider() as [, $getter]) {
            self::assertNull($callbacks->{$getter}(), "$getter should default to null");
        }
    }

    /**
     * @param string $setter
     * @param string $getter
     *
     * @return void
     */
    #[DataProvider('setterGetterProvider')]
    public function testSetterAcceptsNull(string $setter, string $getter): void
    {
        $callbacks = new Callbacks();
        $callbacks->{$setter}(null);

        self::assertNull($callbacks->{$getter}());
    }

    /**
     * @param string $setter
     * @param string $getter
     *
     * @return void
     */
    #[DataProvider('setterGetterProvider')]
    public function testSetterAcceptsValidTemplateArray(string $setter, string $getter): void
    {
        $callbacks = new Callbacks();
        $value     = ['template' => 'my_template', 'vars' => ['foo' => 'bar']];
        $callbacks->{$setter}($value);

        self::assertSame($value, $callbacks->{$getter}());
    }

    /**
     * @param string $setter
     * @param string $getter
     *
     * @return void
     */
    #[DataProvider('setterGetterProvider')]
    public function testSetterRejectsArrayWithoutTemplate(string $setter, string $getter): void
    {
        $callbacks = new Callbacks();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('The "template" option is required.');
        $callbacks->{$setter}(['vars' => []]);
    }

    /**
     * @param string $setter
     * @param string $getter
     *
     * @return void
     */
    #[DataProvider('setterGetterProvider')]
    public function testSetterRejectsArrayWithUnknownKey(string $setter, string $getter): void
    {
        $callbacks = new Callbacks();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('is not an valid option.');
        $callbacks->{$setter}(['template' => 'x', 'unknown' => 'y']);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolverResolvesAllOptions(): void
    {
        $callbacks = new Callbacks();
        $callbacks->set([
                            'created_row'   => ['template' => 't1'],
                            'draw_callback' => ['template' => 't2'],
                        ]);

        self::assertSame(['template' => 't1'], $callbacks->getCreatedRow());
        self::assertSame(['template' => 't2'], $callbacks->getDrawCallback());
        self::assertNull($callbacks->getFooterCallback());
    }
}
