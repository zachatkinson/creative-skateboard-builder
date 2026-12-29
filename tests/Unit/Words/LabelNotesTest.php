<?php
/**
 * A label named inside a sentence carries a translators note naming it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-80 and the rotation read's ROT-S-16: a sentence that tells staff or a shopper to press a
 * button, tick a box or change a setting named it inside its msgid with no note, so a translator meeting the two apart
 * could word the label twice, differently (the W5-15 pattern, D-3914). Each such msgid's translators note names the
 * label, so the translator words it as its own string.
 */
final class LabelNotesTest extends TestCase {

	/**
	 * Labels that have a string of their own, which sentences name.
	 */
	private const LABELS = array(
		'Your own graphic box',
		'Mark as paid back',
		'Edit build',
		'Takes your own graphic',
		'Graphics the site keeps',
		'Days a graphic is kept',
		'Free space to keep',
	);

	public function test_each_sentence_that_names_a_label_has_a_note_naming_it(): void {
		$missing = array();
		foreach ( SourceCode::files() as $file ) {
			$code = (string) file_get_contents( SourceCode::path( $file ) );
			preg_match_all( "/_[_xe]\\w*\\( '((?:[^'\\\\]|\\\\.)*)'/", $code, $found, PREG_OFFSET_CAPTURE );
			foreach ( $found[1] as $n => [ $msgid ] ) {
				$at = $found[0][ $n ][1];
				foreach ( self::LABELS as $label ) {
					if ( ! str_contains( $msgid, $label ) || str_starts_with( $msgid, $label ) ) {
						continue;
					}
					$before = substr( $code, 0, $at );
					$note   = strrpos( $before, '/* translators:' );
					$own    = false !== $note && 1 !== preg_match( '/\b_[_xe]\w*\(/', substr( $before, $note ) );
					if ( ! $own || ! str_contains( substr( $before, (int) $note ), '"' . $label . '"' ) ) {
						$missing[] = $file . ': ' . $label;
					}
				}
			}
		}
		self::assertSame( array(), $missing );
	}
}
