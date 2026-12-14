<?php
/**
 * The merge drivers' functions, included as the comment at each file's foot says (the 1.11.0 audit's ALL-I2-11,
 * D-3360). tools/landing-selftest.sh runs them whole, as git's drivers; these drive the functions themselves.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../tools/i18n-lib.php';
require_once __DIR__ . '/../../../tools/merge-po.php';
require_once __DIR__ . '/../../../tools/merge-decisions.php';

/**
 * ALL-I2-4 and ALL-I2-11 (D-3360): both drivers load beside i18n-lib.php, whose reader had merge-po.php's name, and
 * each function holds its rule.
 */
final class MergeDriversTest extends TestCase {

	public function test_the_po_driver_loads_beside_the_i18n_library(): void {
		self::assertTrue( function_exists( 'cbuild_merge_po_entries' ) );
		self::assertTrue( function_exists( 'cbuild_po_entries' ) );
	}

	public function test_a_po_entry_changed_on_one_side_takes_that_side_and_on_both_is_a_clash(): void {
		$base   = "msgid \"\"\nmsgstr \"\"\n\nmsgid \"A\"\nmsgstr \"a\"\n\nmsgid \"B\"\nmsgstr \"b\"\n";
		$ours   = str_replace( 'msgstr "a"', 'msgstr "à"', $base );
		$theirs = str_replace( 'msgstr "b"', 'msgstr "bé"', $base );
		[ $merged, $clashes ] = cbuild_po_merge( $base, $ours, $theirs );
		self::assertStringContainsString( 'msgstr "à"', $merged );
		self::assertStringContainsString( 'msgstr "bé"', $merged );
		self::assertSame( array(), $clashes );
		[ , $clashes ] = cbuild_po_merge( $base, $ours, str_replace( 'msgstr "a"', 'msgstr "ä"', $base ) );
		self::assertSame( array( 'msgid:"A"' ), $clashes );
	}

	public function test_an_obsolete_entry_is_kept_apart_from_the_live_one(): void {
		$entries = cbuild_merge_po_entries( "msgid \"A\"\nmsgstr \"a\"\n\n#~ msgid \"A\"\n#~ msgstr \"old\"\n" );
		self::assertSame( array( 'msgid:"A"', '#~msgid:"A"' ), array_keys( $entries ) );
	}

	public function test_two_entries_added_on_each_side_are_settled_in_number_order(): void {
		$settled = cbuild_decision_settle( "### D-12 · B\n\nb\n", '', "### D-11 · A\n\na\n" );
		self::assertSame( "### D-11 · A\n\na\n\n### D-12 · B\n\nb\n", $settled );
	}

	public function test_a_number_given_twice_is_left_with_its_reason(): void {
		$reasons = array();
		self::assertNull( cbuild_decision_settle( "### D-12 · B\n", '', "### D-12 · C\n", $reasons ) );
		self::assertSame( array( 'D-12 is two different entries, "### D-12 · B" and "### D-12 · C": a number is never given twice. Give the lane\'s the next number in its block.' ), $reasons );
	}

	public function test_a_number_twice_in_the_merged_text_but_not_in_the_base_is_named(): void {
		$base   = "### D-1 · A\n";
		$merged = "### D-1 · A\n### D-2 · B\n### D-2 · B\n";
		self::assertSame( array( 'D-2 is added on both sides, the same entries twice: keep one.' ), cbuild_decision_twice_in( $merged, $base ) );
		self::assertSame( array(), cbuild_decision_twice_in( $merged, $merged ) );
	}
}
