<?php

declare(strict_types=1);

namespace Grav\Plugin\Pdf\Tests\E2e;

use Grav\Plugin\Pdf\Tests\GravSite;
use Grav\Plugin\Pdf\Tests\GravTestCase;

/**
 * A heading whose text is only a number.
 *
 * The page-toc plugin slugs "1." to `id="1"`, and php-pdf registers a
 * heading's id as a named destination. It keys destinations in a PHP array,
 * where the string "1" becomes int 1, and its writer rejects the int — the
 * document was never written and the request ended in a 500. The markup is
 * put into the fixture directly, because page-toc is not installed there.
 */
final class NumericDestinationsTest extends GravTestCase
{
    private static ?GravSite $site = null;
    private static string $article = '';
    private static string $original = '';

    public static function setUpBeforeClass(): void
    {
        self::$site = self::createSite();
        self::$article = self::$site->rootDir() . '/user/pages/02.article/article.de.md';
        self::$original = (string) file_get_contents(self::$article);
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$article !== '' && self::$original !== '') {
            file_put_contents(self::$article, self::$original);
            self::$site?->clearPageCache();
        }

        self::$site?->stop();
        self::$site = null;
    }

    public function testAPageWithANumericHeadingStillBuildsItsPdf(): void
    {
        $site = self::$site;

        // The heading and the link a page-toc anchor would produce. The PDF
        // plugin adds the `<a name="1">` target itself, as it does for any id.
        file_put_contents(
            self::$article,
            self::$original
            . "\n\n<h2 id=\"1\">1. Abschnitt</h2>\n\n"
            . "<p><a href=\"#1\">Zum ersten Abschnitt</a></p>\n"
        );
        $site->clearPageCache();
        $site->clearPdfCache();

        $response = $site->get('/de/article.pdf');

        self::assertSame(200, $response['status'], $site->serverLog() . "\n" . $site->gravLog());
        self::assertStringStartsWith('%PDF', $response['body']);
        self::assertSame('php-pdf', $response['headers']['x-pdf-engine'] ?? null);
        self::assertStringContainsString(
            '(pdf:1)',
            $response['body'],
            'The numeric destination should carry a string name in the written PDF.'
        );
    }
}
