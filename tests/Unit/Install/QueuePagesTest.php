<?php
/**
 * A queue group's actions, deleted a page at a time.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Install\QueuePages;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): pages of 500 are read until one comes back short, and each ID is deleted as text.
 */
#[CoversClass( QueuePages::class )]
final class QueuePagesTest extends TestCase {

	/**
	 * Drain these pages; what was deleted and how many pages were read.
	 *
	 * @param list<mixed> $pages Each page as the store answers.
	 * @return array{list<string>, int}
	 */
	private static function drained( array $pages ): array {
		$deleted = array();
		$read    = 0;
		QueuePages::drain(
			static function () use ( &$pages, &$read ): mixed {
				++$read;
				return array_shift( $pages );
			},
			static function ( string $id ) use ( &$deleted ): void {
				$deleted[] = $id;
			}
		);
		return array( $deleted, $read );
	}

	public function test_full_pages_are_read_until_a_short_one(): void {
		[ $deleted, $read ] = self::drained( array( range( 1, 500 ), range( 501, 1000 ), array( 1001, 1002 ), array( 9 ) ) );
		self::assertSame( 3, $read );
		self::assertCount( 1002, $deleted );
		self::assertSame( array( '1', '2' ), array_slice( $deleted, 0, 2 ) );
		self::assertSame( '1002', $deleted[1001] );
	}

	public function test_a_page_of_499_is_the_last(): void {
		self::assertSame( 1, self::drained( array( range( 1, 499 ), array( 9 ) ) )[1] );
		self::assertSame( 1, self::drained( array( range( 1, 501 ), array() ) )[1], 'only a page of exactly 500 is full' );
	}

	public function test_an_answer_that_is_no_list_is_none_and_an_id_that_is_no_scalar_is_empty(): void {
		self::assertSame( array( array(), 1 ), self::drained( array( null, array( 9 ) ) ) );
		self::assertSame( array( array( '', 'a', '7' ), 1 ), self::drained( array( array( array( 1 ), 'a', 7 ) ) ) );
	}

	// The whole pass's ALL-G-1 (D-2838): Action Scheduler's store throws InvalidArgumentException where an action's row
	// is already gone (ActionScheduler_DBStore::delete_action()), which ended the uninstall before the uploads went.
	public function test_an_action_already_gone_is_passed_over_and_the_rest_are_deleted(): void {
		$deleted = array();
		$pages   = array( array( 1, 2, 3 ) );
		QueuePages::drain(
			static function () use ( &$pages ): mixed {
				return array_shift( $pages );
			},
			static function ( string $id ) use ( &$deleted ): void {
				if ( '1' === $id ) {
					throw new \InvalidArgumentException( 'Unidentified action 1: we were unable to delete this action.' );
				}
				$deleted[] = $id;
			}
		);
		self::assertSame( array( '2', '3' ), $deleted );
	}

	public function test_a_full_page_of_actions_gone_is_read_on_and_one_read_twice_ends_the_walk(): void {
		$read  = 0;
		$gone  = static function ( string $id ): void {
			throw new \InvalidArgumentException( $id );
		};
		$pages = array( range( 1, 500 ), range( 501, 1000 ), range( 501, 1000 ), range( 501, 1000 ) );
		QueuePages::drain(
			static function () use ( &$pages, &$read ): mixed {
				++$read;
				return array_shift( $pages );
			},
			$gone
		);
		self::assertSame( 3, $read, 'the second page, new, is followed; the same page again is not' );
	}

	public function test_a_full_page_with_one_action_not_seen_before_among_those_gone_is_read_on(): void {
		$read  = 0;
		$gone  = static function ( string $id ): void {
			throw new \InvalidArgumentException( $id );
		};
		$pages = array( range( 1, 500 ), array_merge( array( 501 ), range( 1, 499 ) ), array( 502 ) );
		QueuePages::drain(
			static function () use ( &$pages, &$read ): mixed {
				++$read;
				return array_shift( $pages );
			},
			$gone
		);
		self::assertSame( 3, $read, 'one new ID, first on its page, is enough to read the next' );
	}

	public function test_any_other_failure_is_thrown(): void {
		$this->expectException( \RuntimeException::class );
		QueuePages::drain(
			static fn(): array => array( 1 ),
			static function ( string $id ): void {
				throw new \RuntimeException( $id );
			}
		);
	}
}
