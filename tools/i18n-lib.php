<?php
/**
 * The functions the i18n check uses (tools/i18n-check.php), apart so the unit tests can load them without running
 * the check: reading a PO or POT file, and the punctuation spacing of the locales the plugin ships (Creative Search's D-158).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

/**
 * Entries of a PO or POT file, keyed by context and msgid.
 *
 * @param string $file The file.
 * @return array<string, array{id: string, plural: ?string, strs: array<int, string>, fuzzy: bool, refs: list<string>}>
 */
function cbuild_po_entries( string $file ): array {
	$lines   = file( $file, FILE_IGNORE_NEW_LINES );
	$entries = array();
	$entry   = null;
	$field   = null;
	$flush   = static function () use ( &$entry, &$entries ): void {
		if ( null !== $entry && '' !== $entry['id'] ) {
			$entries[ $entry['ctx'] . "\4" . $entry['id'] ] = $entry;
		}
		$entry = null;
	};
	$fresh   = static fn(): array => array(
		'ctx'    => '',
		'id'     => '',
		'plural' => null,
		'strs'   => array(),
		'fuzzy'  => false,
		'refs'   => array(),
	);
	foreach ( false === $lines ? array() : $lines as $line ) {
		if ( '' === trim( $line ) ) {
			$flush();
			$field = null;
			continue;
		}
		if ( str_starts_with( $line, '#,' ) ) {
			$entry          = $entry ?? $fresh();
			$entry['fuzzy'] = str_contains( $line, 'fuzzy' );
			continue;
		}
		if ( str_starts_with( $line, '#:' ) ) {
			$entry = $entry ?? $fresh();
			foreach ( preg_split( '/\s+/', trim( substr( $line, 2 ) ) ) ?: array() as $ref ) {
				$entry['refs'][] = (string) preg_replace( '/:\d+$/', '', $ref );
			}
			continue;
		}
		if ( str_starts_with( $line, '#' ) ) {
			continue;
		}
		if ( 1 === preg_match( '/^(msgctxt|msgid_plural|msgid|msgstr(?:\[(\d+)\])?) "(.*)"$/', $line, $m ) ) {
			$entry = $entry ?? $fresh();
			if ( 'msgctxt' === $m[1] && '' !== $entry['id'] ) {
				$flush();
				$entry = $fresh();
			}
			$field = 'msgstr' === substr( $m[1], 0, 6 ) ? 'str' . ( '' === $m[2] ? '0' : $m[2] ) : $m[1];
			cbuild_po_append( $entry, $field, stripcslashes( $m[3] ) );
			continue;
		}
		if ( null !== $entry && null !== $field && 1 === preg_match( '/^"(.*)"$/', $line, $m ) ) {
			cbuild_po_append( $entry, $field, stripcslashes( $m[1] ) );
		}
	}
	$flush();
	return $entries;
}

/**
 * Add text to one field of an entry.
 *
 * @param array<string, mixed> $entry The entry.
 * @param string               $field The field.
 * @param string               $text  The text.
 */
function cbuild_po_append( array &$entry, string $field, string $text ): void {
	if ( 'msgctxt' === $field ) {
		$entry['ctx'] .= $text;
	} elseif ( 'msgid' === $field ) {
		$entry['id'] .= $text;
	} elseif ( 'msgid_plural' === $field ) {
		$entry['plural'] = ( $entry['plural'] ?? '' ) . $text;
	} else {
		$n                   = (int) substr( $field, 3 );
		$entry['strs'][ $n ] = ( $entry['strs'][ $n ] ?? '' ) . $text;
	}
}

/**
 * The locale of a PO file: its `Language` header, else the end of its file name (`creative-skateboard-builder-fr_CA.po`).
 *
 * @param string $file The file.
 */
function cbuild_po_locale( string $file ): string {
	$text = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a build tool reading a local file.
	if ( 1 === preg_match( '/^"Language: ([A-Za-z_]+)\\\\n"$/m', $text, $m ) ) {
		return $m[1];
	}
	return 1 === preg_match( '/-([a-z]{2}(?:_[A-Z]{2})?)\\.po$/', $file, $m ) ? $m[1] : '';
}

/**
 * The punctuation spacing a translated string gets wrong in its locale, each as a sentence.
 *
 * Canadian French, as the plugin's French strings write it: a no-break space (U+00A0) before a colon, a question
 * mark and a semicolon, and inside guillemets, so none of them starts or ends a line on its own (D-1203); and the
 * curly apostrophe (U+2019), never the straight one. An exclamation mark is the copy gate's to refuse. And D-233's
 * glossary, where a word has a rival: « boutique », never « magasin » (D-1790); « planchodrome », never
 * « skatepark »; « planche complète », never « skate complet »; « Faites glisser », never « Glissez » (D-2025).
 * Other locales: none checked.
 *
 * @param string $locale The locale (`fr_CA`).
 * @param string $text   A translated string.
 * @return string[]
 */
