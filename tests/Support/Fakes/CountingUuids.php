<?php
/**
 * Identifiers that can be told apart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\Uuids;

/**
 * Gives UUIDs that count, ending 000000000001, 000000000002 and so on, in the shape `wp_generate_uuid4()` gives.
 */
final class CountingUuids implements Uuids {

	public int $given = 0;

	public function next(): string {
		return self::nth( ++$this->given );
	}

	/**
	 * The UUID given at a count.
	 *
	 * @param int $count The count, from 1.
	 */
	public static function nth( int $count ): string {
		return sprintf( '00000000-0000-4000-8000-%012d', $count );
	}
}
