<?php
declare(strict_types=1);

namespace Sg\DatatablesBundle\Tests;

use Doctrine\DBAL\Types\Exception\TypesException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sg\DatatablesBundle\Datatable\Language;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * Class LanguageTest
 *
 * @internal
 */
#[CoversClass(Language::class)]
final class LanguageTest extends TestCase
{
    /**
     * @return void
     * @throws TypesException
     */
    public function testDefaults(): void
    {
        $language = new Language();
        $language->set([]);

        self::assertFalse($language->isCdnLanguageByLocale());
        self::assertFalse($language->isLanguageByLocale());
        self::assertNull($language->getLanguage());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testSetViaOptionsResolver(): void
    {
        $language = new Language();
        $language->set([
                           'cdn_language_by_locale' => true,
                           'language_by_locale'     => true,
                           'language'               => '//cdn.datatables.net/plug-ins/German.json',
                       ]);

        self::assertTrue($language->isCdnLanguageByLocale());
        self::assertTrue($language->isLanguageByLocale());
        self::assertSame('//cdn.datatables.net/plug-ins/German.json', $language->getLanguage());
    }

    /**
     * @return void
     * @throws TypesException
     */
    public function testLanguageRejectsNonStringType(): void
    {
        $language = new Language();

        $this->expectException(InvalidOptionsException::class);
        $language->set(['language' => 123]);
    }

    /**
     * @return void
     */
    public function testLanguageCDNFileCatalogIsNonEmptyAndKeyedByLocale(): void
    {
        $language = new Language();
        $catalog  = $language->getLanguageCDNFile();

        self::assertNotEmpty($catalog);
        self::assertArrayHasKey('en', $catalog);
        self::assertSame('English.json', $catalog['en']);
        self::assertArrayHasKey('de', $catalog);

        foreach ($catalog as $locale => $file) {
            self::assertIsString($locale);
            self::assertStringEndsWith('.json', $file);
        }
    }
}