function cbuild_typography( string $locale, string $text ): array {
	if ( 'fr_CA' !== $locale ) {
		return array();
	}
	$problems = array();
	if ( 1 === preg_match( '/[ \\x{202F}]:/u', $text ) ) {
		$problems[] = 'has a plain or narrow space before a colon (fr_CA wants a no-break space, U+00A0)';
	}
	// A colon straight after a word, a placeholder or a guillemet; not in an address (https://) or a time (10:30).
	if ( 1 === preg_match( '/(?<=[\\p{L}\\p{N}»)$])(?<!\\d(?=:\\d)):(?!\\/\\/)/u', $text ) ) {
		$problems[] = 'has no space before a colon (fr_CA wants a no-break space, U+00A0)';
	}
	if ( 1 === preg_match( '/«(?!\\x{00A0})|(?<!\\x{00A0})»/u', $text ) ) {
		$problems[] = 'has « » without a no-break space inside (fr_CA wants U+00A0 after « and before »)';
	}
	// A question mark, a semicolon or an exclamation mark with no space or a plain one before it; not in an address
	// (?a=1;b=2).
	if ( 1 === preg_match( '/(?<!\\x{00A0})[?;!](?=\\s|$)/u', $text ) ) {
		$problems[] = 'has no no-break space before ?, ; or ! (fr_CA wants U+00A0)';
	}
	// A number or a placeholder, a plain space and a unit: a line can break between them (the 1.12.0 audit's UX-5,
	// D-3752). Not a placeholder after it (%1$s %2$s) nor a word that starts with a unit's letters (2 pour).
	if ( 1 === preg_match( '/(?:%(?:\\d+\\$)?[sd]|\\d) (?:Mo|Ko|Go|PPP|px|mm|cm|po|%)(?![\\p{L}\\p{N}$])/u', $text ) ) {
		$problems[] = 'has a plain space between a number and its unit (fr_CA wants a no-break space, U+00A0)';
	}
	if ( str_contains( $text, "'" ) ) {
		$problems[] = 'has a straight apostrophe (fr_CA wants ’, U+2019)';
	}
	$glossary = array(
		'/\\bmagasins?\\b/iu'         => 'says « magasin » (the glossary says « boutique », D-1790)',
		'/\\bskateparks?\\b/iu'       => 'says « skatepark » (the glossary says « planchodrome », D-2025)',
		'/\\bskates? complets?\\b/iu' => 'says « skate complet » (the glossary says « planche complète », D-2025)',
		'/\\bGlissez\\b/u'            => 'says « Glissez » (the glossary says « Faites glisser », D-2025)',
		// The shopper's own graphic is « image » throughout; a deck's printed design stays « graphisme » (D-2263).
		'/\\bgraphiques?\\b/iu'      => 'says « graphique » for the shopper\'s graphic (the glossary says « image », D-2263)',
		// The shoppers are « les clients » throughout, as 108 strings say them (the 1.12.0 audit's UX-4, D-3752).
		'/\\bclientèle\\b/iu'        => 'says « clientèle » (the glossary says « clients », D-3752)',
	);
	foreach ( $glossary as $refused => $problem ) {
		if ( 1 === preg_match( $refused, $text ) ) {
			$problems[] = $problem;
		}
	}
	return $problems;
}

/**
 * The copy rules an English source string breaks, each as a sentence (D-1791): the straight apostrophe, as every
 * other English string writes it, never the curly one; and WordPress's screen named as WordPress names it, "Media
 * Library", never "media library"; and no "please" (D-1795), which the plugin's copy never says.
 *
 * @param string $text An English msgid or msgid_plural.
 * @return string[]
 */
function cbuild_english_copy( string $text ): array {
	$problems = array();
	if ( str_contains( $text, '’' ) ) {
		$problems[] = 'has a curly apostrophe (English strings use the straight one, D-1791)';
	}
	if ( 1 === preg_match( '/media library/i', str_replace( 'Media Library', '', $text ) ) ) {
		$problems[] = 'writes "media library" (WordPress names the screen "Media Library", D-1791)';
	}
	if ( 1 === preg_match( '/\\bplease\\b/i', $text ) ) {
		$problems[] = 'says "please" (a message says what happened and what to do, D-1795)';
	}
	return $problems;
}

/**
 * Whether only the scripts use an entry: every reference is a .js file. WP-CLI 3's `wp i18n make-php` leaves such a
 * string out of the .l10n.php, as WordPress gives scripts their words from the JSON alone (D-1096). An entry with no
 * reference is not script-only.
 *
 * @param array{refs: list<string>} $entry The entry, from cbuild_po_entries().
 */
function cbuild_po_script_only( array $entry ): bool {
	if ( array() === $entry['refs'] ) {
		return false;
	}
	foreach ( $entry['refs'] as $ref ) {
		if ( ! str_ends_with( $ref, '.js' ) ) {
			return false;
		}
	}
	return true;
}

/**
 * The placeholders of a string, as a sorted list (`%s`, `%1$s`, `%d`, `%.1f`, `%05d`; `%%` is not one). Each printf
 * conversion is read with its argument number, flags, padding, width and precision, so a translation that drops a
 * precision or changes a conversion is caught (the 1.11.0 audit's ALL-I2-8, D-3362). A space is not read as a flag:
 * a translation's "10 % sur" would otherwise read as a placeholder.
 *
 * @param string $text The text.
 * @return string[]
 */
function cbuild_placeholders( string $text ): array {
	preg_match_all( '/%(?:\d+\$)?[-+0#]*(?:\'.)?\d*(?:\.\d+)?[bcdeEfFgGosuxX]/', str_replace( '%%', '', $text ), $m );
	$found = $m[0];
	sort( $found );
	return $found;
}

/**
 * The whole-number conversions in a string of the plugin's own words (the 1.12.0 release audit's I18N-9, D-3742): `%d`,
 * `%1$d`, `%u` and the other integer forms. A number in a sentence is `%s` with `number_format_i18n()`, so the language's
 * digits and separators are its own; a translator cannot give a `%d` those.
 *
 * @param string $text The text.
 * @return string[]
 */
function cbuild_integer_placeholders( string $text ): array {
	return array_values( array_filter( cbuild_placeholders( $text ), static fn( string $found ): bool => 1 === preg_match( '/[bdouxX]$/', $found ) ) );
}
