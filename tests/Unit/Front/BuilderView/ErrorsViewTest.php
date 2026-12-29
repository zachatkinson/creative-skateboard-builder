<?php
/**
 * The error summary as the page shows it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ErrorsView;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 rotation's ROT-F-402 (D-4132): the summary takes focus only where it is shown and stopped a move.
 */
final class ErrorsViewTest extends TestCase {

	public function test_the_summary_takes_focus_only_where_it_has_errors_and_stopped_a_move(): void {
		$errors = array(
			array(
				'text' => 'Choose your trucks.',
				'url'  => '/trucks',
			),
		);
		self::assertSame( array( true, true ), self::seen( ErrorsView::shown( $errors, true ) ), 'stopped' );
		self::assertSame( array( true, false ), self::seen( ErrorsView::shown( $errors ) ), 'reached, by default' );
		self::assertSame( array( true, false ), self::seen( ErrorsView::shown( $errors, false ) ), 'reached' );
		self::assertSame( array( false, false ), self::seen( ErrorsView::shown( array(), true ) ), 'stopped with nothing to say' );
	}

	/**
	 * Whether a summary is shown, and takes focus.
	 *
	 * @param array{shown: bool, focus: bool, heading: string, items: list<array{text: string, url: string}>} $view The summary.
	 * @return array{bool, bool}
	 */
	private static function seen( array $view ): array {
		return array( $view['shown'], $view['focus'] );
	}
}
