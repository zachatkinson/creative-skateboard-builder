<?php
/**
 * A migration whose lock another request takes over during its batch.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Migration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationState;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationStatus;
use RuntimeException;

/**
 * Its batch took longer than the lock lives: another request took the lock over meanwhile, and, where it is said,
 * has already run the migration further. The batch then goes on, fails, or ends the migration. MigrationRunnerTest
 * wrote it three times (the 1.11.0 release audit's ALL-K4-14).
 */
final class TakenOverMigration implements Migration {

	/** The batch goes on to the next. */
	public const string GOES_ON = 'goes on';

	/** The batch throws. */
	public const string FAILS = 'fails';

	/** The batch is the last. */
	public const string ENDS = 'ends';

	/**
	 * When the other request took the lock over.
	 */
	public const int TAKEN = 1_900_000_000;

	/**
	 * The batches run.
	 */
	public int $batches = 0;

	/**
	 * @param InMemoryMigrationStore $store   The store the other request writes to.
	 * @param string                 $name    The migration's key.
	 * @param string                 $then    What the batch does after: GOES_ON, FAILS or ENDS.
	 * @param bool                   $further Whether the other request has run it to row 9 meanwhile.
	 */
	public function __construct( private readonly InMemoryMigrationStore $store, private readonly string $name, private readonly string $then, private readonly bool $further = true ) {}

	public function key(): string {
		return $this->name;
	}

	public function run( Cursor $cursor ): Cursor {
		unset( $cursor );
		++$this->batches;
		$this->store->takenOver( self::TAKEN );
		if ( $this->further ) {
			$this->store->saved[ $this->name ] = ( new MigrationState( $this->name, MigrationStatus::Pending, Cursor::start() ) )->started( self::TAKEN )->advanced( Cursor::at( 9 ) )->toArray();
		}
		return match ( $this->then ) {
			self::FAILS => throw new RuntimeException( 'too late' ),
			self::ENDS  => Cursor::done(),
			default     => Cursor::at( $this->batches ),
		};
	}
}
