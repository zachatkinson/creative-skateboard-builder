<?php
/**
 * The review's error summary names the one box where the add was refused for it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ConfirmAsked;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #442 (D-4271): the box named after the step's own errors, linked to it, the summary taking focus; Add to cart kept.
 */
#[CoversClass( ConfirmAsked::class )]
final class ConfirmAskedTest extends TestCase {

	private const string SAID = 'Tick the box to say you have checked how your graphic prints and that you may print it.';

	public function test_the_box_is_named_after_the_steps_own_errors_and_the_summary_takes_focus(): void {
		$view = ConfirmAsked::onto( self::view( self::SAID ), '/review' );
		self::assertSame(
			array(
				'shown'   => true,
				'focus'   => true,
				'heading' => 'Fix these before going on',
				'items'   => array(
					array(
						'text' => 'A part is sold out.',
						'url'  => '/trucks',
					),
					array(
						'text' => self::SAID,
						'url'  => '/review#cbuild-proof-confirm',
					),
				),
			),
			$view['errors']
		);
		self::assertSame( 'Error: Review', $view['title'] );
		self::assertSame( array( 'addable' => true ), $view['review'], 'Add to cart is not held' );
	}

	public function test_a_proof_that_asks_nothing_leaves_the_view_as_it_was(): void {
		self::assertSame( self::view( '' ), ConfirmAsked::onto( self::view( '' ), '/review' ) );
		$none = array( 'title' => 'Review' );
		self::assertSame( $none, ConfirmAsked::onto( $none, '/review' ), 'no proof at all' );
	}

	public function test_a_line_added_keeps_the_focus_the_step_gave_the_summary(): void {
		$view                    = self::view( '' );
		$view['errors']['focus'] = true;
		self::assertTrue( ConfirmAsked::said( $view, 'Why.', '/deck', false )['errors']['focus'] );
		self::assertFalse( ConfirmAsked::said( self::view( '' ), 'Why.', '/deck', false )['errors']['focus'] );
		self::assertSame( 'Error: Review', ConfirmAsked::said( array( 'title' => 'Error: Review' ), 'Why.', '/deck', false )['title'], 'said once' );
	}

	/**
	 * The review's view, one error of its own, with the proof asking what is given.
	 *
	 * @param string $asked What the proof asks, or empty.
	 * @return array<string, mixed>
	 */
	private static function view( string $asked ): array {
		return array(
			'title'  => 'Review',
			'proof'  => array( 'asked' => $asked ),
			'errors' => array(
				'shown'   => true,
				'focus'   => false,
				'heading' => 'Fix these before going on',
				'items'   => array(
					array(
						'text' => 'A part is sold out.',
						'url'  => '/trucks',
					),
				),
			),
			'review' => array( 'addable' => true ),
		);
	}
}
