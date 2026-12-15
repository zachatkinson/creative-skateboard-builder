<?php
/**
 * What the abilities' tests assert of every ability the plugin registers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WP_Ability;

/**
 * For a test case of the plugin's abilities.
 */
trait AbilityAssertions {

	/**
	 * Holds an ability to what the plugin's abilities each say: shown in the REST API, and read-only, not destructive
	 * and idempotent.
	 *
	 * @param WP_Ability $ability The ability.
	 */
	private static function assertReadOnly( WP_Ability $ability ): void {
		$meta = $ability->get_meta();
		self::assertTrue( $meta['show_in_rest'] );
		self::assertSame(
			array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
			array_intersect_key( $meta['annotations'], array_flip( array( 'readonly', 'destructive', 'idempotent' ) ) )
		);
	}
}
