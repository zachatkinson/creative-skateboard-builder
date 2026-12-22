<?php
/**
 * Deck-alone mode's addresses.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\AloneMode;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use PHPUnit\Framework\TestCase;

/**
 * The deck page's button adds the mode to the builder's address (#374, D-3812), and the upload's plain form comes back
 * to the choice's heading, with no fragment, once a graphic is placed in the mode (D-3813).
 */
final class AloneModeTest extends TestCase {

	public function test_an_address_with_the_mode_reads_as_the_mode(): void {
		$url = AloneMode::onto( 'https://shop.example.com/kit/?cbuild%5Bdeck%5D=12' );
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
		self::assertIsArray( $query['cbuild'] );
		self::assertTrue( BuildLink::read( $query['cbuild'] )->alone );
		self::assertSame( 12, BuildLink::read( $query['cbuild'] )->picks['deck'] ?? null );
	}

	public function test_a_graphic_placed_in_the_mode_comes_back_with_no_fragment_and_anything_else_at_the_editor(): void {
		$alone = 'https://shop.example.com/kit/?cbuild%5Bdeck%5D=12&cbuild%5B_alone%5D=1';
		self::assertSame( $alone, AloneMode::back( $alone . '#somewhere', 'cbuild-graphic', true ), 'the choice\'s heading takes the autofocus' );
		self::assertSame( $alone . '&cbuild_graphic_said=x#cbuild-graphic', AloneMode::back( $alone . '&cbuild_graphic_said=x', 'cbuild-graphic', true ), 'refused: at the editor, which says why' );
		self::assertSame( $alone . '#cbuild-graphic', AloneMode::back( $alone, 'cbuild-graphic', false ), 'removed: at the editor' );
		$plain = 'https://shop.example.com/kit/?cbuild%5Bdeck%5D=12';
		self::assertSame( $plain . '#cbuild-graphic', AloneMode::back( $plain, 'cbuild-graphic', true ), 'out of the mode, as before' );
	}

	public function test_the_mode_and_a_refusal_are_read_as_whole_parameters_wherever_they_stand(): void {
		$at = 'cbuild-graphic';
		foreach (
			array(
				'first'                    => '?cbuild%5B_alone%5D=1&cbuild%5Bdeck%5D=12',
				'alone'                    => '?cbuild%5B_alone%5D=1',
				'after a question mark'    => '?a=?&cbuild%5B_alone%5D=1',
				'written plain'            => '?cbuild[_alone]=1&b=2',
				'beside a near refusal'    => '?xcbuild_graphic_said=1&cbuild_graphic_saidx=1&cbuild%5B_alone%5D=1',
			) as $what => $query
		) {
			self::assertSame( 'https://shop.example.com/kit/' . $query, AloneMode::back( 'https://shop.example.com/kit/' . $query . '#x', $at, true ), $what );
		}
		foreach (
			array(
				'another key ending so'    => '?xcbuild%5B_alone%5D=1',
				'another value'            => '?cbuild%5B_alone%5D=10',
				'another value after'      => '?cbuild%5B_alone%5D=1x&b=2',
				'a refusal first'          => '?cbuild_graphic_said=x&cbuild%5B_alone%5D=1',
				'no query'                 => '',
			) as $what => $query
		) {
			self::assertSame( 'https://shop.example.com/kit/' . $query . '#' . $at, AloneMode::back( 'https://shop.example.com/kit/' . $query, $at, true ), $what );
		}
		self::assertSame( '#' . $at, AloneMode::back( '', $at, true ), 'no address' );
	}
}
