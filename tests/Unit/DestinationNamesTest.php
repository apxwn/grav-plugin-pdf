<?php

declare(strict_types=1);

namespace Grav\Plugin\Pdf\Tests\Unit;

use Grav\Plugin\Pdf\Engine\PhpPdf\DestinationNames;
use PHPUnit\Framework\TestCase;

final class DestinationNamesTest extends TestCase
{
    public function testRenameANumericHeadingAndEveryLinkToIt(): void
    {
        $html = '<h2 id="1"><a name="1"></a>1.<a class="toc-anchor after" href="#1"></a></h2>'
            . '<ul class="pdf-toc-list"><li><a href="#1">1.</a></li></ul>';

        self::assertSame(
            '<h2 id="pdf:1"><a name="pdf:1"></a>1.<a class="toc-anchor after" href="#pdf:1"></a></h2>'
            . '<ul class="pdf-toc-list"><li><a href="#pdf:1">1.</a></li></ul>',
            DestinationNames::normalise($html)
        );
    }

    public function testRenameANegativeIntegerAndAHandWrittenAnchor(): void
    {
        $html = '<p><a name="-3"></a>see <a href="#-3">below</a></p>';

        self::assertSame(
            '<p><a name="pdf:-3"></a>see <a href="#pdf:-3">below</a></p>',
            DestinationNames::normalise($html)
        );
    }

    public function testLeaveStringsPhpKeepsAsStringsAlone(): void
    {
        foreach (['01', '1.0', '+1', ' 1', '1 ', '-0', '9999999999999999999999'] as $value) {
            $html = '<h2 id="' . $value . '">Heading</h2><a href="#' . $value . '">jump</a>';

            self::assertSame($html, DestinationNames::normalise($html), $value . ' is a string key in PHP.');
            self::assertStringNotContainsString('pdf:', DestinationNames::normalise($html));
        }
    }

    public function testLeaveOrdinaryIdentifiersUntouched(): void
    {
        $html = '<h2 id="notes">Notes</h2><a name="fn:1"></a>'
            . '<p><a href="#notes">notes</a> <a href="#fn:1">1</a></p>';

        self::assertSame($html, DestinationNames::normalise($html));
    }

    public function testAvoidAnExistingReplacementName(): void
    {
        $html = '<h2 id="pdf:1">already safe</h2><h2 id="1">numbered</h2><a href="#1">jump</a>';

        self::assertSame(
            '<h2 id="pdf:1">already safe</h2><h2 id="pdf:1:2">numbered</h2><a href="#pdf:1:2">jump</a>',
            DestinationNames::normalise($html)
        );
    }

    public function testPreserveQuotingAndSpacingAroundTheAttribute(): void
    {
        $html = "<h2 id='2' class='numbered'>Two</h2><a href = '#2'>jump</a>";

        self::assertSame(
            "<h2 id='pdf:2' class='numbered'>Two</h2><a href = '#pdf:2'>jump</a>",
            DestinationNames::normalise($html)
        );
    }

    public function testDoNotTouchAttributesThatMerelyEndInIdOrName(): void
    {
        $html = '<h2 id="1" data-id="1" data-name="1" aria-label="1">1.</h2><a href="#1">jump</a>'
            . '<span data-id="1">text</span>';

        self::assertSame(
            '<h2 id="pdf:1" data-id="1" data-name="1" aria-label="1">1.</h2><a href="#pdf:1">jump</a>'
            . '<span data-id="1">text</span>',
            DestinationNames::normalise($html)
        );
    }

    public function testNormalisingTwiceChangesNothing(): void
    {
        $once = DestinationNames::normalise('<h2 id="1"><a name="1"></a>1.</h2><a href="#1">jump</a>');

        self::assertSame($once, DestinationNames::normalise($once));
    }

    public function testLeaveHtmlWithoutAttributesAlone(): void
    {
        $html = '<p>Ein Absatz mit <strong>Text</strong> und einem <a href="https://example.test/">Link</a>.</p>';

        self::assertSame($html, DestinationNames::normalise($html));
    }
}
