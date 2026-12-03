<?php
/**
 * The compare's own rules.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * My builds' compare's CSS, beside the compare and not in the account's hooks, which print it on My builds alone with
 * the list's rules (C-87, D-1353).
 *
 * @since 1.7.0
 */
final class CompareStyles {

	/**
	 * The rules.
	 *
	 * The compare (#136, D-411): a column a build at least 14rem wide, so a phone shows about one build at a time and
	 * the region scrolls sideways, its focus ring drawn as the theme's text. A row that differs is tinted, and the
	 * lowest total, beside the words that say each; the tint is mixed with transparency, so the theme's text keeps its
	 * contrast on a light or a dark page. Under forced colours the tint is gone and the words and the mark's border stay.
	 * Each row's header stays at the region's start as it scrolls, on the page's ground, so a row that differs is told
	 * by its words at every build, not by its tint alone (F37, D-515). In a region under 30rem the header's inline padding is
	 * halved, so beside a build's 14rem it covers no more than the column's own padding, in French too.
	 *
	 * @since 1.7.0 From 1.3.0, in `SavedBuildHooks`.
	 */
	public const string RULES = '.cbuild-compare{overflow-x:auto;margin-block:1em;container-type:inline-size}'
		. '.cbuild-compare:focus-visible{outline:2px solid currentColor;outline-offset:2px}'
		. '.cbuild-compare__table{inline-size:auto;min-inline-size:100%;margin:0}'
		. '.cbuild-compare__table caption{text-align:start;font-weight:600;padding-block:.5em}'
		. '.cbuild-compare__table th,.cbuild-compare__table td{vertical-align:top;text-align:start}'
		. '.cbuild-compare__build{min-width:14rem}'
		. '.cbuild-compare__table tbody th[scope=row]{position:sticky;inset-inline-start:0;z-index:1;background-color:var(--wp--preset--color--base,Canvas)}'
		. '@container (max-width:30rem){.cbuild-compare__table tbody th[scope=row]{padding-inline:.5em}}'
		. '.cbuild-compare__part,.cbuild-compare__price,.cbuild-compare__note,.cbuild-compare__open,.cbuild-compare__name{display:block}'
		. '.cbuild-compare__note{font-size:.875em;margin-block-start:.25em}'
		. '.cbuild-compare__open{font-weight:400}'
		. '.cbuild-compare__mark{display:inline-block;margin-inline-start:.5em;padding:0 .375em;border:1px solid currentColor;border-radius:.25em;font-size:.875em;font-weight:600}'
		. '.cbuild-compare__differs{background:color-mix(in srgb,#e0a800 20%,transparent)}'
		. '.cbuild-compare__lowest{background:color-mix(in srgb,#2e8540 20%,transparent);font-weight:600}';
}
