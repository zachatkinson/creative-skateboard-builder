<?php
/**
 * The build a customer saved last, read alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\RememberedWidth;
use CreativeBranding\SkateboardBuilder\Port\LastSavedBuild;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Repository\LastSavedBuildRepository;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The release audit's ALL-D-4 (D-3026): the deck step's question read a customer's whole list, up to a hundred builds
 * with their picks, for the first of them.
 */
final class LastSavedBuildTest extends IntegrationTestCase {

	private SavedBuildStore $store;

	public function set_up(): void {
		parent::set_up();
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::builds() ) );
		$this->store = $this->service( SavedBuildStore::class );
	}

	private static function build( string $uuid, int $user, string $when ): SavedBuild {
		$at = new DateTimeImmutable( $when, new DateTimeZone( 'UTC' ) );
		return new SavedBuild( $uuid, $user, 12, array( 'deck' => 21 ), true, $uuid, $at, $at );
	}

	public function test_the_last_build_is_the_one_saved_last_and_the_customers_own(): void {
		$last = $this->service( LastSavedBuild::class );
		self::assertInstanceOf( LastSavedBuildRepository::class, $last );
		self::assertNull( $last->last( 7 ), 'none saved' );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000001', 7, '2026-11-17 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000002', 7, '2026-11-19 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000003', 7, '2026-11-18 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000004', 8, '2026-11-20 10:00:00' ) );
		self::assertSame( 'a0000000-0000-4000-8000-000000000002', $last->last( 7 )?->uuid );
		self::assertEquals( $this->store->of( 7 )[0], $last->last( 7 ), 'the first of the list, as before' );
		self::assertSame( 'a0000000-0000-4000-8000-000000000004', $last->last( 8 )?->uuid );
		self::assertNull( $last->last( 9 ) );
	}

	public function test_the_deck_steps_question_reads_one_build_and_not_the_customers_list(): void {
		$user = self::factory()->user->create();
		wp_set_current_user( $user );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000001', $user, '2026-11-17 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000002', $user, '2026-11-19 10:00:00' ) );
		$asked = array();
		$note  = static function ( string $sql ) use ( &$asked ): string {
			if ( str_contains( $sql, Tables::builds() ) ) {
				$asked[] = $sql;
			}
			return $sql;
		};
		add_filter( 'query', $note );
		$this->service( RememberedWidth::class )->of( 12 );
		remove_filter( 'query', $note );
		self::assertNotSame( array(), $asked, 'the saved builds were asked' );
		foreach ( $asked as $sql ) {
			self::assertDoesNotMatchRegularExpression( '/LIMIT 100\b/', $sql, 'never the whole list' );
		}
	}
}
