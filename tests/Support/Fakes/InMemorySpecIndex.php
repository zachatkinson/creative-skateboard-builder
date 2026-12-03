<?php
/**
 * The specs index, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Spec\IndexedSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use DateTimeImmutable;

/**
 * Holds what the repository's table would, and passes the same cases (tests/Support/SpecIndexCases.php).
 */
final class InMemorySpecIndex implements SpecIndex {

	/**
	 * Rows by part, then by key.
	 *
	 * @var array<int, array<string, IndexedSpec>>
	 */
	public array $rows = array();

	/**
	 * When each part was last written.
	 *
	 * @var array<int, DateTimeImmutable>
	 */
	public array $writtenAt = array();

	public function replace( int $partId, array $rows, DateTimeImmutable $at ): void {
		unset( $this->rows[ $partId ], $this->writtenAt[ $partId ] );
		foreach ( $rows as $row ) {
			$this->rows[ $partId ][ $row->key->value ] = $row;
			$this->writtenAt[ $partId ]                = $at;
		}
	}

	public function forget( int ...$partIds ): void {
		foreach ( $partIds as $partId ) {
			unset( $this->rows[ $partId ], $this->writtenAt[ $partId ] );
		}
	}

	public function specsOf( int ...$partIds ): array {
		$specs = array();
		foreach ( $partIds as $partId ) {
			if ( isset( $this->rows[ $partId ] ) ) {
				$specs[ $partId ] = Specs::fromIndex( array_map( static fn( IndexedSpec $row ): string => $row->text, $this->rows[ $partId ] ) );
			}
		}
		return $specs;
	}

	/**
	 * One part's rows as the fake holds them, sources and all, in the order of the spec keys: the tests' reader, as
	 * the port has none since the index stopped keeping sources (D-1344).
	 *
	 * @param int $partId The part.
	 * @return list<IndexedSpec>
	 */
	public function held( int $partId ): array {
		$ordered = array();
		foreach ( SpecKey::cases() as $key ) {
			if ( isset( $this->rows[ $partId ][ $key->value ] ) ) {
				$ordered[] = $this->rows[ $partId ][ $key->value ];
			}
		}
		return $ordered;
	}

	public function partsAfter( int $after, int $limit ): array {
		$found = array_values( array_filter( array_keys( $this->rows ), static fn( int $partId ): bool => $partId > $after ) );
		sort( $found );
		return array_slice( $found, 0, $limit );
	}
}
