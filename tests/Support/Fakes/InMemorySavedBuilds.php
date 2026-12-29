<?php
/**
 * Saved builds held in memory, for unit tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\ErasureMarks;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;

/**
 * The table as a list of rows, by UUID, with each read and change named for its owner as the repository's are.
 */
final class InMemorySavedBuilds implements SavedBuildStore, ErasureMarks {

	/**
	 * The rows, by UUID.
	 *
	 * @var array<string, SavedBuild>
	 */
	public array $rows = array();

	public function of( int $user ): array {
		// Newest first, and of two saved at one moment the one written last, as the table orders them (`updated_at
		// DESC, id DESC`, the 1.11.0 release audit's ALL-K-4): a row's place in the list stands for its id.
		$mine = $this->mine( $user );
		$ids  = array_flip( array_keys( $this->rows ) );
		uksort( $mine, static fn( string $a, string $b ): int => array( $mine[ $b ]->updated, $ids[ $b ] ) <=> array( $mine[ $a ]->updated, $ids[ $a ] ) );
		return array_slice( array_values( $mine ), 0, self::MOST );
	}

	public function find( int $user, string $uuid ): ?SavedBuild {
		$build = $this->rows[ $uuid ] ?? null;
		return null !== $build && $build->user === $user ? $build : null;
	}

	public function count( int $user ): int {
		// Every row of the customer's, as the repository counts them, not the most `of()` lists (TINT-30).
		return count( $this->mine( $user ) );
	}

	/**
	 * Every row of the customer's, in no order.
	 *
	 * @return array<string, SavedBuild>
	 */
	private function mine( int $user ): array {
		return array_filter( $this->rows, static fn( SavedBuild $build ): bool => $build->user === $user );
	}

	/**
	 * Whether the table refuses every write, as a database that has gone away does.
	 */
	public bool $refuse = false;

	public function put( SavedBuild $build ): bool {
		$held = $this->rows[ $build->uuid ] ?? null;
		if ( $this->refuse || ( null !== $held && $held->user !== $build->user ) || ( null === $held && $this->count( $build->user ) >= self::MOST ) ) {
			return false;
		}
		$this->rows[ $build->uuid ] = $build;
		return true;
	}

	public function delete( int $user, string $uuid ): bool {
		if ( $this->refuse || null === $this->find( $user, $uuid ) ) {
			return false;
		}
		unset( $this->rows[ $uuid ] );
		return true;
	}

	public function forget( int $user ): int {
		// Every row, as the repository deletes them (TINT-30).
		$mine = $this->mine( $user );
		$this->rows = array_diff_key( $this->rows, $mine );
		return count( $mine );
	}

	/**
	 * When each customer's builds were last erased, by user ID.
	 *
	 * @var array<int, int>
	 */
	private array $erased = array();

	public function erased( int $user ): ?int {
		return $this->erased[ $user ] ?? null;
	}

	public function markErased( int $user, ?int $at ): void {
		if ( null === $at ) {
			unset( $this->erased[ $user ] );
			return;
		}
		$this->erased[ $user ] = $at;
	}
}
