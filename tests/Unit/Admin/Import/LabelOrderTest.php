<?php
/**
 * LabelOrder.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Import;

use Collator;
use CreativeBranding\SkateboardBuilder\Admin\Import\LabelOrder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-A-12 (D-3319): the import's filters sort translated labels in the reader's alphabet.
 */
#[CoversClass( LabelOrder::class )]
final class LabelOrderTest extends TestCase {

	public function test_the_locales_collator_sorts_the_labels_by_any_keys_into_a_list(): void {
		$labels = array(
			'z' => 'B',
			'y' => 'b',
			'x' => 'Écart',
			'w' => 'A',
			'v' => 'a',
		);
		self::assertSame( array( 'a', 'A', 'b', 'B', 'Écart' ), LabelOrder::sorted( $labels ), 'lower case first, as the locale writes it' );
		self::assertSame( array( 'a', 'A', 'b', 'B', 'Écart' ), LabelOrder::by( Collator::create( 'en_US' ), $labels ) );
		self::assertSame( array( 'Æsir', 'Af' ), LabelOrder::by( Collator::create( 'en_US' ), array( 'Af', 'Æsir' ) ), 'Æ as the locale reads it, AE, and not after Z' );
	}

	public function test_without_a_collator_the_letters_without_accents_ignoring_case_decide(): void {
		$labels = array(
			'z' => 'B',
			'y' => 'b',
			'x' => 'Écart',
			'w' => 'A',
			'v' => 'a',
		);
		self::assertSame( array( 'A', 'a', 'B', 'b', 'Écart' ), LabelOrder::by( null, $labels ), 'the same letter in either case keeps its place' );
		self::assertSame( array(), LabelOrder::by( null, array() ) );
	}
}
