<?php
/**
 * The review held where the shopper's own graphic can't be ordered as placed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicHeld;
use PHPUnit\Framework\TestCase;

/**
 * The pre-audit walkthrough's defect 7 (D-3300): the refusal said first, at the review, and Add to cart held.
 */
final class GraphicHeldTest extends TestCase {

	private const string SAID = 'Your graphic is too low in resolution to print at this size.';

	public function test_a_refused_proof_is_said_after_the_reviews_own_errors_and_holds_add_to_cart_alone(): void {
		$view = GraphicHeld::onto( self::view( self::SAID ), '/deck' );
		self::assertSame(
			array(
				'shown'   => true,
				'focus'   => false,
				'heading' => 'Fix these before going on',
				'items'   => array(
					array(
						'text' => 'A part is sold out.',
						'url'  => '/trucks',
					),
					array(
						'text' => self::SAID,
						'url'  => '/deck',
					),
				),
			),
			$view['errors']
		);
		self::assertSame( 'Error: Review', $view['title'] );
		self::assertSame(
			array(
				'addable' => false,
				'banner'  => null,
				'ready'   => true,
				'add'     => 'Add to cart',
			),
			$view['review'],
			'Save build keeps ready'
		);
		self::assertSame(
			array(
				'next' => array(
					'disabled' => true,
					'text'     => 'Add to cart',
				),
				'parts' => 'Show the parts',
			),
			$view['bar']
		);
	}

	// D-4132: the summary keeps the focus the step gave it, taking none of its own for the refused proof.
	public function test_a_refused_proof_keeps_the_summarys_focus_as_the_step_gave_it(): void {
		foreach ( array( true, false ) as $focus ) {
			$view                    = self::view( self::SAID );
			$view['errors']['focus'] = $focus;
			self::assertSame( $focus, GraphicHeld::onto( $view, '/deck' )['errors']['focus'] ?? null );
		}
	}

	public function test_a_proof_that_may_be_ordered_leaves_the_view_as_it_was(): void {
		self::assertSame( self::view( '' ), GraphicHeld::onto( self::view( '' ), '/deck' ) );
		$none = array( 'title' => 'Review' );
		self::assertSame( $none, GraphicHeld::onto( $none, '/deck' ), 'no proof at all' );
	}

	/**
	 * A review's view, with its proof's refusal.
	 *
	 * @param string $refused The proof's refusal, or none.
	 * @return array<string, mixed>
	 */
	private static function view( string $refused ): array {
		return array(
			'title'  => 'Review',
			'proof'  => array( 'refused' => $refused ),
			'errors' => array(
				'shown'   => true,
				'heading' => 'Fix these before going on',
				'items'   => array(
					array(
						'text' => 'A part is sold out.',
						'url'  => '/trucks',
					),
				),
			),
			'review' => array(
				'addable' => true,
				'banner'  => array( 'text' => 'Add to cart' ),
				'ready'   => true,
				'add'     => 'Add to cart',
			),
			'bar'    => array(
				'next'  => array(
					'disabled' => false,
					'text'     => 'Add to cart',
				),
				'parts' => 'Show the parts',
			),
		);
	}
}
