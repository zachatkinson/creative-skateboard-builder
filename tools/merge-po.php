<?php
/**
 * Git's merge driver for the translations' .po files (D-463), registered by `composer hooks`:
 *
 *     merge.po.driver = php tools/merge-po.php %O %A %B
 *
 * Two lanes that each add strings both change the .po's header dates and add entries beside one another, which git's
 * line merge calls conflicts. This merges by entry instead, an entry being its msgctxt and msgid:
 *
 * - the header is merged field by field against the base: a field only theirs changed takes theirs (a version the
 *   milestone branch moved), one only ours changed stays ours, and one both changed stays ours, the landing remaking
 *   the dates with `composer i18n:po` (D-3694);
 * - an entry only one side changed or added takes that side's;
 * - an entry one side removed and the other left as the base had it goes;
 * - an entry both sides changed differently stays ours, and the driver fails so a person looks.
 *
 * Ours keep their order, with their new entries after; `composer i18n:po` sorts the file at landing.
 *
 * Usage: php tools/merge-po.php <base> <ours> <theirs>. The result is written to <ours>.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- A git driver run by git, outside WordPress.

/**
 * A .po file's entries by key, in their order. The header is the entry whose msgid is empty, keyed ''.
 *
 * @param string $po The file.
 * @return array<string, string>
 */
function cbuild_merge_po_entries( string $po ): array {
	$entries = array();
	foreach ( preg_split( "/\n\s*\n/", trim( $po ) ) ?: array() as $block ) {
		$block = trim( $block );
		if ( '' === $block ) {
			continue;
		}
		$entries[ cbuild_po_key( $block ) ] = $block;
	}
	return $entries;
}

/**
 * An entry's key: its msgctxt and msgid, with each continued line joined, so a comment or a translation changing
 * leaves it the same entry. An obsolete entry's (`#~ msgid …`) is read the same way and marked `#~`, apart from the
 * live entry of the same msgid and from the header, which it was keyed with before (the 1.9.0 audit's ALL-H2-2,
 * D-2319): the header, Plural-Forms with it, and every obsolete entry but the last were lost in a merge.
 *
 * @param string $block The entry.
 */
function cbuild_po_key( string $block ): string {
	$key      = '';
	$field    = '';
	$obsolete = false;
	foreach ( explode( "\n", $block ) as $line ) {
		if ( str_starts_with( $line, '#~ ' ) ) {
			$obsolete = true;
			$line     = substr( $line, 3 );
		}
		if ( 1 === preg_match( '/^(msgctxt|msgid|msgid_plural|msgstr(?:\[\d+\])?)\s+(".*")$/', $line, $found ) ) {
			$field = $found[1];
			if ( 'msgctxt' === $field || 'msgid' === $field ) {
				$key .= $field . ':' . $found[2];
			}
		} elseif ( str_starts_with( $line, '"' ) && ( 'msgctxt' === $field || 'msgid' === $field ) ) {
			$key .= $line;
		}
	}
	if ( $obsolete ) {
		return '#~' . $key;
	}
	return 'msgid:""' === $key ? '' : $key;
}

/**
 * A header entry's lines: those before its first quoted line, and its quoted lines by field name (`Name: value\n`),
 * or by their own text where one has no name.
 *
 * @param string $block The header entry, or '' where the file has none.
 * @return array{0: list<string>, 1: array<string, string>}
 */
function cbuild_po_header_fields( string $block ): array {
	$head   = array();
	$fields = array();
	foreach ( '' === $block ? array() : explode( "\n", $block ) as $line ) {
		if ( array() === $fields && ! str_starts_with( $line, '"' ) ) {
			$head[] = $line;
			continue;
		}
		$name            = 1 === preg_match( '/^"([^:"\\\\]+):/', $line, $found ) ? $found[1] : $line;
		$fields[ $name ] = $line;
	}
	return array( $head, $fields );
}

