<?php
/**
 * The in-memory saved builds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\SavedBuildStoreCases;
use PHPUnit\Framework\TestCase;

/**
 * The fake passes the port's cases, as the repository does in the integration suite.
 */
final class InMemorySavedBuildsTest extends TestCase {

	use SavedBuildStoreCases;

	protected function savedBuilds(): SavedBuildStore {
		return new InMemorySavedBuilds();
	}

	// TINT-30: the repository counts and forgets every row of the customer's, past the most it lists; so does the fake,
	// for rows a test writes past what `put()` takes.
	public function test_count_and_forget_reach_every_row_past_the_most_listed(): void {
		$store = new InMemorySavedBuilds();
		for ( $at = 0; $at <= InMemorySavedBuilds::MOST; $at++ ) {
			$uuid                  = sprintf( '00000000-0000-4000-8000-%012d', $at );
			$store->rows[ $uuid ] = self::saved( $uuid, 7, 'Build ' . $at );
		}
		$store->rows['ffffffff-0000-4000-8000-000000000000'] = self::saved( 'ffffffff-0000-4000-8000-000000000000', 8, 'Another\'s' );
		self::assertCount( InMemorySavedBuilds::MOST, $store->of( 7 ), 'the list stops at the most' );
		self::assertSame( InMemorySavedBuilds::MOST + 1, $store->count( 7 ) );
		self::assertSame( InMemorySavedBuilds::MOST + 1, $store->forget( 7 ) );
		self::assertSame( array( 'ffffffff-0000-4000-8000-000000000000' ), array_keys( $store->rows ), 'another\'s kept' );
	}
}
