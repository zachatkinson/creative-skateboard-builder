<?php
/**
 * A refused build as the Store API answers it, on an add and on a change of quantity alike.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\StoreRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B4-1 (D-2334): the Store API's add-item (CartHooks) and its change of a line's
 * quantity (LineHooks) each turned a refusal into an error of their own, and they differed: the add said the first
 * sentence alone, fell back to `cbuild_no_build` and answered 404 for a kit not found; the change said every
 * sentence, fell back to `cbuild_build_refused` and answered 400 always. Both now answer what this says.
 */
final class StoreRefusalTest extends TestCase {

	public function test_a_refusal_says_every_sentence_with_its_code_its_problems_and_400(): void {
		$verdict = Verdict::refused( CartRefusal::BuildRefused, array( new BuildProblem( Problem::PartSoldOut, 'trucks', 149 ), new BuildProblem( Problem::SlotUnknown, 'nose' ) ) );
		self::assertSame(
			array(
				'code'     => 'cbuild_build_refused',
				'message'  => 'The trucks are sold out. The nose is gone.',
				'status'   => 400,
				'problems' => array(
					array(
						'code' => 'part_sold_out',
						'slot' => 'trucks',
						'part' => 149,
					),
					array(
						'code' => 'slot_unknown',
						'slot' => 'nose',
						'part' => null,
					),
				),
			),
			StoreRefusal::of( $verdict, array( 'The trucks are sold out.', 'The nose is gone.' ) )
		);
	}

	public function test_a_kit_not_found_is_404_and_the_rest_400(): void {
		self::assertSame( 404, StoreRefusal::of( Verdict::refused( CartRefusal::KitNotFound ), array( 'Gone.' ) )['status'] );
		// Every case of the enum but the kit's, where a hand list of four left out BuildRefused and BuildIncomplete (the
		// 1.11.0 release audit's ALL-K3-12).
		$rest = array_filter( CartRefusal::cases(), static fn( CartRefusal $refusal ): bool => CartRefusal::KitNotFound !== $refusal );
		self::assertCount( count( CartRefusal::cases() ) - 1, $rest );
		foreach ( $rest as $refusal ) {
			$said = StoreRefusal::of( Verdict::refused( $refusal ), array( 'No.' ) );
			self::assertSame( array( $refusal->value, 'No.', 400, array() ), array_values( $said ), $refusal->value );
		}
	}

	public function test_a_verdict_with_no_refusal_is_said_as_a_build_with_none(): void {
		$taken = Verdict::taken( new Build( 'b-1', 77, array( 'deck' => 103 ), array( 'deck' => 1 ), false ) );
		self::assertSame( 'cbuild_no_build', StoreRefusal::of( $taken, array( 'No.' ) )['code'] );
	}
}