/**
 * The header merged field by field against the base (D-3694): ours unless only theirs changed the field, a field
 * only theirs has added after the field before it there, and a field one side removed, the other having left it, gone.
 *
 * @param string $base   The base's header entry.
 * @param string $ours   Ours.
 * @param string $theirs Theirs.
 */
function cbuild_po_merge_header( string $base, string $ours, string $theirs ): string {
	[ , $was ]            = cbuild_po_header_fields( $base );
	[ $head, $mine ]      = cbuild_po_header_fields( $ours );
	[ , $other ]          = cbuild_po_header_fields( $theirs );
	$names                = array();
	foreach ( $mine as $name => $line ) {
		$before = $was[ $name ] ?? null;
		$after  = $other[ $name ] ?? null;
		if ( null === $after && $before === $line ) {
			continue;
		}
		$names[ $name ] = null !== $after && $line === $before ? $after : $line;
	}
	$previous = null;
	foreach ( $other as $name => $line ) {
		if ( ! isset( $mine[ $name ] ) && ! isset( $was[ $name ] ) ) {
			$at      = null === $previous || ! array_key_exists( $previous, $names ) ? 0 : array_search( $previous, array_keys( $names ), true ) + 1;
			$names   = array_slice( $names, 0, (int) $at, true ) + array( $name => $line ) + array_slice( $names, (int) $at, null, true );
		}
		$previous = $name;
	}
	return implode( "\n", array_merge( $head, array_values( $names ) ) );
}

/**
 * The three sides merged by entry.
 *
 * @param string $base   The base.
 * @param string $ours   Ours.
 * @param string $theirs Theirs.
 * @return array{0: string, 1: list<string>} The file, and the keys both sides changed differently.
 */
function cbuild_po_merge( string $base, string $ours, string $theirs ): array {
	$was     = cbuild_merge_po_entries( $base );
	$mine    = cbuild_merge_po_entries( $ours );
	$other   = cbuild_merge_po_entries( $theirs );
	$out     = array();
	$clashes = array();
	foreach ( $mine as $key => $block ) {
		if ( '' === $key ) {
			$out[ $key ] = cbuild_po_merge_header( $was[''] ?? '', $block, $other[''] ?? $block );
			continue;
		}
		$before = $was[ $key ] ?? null;
		$after  = $other[ $key ] ?? null;
		if ( null === $after ) {
			// Theirs removed it: it goes if ours left it as it was.
			if ( null !== $before && $before === $block ) {
				continue;
			}
			$out[ $key ] = $block;
		} elseif ( $after === $block || $after === $before ) {
			$out[ $key ] = $block;
		} elseif ( $block === $before ) {
			$out[ $key ] = $after;
		} else {
			$out[ $key ] = $block;
			$clashes[]   = $key;
		}
	}
	foreach ( $other as $key => $block ) {
		if ( isset( $mine[ $key ] ) ) {
			continue;
		}
		// Ours removed it: it goes if theirs left it as it was.
		if ( isset( $was[ $key ] ) && $was[ $key ] === $block ) {
			continue;
		}
		$out[ $key ] = $block;
	}
	return array( implode( "\n\n", $out ) . "\n", $clashes );
}

// Run only as git's driver, not when tests/Unit/Tools/MergeDriversTest.php includes the functions.
if ( 'merge-po.php' === basename( (string) ( $argv[0] ?? '' ) ) ) {
	if ( 4 !== $argc ) {
		fwrite( STDERR, "Usage: php tools/merge-po.php <base> <ours> <theirs>\n" );
		exit( 2 );
	}
	[ $cbuild_text, $cbuild_clashes ] = cbuild_po_merge(
		(string) file_get_contents( $argv[1] ),
		(string) file_get_contents( $argv[2] ),
		(string) file_get_contents( $argv[3] )
	);
	file_put_contents( $argv[2], $cbuild_text );
	foreach ( $cbuild_clashes as $cbuild_key ) {
		fwrite( STDERR, "Both sides changed the entry {$cbuild_key}; ours is kept.\n" );
	}
	exit( array() === $cbuild_clashes ? 0 : 1 );
}
