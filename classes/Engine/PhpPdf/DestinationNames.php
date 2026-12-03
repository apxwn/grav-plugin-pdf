<?php

declare(strict_types=1);

namespace Grav\Plugin\Pdf\Engine\PhpPdf;

/**
 * Gives integer-like fragment identifiers a name php-pdf can carry.
 *
 * php-pdf registers a named destination in a PHP array — `$namedDestinations[$name]`
 * — so a name that is a canonical integer string, such as the heading id `1`,
 * silently becomes the array key `int(1)`. When the document is written, the
 * keys are passed to `pdfString(string $s)` and the request dies with a
 * `TypeError` before a single page is produced. The renderer offers no guard;
 * this class keeps the built-in engine working until it does.
 *
 * Content reaches this state without doing anything unusual: the page-toc
 * plugin slugs a heading that is only a number (`## 1.`) to `id="1"`, and
 * php-pdf uses a heading's id as a destination name. A hand-written
 * `<a name="2">` does the same.
 *
 * A name is rewritten only when PHP would coerce it, which is narrower than
 * "looks numeric": `01`, `1.0`, `+1` and values beyond the integer range are
 * already strings to PHP and are left alone. The replacement carries a colon,
 * which a page-toc slug (letters, digits and hyphens) never contains and which
 * sets it apart from the plugin's `pdfN:` book namespace. Ids, names and the
 * fragment links pointing at them are rewritten together, so a heading keeps
 * its target and the table of contents keeps its link. An identifier that is
 * already `pdf:1` is not overwritten: the next free suffix is used instead.
 *
 * This is a php-pdf compatibility shim, not a document setting. The external
 * Chromium engine handles numeric ids natively and never sees these names.
 */
final class DestinationNames
{
    /** Colon-prefixed, so a page-toc slug never produces it. */
    private const PREFIX = 'pdf:';

    /**
     * Rename every integer-like `id` or `name`, and the `#fragment` links to it.
     */
    public static function normalise(string $html): string
    {
        // The attribute name must be preceded by whitespace, so `data-name`
        // and `data-id` keep their values.
        if (!preg_match_all(
            '/(?<=\s)(?:id|name)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i',
            $html,
            $matches,
            PREG_SET_ORDER
        )) {
            return $html;
        }

        $taken = [];
        $numeric = [];

        foreach ($matches as $match) {
            $value = ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '');
            $taken[$value] = true;

            if (self::isIntegerString($value)) {
                $numeric[] = $value;
            }
        }

        $renames = [];

        foreach (array_unique($numeric) as $value) {
            $name = self::PREFIX . $value;
            $suffix = 2;

            while (isset($taken[$name])) {
                $name = self::PREFIX . $value . ':' . $suffix++;
            }

            $renames[] = [$value, $name];
            $taken[$name] = true;
        }

        foreach ($renames as [$value, $name]) {
            $quoted = preg_quote($value, '/');

            $html = (string) preg_replace_callback(
                '/(?<=\s)(id|name)(\s*=\s*)(["\'])' . $quoted . '\3/i',
                static fn (array $match): string => $match[1] . $match[2] . $match[3] . $name . $match[3],
                $html
            );

            $html = (string) preg_replace_callback(
                '/(?<=\s)href(\s*=\s*)(["\'])#' . $quoted . '\2/i',
                static fn (array $match): string => 'href' . $match[1] . $match[2] . '#' . $name . $match[2],
                $html
            );
        }

        return $html;
    }

    /**
     * Would PHP turn this string into an integer array key?
     *
     * The round trip is the test PHP itself applies: `"1"` and `"-1"` do,
     * `"01"`, `"+1"`, `"1.0"` and integers outside the native range do not.
     */
    private static function isIntegerString(string $value): bool
    {
        return $value !== '' && (string) (int) $value === $value;
    }
}
