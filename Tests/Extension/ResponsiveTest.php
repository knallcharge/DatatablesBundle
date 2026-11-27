<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests\Extension;

use Doctrine\DBAL\Types\Exception\TypesException;
use Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Extension\Responsive;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

/**
 * Class ResponsiveTest
 *
 * @internal
 */
#[CoversClass(Responsive::class)]
final class ResponsiveTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDetailsIsRequired(): void
    {
        $responsive = new Responsive();

        $this->expectException(MissingOptionsException::class);
        $responsive->set([]);
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDetailsAcceptsBool(): void
    {
        $responsive = new Responsive();
        $responsive->set(['details' => false]);

        self::assertFalse($responsive->getDetails());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testDetailsAcceptsValidArrayKeys(): void
    {
        $responsive = new Responsive();
        $details    = ['type' => 'column', 'target' => 0, 'renderer' => null, 'display' => null];
        $responsive->set(['details' => $details]);

        self::assertSame($details, $responsive->getDetails());
    }

    /**
     * @throws Exception
     */
    public function testDetailsRejectsUnknownArrayKey(): void
    {
        $responsive = new Responsive();

        $this->expectException(Exception::class);
        $responsive->setDetails(['not_a_valid_key' => true]);
    }
}
