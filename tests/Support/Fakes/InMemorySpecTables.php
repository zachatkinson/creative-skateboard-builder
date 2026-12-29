<?php
/**
 * Spec tables a test sets.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;

/**
 * Holds the tables made, each with its name and seed.
 */
final class InMemorySpecTables implements SpecTables {

	/**
	 * The tables, by ID.
	 *
	 * @var array<int, array{name: string, table: SpecTable, seed: string}>
	 */
	public array $made = array();

	/**
	 * When set, create() throws it once this many tables exist.
	 */
	public ?\Throwable $fails = null;

	public int $failsAfter = 0;

	/**
	 * When set, update() throws it.
	 */
	public ?\Throwable $updateFails = null;

	public function find( int ...$ids ): array {
		$found = array();
		foreach ( $ids as $id ) {
			if ( isset( $this->made[ $id ] ) ) {
				$found[ $id ] = $this->made[ $id ]['table'];
			}
		}
		return $found;
	}

	/**
	 * The last ID given.
	 */
	private int $next = 0;

	public function create( string $name, SpecTable $table, string $seed = '' ): int {
		if ( null !== $this->fails && count( $this->made ) >= $this->failsAfter ) {
			throw $this->fails;
		}
		// Past every ID given, as a post's is never given again (TINT-34); a test may have written `$made` itself.
		$id                = max( $this->next, ...array_keys( $this->made ), ...array( 0 ) ) + 1;
		$this->next        = $id;
		$this->made[ $id ] = array(
			'name'  => $name,
			'table' => $table,
			'seed'  => $seed,
		);
		return $id;
	}

	public function hasSeed( string $seed ): bool {
		return in_array( $seed, array_column( $this->made, 'seed' ), true );
	}

	/**
	 * The first table made from this seed.
	 *
	 * @param string $seed The seed.
	 * @return array{id: int, name: string, table: SpecTable}|null
	 */
	public function seeded( string $seed ): ?array {
		foreach ( $this->made as $id => $made ) {
			if ( $seed === $made['seed'] ) {
				return array(
					'id'    => $id,
					'name'  => $made['name'],
					'table' => $made['table'],
				);
			}
		}
		return null;
	}

	/**
	 * Every table, by ID, in the order of their names.
	 *
	 * @return array<int, array{name: string, table: SpecTable}>
	 */
	public function all(): array {
		$all = array();
		foreach ( $this->made as $id => $made ) {
			$all[ $id ] = array(
				'name'  => $made['name'],
				'table' => $made['table'],
			);
		}
		uasort( $all, static fn( array $a, array $b ): int => $a['name'] <=> $b['name'] );
		return $all;
	}

	/**
	 * Replace a table's name and rows.
	 *
	 * @param int       $id    The table's ID.
	 * @param string    $name  The name.
	 * @param SpecTable $table The rows.
	 */
	public function update( int $id, string $name, SpecTable $table ): void {
		if ( null !== $this->updateFails ) {
			throw $this->updateFails;
		}
		$this->made[ $id ]['name']  = $name;
		$this->made[ $id ]['table'] = $table;
		++$this->updates;
	}

	/**
	 * How many times update() was called.
	 */
	public int $updates = 0;

	/**
	 * Delete a table.
	 *
	 * @param int $id The table's ID.
	 */
	public function delete( int $id ): void {
		unset( $this->made[ $id ] );
	}
}
