<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Events;

/**
 * Class EventsTest
 *
 * @internal
 */
#[CoversClass(Events::class)]
final class EventsTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function setterGetterProvider(): array
    {
        return [
            'column_sizing'     => ['setColumnSizing', 'getColumnSizing'],
            'column_visibility' => ['setColumnVisibility', 'getColumnVisibility'],
            'destroy'           => ['setDestroy', 'getDestroy'],
            'error'             => ['setError', 'getError'],
            'length'            => ['setLength', 'getLength'],
            'order'             => ['setOrder', 'getOrder'],
            'page'              => ['setPage', 'getPage'],
            'pre_init'          => ['setPreInit', 'getPreInit'],
            'pre_xhr'           => ['setPreXhr', 'getPreXhr'],
            'processing'        => ['setProcessing', 'getProcessing'],
            'search'            => ['setSearch', 'getSearch'],
            'state_loaded'      => ['setStateLoaded', 'getStateLoaded'],
            'state_load_params' => ['setStateLoadParams', 'getStateLoadParams'],
            'state_save_params' => ['setStateSaveParams', 'getStateSaveParams'],
            'xhr'               => ['setXhr', 'getXhr'],
        ];
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaultsAreAllNull(): void
    {
        $events = new Events();
        $events->set([]);

        foreach (self::setterGetterProvider() as [, $getter]) {
            self::assertNull($events->{$getter}(), "$getter should default to null");
        }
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
        $events = new Events();
        $value  = ['template' => 'my_template'];
        $events->{$setter}($value);

        self::assertSame($value, $events->{$getter}());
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
        $events = new Events();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('The "template" option is required.');
        $events->{$setter}(['vars' => []]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolverResolvesAllOptions(): void
    {
        $events = new Events();
        $events->set([
                         'order' => ['template' => 'on_order'],
                         'xhr'   => ['template' => 'on_xhr'],
                     ]);

        self::assertSame(['template' => 'on_order'], $events->getOrder());
        self::assertSame(['template' => 'on_xhr'], $events->getXhr());
        self::assertNull($events->getError());
    }
}
