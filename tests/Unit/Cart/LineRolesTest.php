<?php
/**
 * A cart line's part in a build, read from the lines it is given.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\LineRoles;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): LineRolesTest and CartShowTest prove these against WooCommerce's cart in wp-env. Given the lines, as
 * the Store API's cart hands them, they need no cart, and Infection mutates them.
 */
final class LineRolesTest extends TestCase {

	/**
	 * A kit's line.
	 *
	 * @return array<string, mixed>
	 */
	private static function kit(): array {
		return array( Options::CART_BUILD => ( new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false ) )->toArray() );
	}

	public function test_a_kits_line_holds_its_build_and_any_other_line_none(): void {
		self::assertSame( 'b-1', LineRoles::build( self::kit() )?->id );
		self::assertNull( LineRoles::build( array( Options::CART_BUILD => array( 'schema_version' => 99 ) ) ) );
		self::assertNull( LineRoles::build( 'b-1' ), 'what is not a line' );
		self::assertSame( Options::ROLE_KIT, LineRoles::role( self::kit(), array() ) );
	}

	public function test_a_parts_line_is_one_whose_parent_is_a_kits_line_among_those_given(): void {
		$lines = array(
			'k1' => self::kit(),
			'p1' => array( 'quantity' => 1 ),
		);
		$part  = array( Options::CART_PARENT => 'k1' );
		self::assertSame( $lines['k1'], LineRoles::kit( $part, $lines ) );
		self::assertSame( Options::ROLE_PART, LineRoles::role( $part, $lines ) );
		foreach (
			array(
				'a parent that is no kit'        => array( Options::CART_PARENT => 'p1' ),
				'a parent the cart has not'      => array( Options::CART_PARENT => 'k9' ),
				'an empty parent'                => array( Options::CART_PARENT => '' ),
				'a parent that is not a key'     => array( Options::CART_PARENT => 7 ),
				'a line of no build'             => array( 'quantity' => 1 ),
			) as $case => $line
		) {
			self::assertSame( array(), LineRoles::kit( $line, $lines ), $case );
			self::assertSame( '', LineRoles::role( $line, $lines ), $case );
		}
		self::assertSame( array(), LineRoles::kit( 'k1', $lines ), 'what is not a line' );
	}
}
