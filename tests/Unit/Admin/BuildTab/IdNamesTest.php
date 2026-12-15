<?php
/**
 * The names a list of IDs holds, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\IdNames;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-3647: the rule `ChosenNames` reads names by, mutated apart from WordPress's reads (D-2141). Which IDs count, when
 * they are read together, and what one that is gone shows; the reads themselves are BuildTabQueriesTest's.
 */
#[CoversClass( IdNames::class )]
final class IdNamesTest extends TestCase {

	/**
	 * Each list primed, in order.
	 *
	 * @var list<list<int>>
	 */
	private array $primed = array();

	public function test_only_whole_ids_above_0_count_and_each_is_named_by_its_id(): void {
		$names = $this->named( array( 5, '6', 0, -2, 7.0, null, 'x' => 9 ), array( 5 => 'Five', 9 => 'Nine' ) );

		self::assertSame( array( 5 => 'Five', 9 => 'Nine' ), $names );
		self::assertSame( array( array( 5, 9 ) ), $this->primed, 'The IDs that count are read together, listed from 0.' );
	}

	public function test_one_id_asks_no_reading_together(): void {
		self::assertSame( array( 3 => 'Three' ), $this->named( array( 3 ), array( 3 => 'Three' ) ) );
		self::assertSame( array(), $this->primed );
	}

	public function test_an_id_whose_name_is_gone_shows_its_number(): void {
		self::assertSame( array( 4 => '#4', 8 => 'Eight' ), $this->named( array( 4, 8 ), array( 8 => 'Eight' ) ) );
	}

	public function test_what_is_not_a_list_names_nothing_and_reads_nothing(): void {
		self::assertSame( array(), $this->named( '4,8', array( 4 => 'Four' ) ) );
		self::assertSame( array(), $this->named( 4, array( 4 => 'Four' ) ) );
		self::assertSame( array(), $this->primed );
	}

	/**
	 * The names `IdNames` gives, its reads answered from a list.
	 *
	 * @param mixed                 $ids   The IDs.
	 * @param array<int, string>    $known The names there are, by ID.
	 * @return array<int, string>
	 */
	private function named( mixed $ids, array $known ): array {
		return IdNames::of(
			$ids,
			function ( array $ids ): void {
				$this->primed[] = $ids;
			},
			static fn( int $id ): ?string => $known[ $id ] ?? null
		);
	}
}
