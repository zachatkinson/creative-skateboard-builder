<?php
/**
 * The adapters that ask a filter and read its answer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\CreativeSearchRanking;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartRanks;
use CreativeBranding\SkateboardBuilder\Adapter\WpComposedLayers;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): what each asks its filter, and what of the answer it keeps. The shim answers a filter with the
 * callable a test puts under its name; the integration suite's SearchAdaptersTest asks Creative Search itself.
 */
#[CoversClass( CreativeSearchRanking::class )]
#[CoversClass( WooPartRanks::class )]
#[CoversClass( WpComposedLayers::class )]
final class FilterAnswersTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'], $GLOBALS['cbuild_test_locale'] );
	}

	/**
	 * Answer a filter.
	 *
	 * @param string   $hook   The filter.
	 * @param callable $answer What it answers.
	 */
	private static function answer( string $hook, callable $answer ): void {
		$GLOBALS['cbuild_test_filters'][ $hook ] = $answer;
	}

	public function test_the_ranking_asks_creative_search_for_the_steps_first_products_in_the_visitors_language(): void {
		$GLOBALS['cbuild_test_locale'] = 'fr_CA';
		$asked                         = array();
		self::answer(
			'csearch_ranked_ids',
			static function ( mixed $value, string $query, array $args ) use ( &$asked ): array {
				$asked = array( $value, $query, $args );
				return array(
					'ids'       => array( 9, '12', '007', 0, -3, 'x', 4 ),
					'corrected' => 'grip tape',
				);
			}
		);
		$products = range( 1, CreativeSearchRanking::MOST + 1 );

		$ranked = ( new CreativeSearchRanking() )->ranked( 'grip tap', $products );

		self::assertSame(
			array(
				'ids'       => array( 9, 12, 4 ),
				'corrected' => 'grip tape',
			),
			$ranked,
			'an id as digits is read, and one that is no post\'s ID is left out'
		);
		self::assertSame(
			array(
				null,
				'grip tap',
				array(
					'lang'        => 'fr_CA',
					'limit'       => 500,
					'source'      => 'builder',
					'product_ids' => range( 1, CreativeSearchRanking::MOST ),
				),
			),
			$asked
		);
	}

	public function test_no_products_ask_nothing_and_an_answer_that_is_not_the_documented_one_is_none(): void {
		$asked = 0;
		self::answer(
			'csearch_ranked_ids',
			static function () use ( &$asked ): mixed {
				++$asked;
				return array( 'ids' => array( 1 ) );
			}
		);
		$ranking = new CreativeSearchRanking();
		self::assertNull( $ranking->ranked( 'deck', array() ) );
		self::assertSame( 0, $asked, 'no products, no question' );

		self::assertSame(
			array(
				'ids'       => array( 1 ),
				'corrected' => null,
			),
			$ranking->ranked( 'deck', array( 1 ) ),
			'nothing corrected'
		);
		foreach ( array( null, 'ranked', array( 'corrected' => 'x' ), array( 'ids' => '1,2' ) ) as $answer ) {
			self::answer( 'csearch_ranked_ids', static fn(): mixed => $answer );
			self::assertNull( $ranking->ranked( 'deck', array( 1 ) ), (string) wp_json_encode( $answer ) );
		}
		foreach ( array( '', 7, null ) as $corrected ) {
			self::answer(
				'csearch_ranked_ids',
				static fn(): array => array(
					'ids'       => array(),
					'corrected' => $corrected,
				)
			);
			self::assertSame(
				array(
					'ids'       => array(),
					'corrected' => null,
				),
				$ranking->ranked( 'deck', array( 1 ) ),
				'a correction that is no text, or empty, is none'
			);
		}
	}

	public function test_a_parts_rank_is_the_filters_whole_number_and_a_part_with_none_is_left_out(): void {
		$part  = static fn( int $id, ?int $rank ): Part => new Part( $id, '', Specs::fromIndex( array() ), 100, true, null, $rank );
		$asked = array();
		self::answer(
			'cbuild_part_rank',
			static function ( ?int $rank, int $id ) use ( &$asked ): mixed {
				$asked[] = array( $rank, $id );
				return match ( $id ) {
					1       => $rank,
					2       => 40,
					3       => '5',
					default => null,
				};
			}
		);
		self::assertSame(
			array(
				1 => 9,
				2 => 40,
			),
			( new WooPartRanks() )->of( $part( 1, 9 ), $part( 2, null ), $part( 3, 2 ), $part( 4, 3 ) )
		);
		self::assertSame( array( array( 9, 1 ), array( null, 2 ), array( 2, 3 ), array( 3, 4 ) ), $asked );
	}

	public function test_a_composed_layer_is_the_filters_text_and_as_it_is_for_anything_else(): void {
		$layers = new WpComposedLayers();
		self::assertSame( ComposedLayers::AS_IS, $layers->answer( 5, 'deck', 9, 'share' ), 'no answer' );
		self::answer( 'cbuild_composed_layer', static fn( string $as, int $part, string $slot, int $kit, string $purpose ): string => implode( ',', array( $as, $part, $slot, $kit, $purpose ) ) );
		self::assertSame( 'as_is,5,deck,9,share', $layers->answer( 5, 'deck', 9, 'share' ) );
		self::answer( 'cbuild_composed_layer', static fn(): int => 1 );
		self::assertSame( ComposedLayers::AS_IS, $layers->answer( 5, 'deck', 9, 'share' ), 'an answer that is no text' );
	}
}
