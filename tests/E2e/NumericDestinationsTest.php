<?php

declare(strict_types=1);

namespace Grav\Plugin\Pdf\Tests\E2e;

use Grav\Plugin\Pdf\Tests\GravTestCase;

/**
 * A heading whose text is only a number.
 *
 * The page-toc plugin slugs "1." to `id="1"`, and php-pdf registers a
 * heading's id as a named destination. It keys destinations in a PHP array,
 * where the string "1" becomes int 1, and its writer rejects the int — the
 * document was never written and the request ended in a 500. The markup is a
 * fixture page rather than something a test appends, because Grav caches the
 * page scan by second-granularity mtime: an edit made in the same second as
 * the warm-up render can be missed.
 */
final class NumericDestinationsTest extends GravTestCase
{
    public function testAPageWithANumericHeadingStillBuildsItsPdf(): void
    {
        $site = self::createSite();

        try {
            $response = $site->get('/de/numeric.pdf');

            self::assertSame(200, $response['status'], $site->serverLog() . "\n" . $site->gravLog());
            self::assertStringStartsWith('%PDF', $response['body']);
            self::assertSame('php-pdf', $response['headers']['x-pdf-engine'] ?? null);
            self::assertStringContainsString(
                '(pdf:1)',
                $response['body'],
                'The numeric destination should carry a string name in the written PDF.'
            );
        } finally {
            $site->stop();
        }
    }
}
