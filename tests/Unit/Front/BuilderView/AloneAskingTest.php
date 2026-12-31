<?php
/**
 * Deck-alone mode's step while it asks a deck's width.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\AloneAsking;
use CreativeBranding\SkateboardBuilder\Words\AloneWidthWords;
use PHPUnit\Framework\TestCase;

/**
 * #446 (D-4292): the step names the deck and asks its width; AloneBoardTest proves it in the builder's view.
 */
final class AloneAskingTest extends TestCase {

	/**
	 * A view at the deck step as the builder draws it, with what the step changes and what it keeps.
	 *
	 * @param bool $erred Whether the page shows errors.
	 * @return array<string, mixed>
	 */
	private static function view( bool $erred = false ): array {
		return array(
			'heading' => 'Step 1 of 7: Choose your deck',
			'count'   => 'Step 1 of 7',
			'title'   => 'Step 1 of 7: Choose your deck',
			'errors'  => array( 'shown' => $erred ),
			'step'    => array(
				'lead'    => 'Next come the trucks.',
				'hasLead' => true,
				'key'     => 'deck',
			),
			'picture' => array(
				'heading' => 'Your board',
				'empty'   => 'Your board shows here.',
				'side'    => 'top',
			),
			'url'     => 'https://shop.example.com/kit/',
		);
	}

	public function test_the_step_names_the_deck_and_keeps_the_rest_of_the_view(): void {
		$view = AloneAsking::onto( self::view(), 'Blank deck' );
		self::assertSame(
			array(
				'heading' => 'Choose a width for Blank deck',
				'count'   => '',
				'title'   => 'Choose a width for Blank deck',
				'errors'  => array( 'shown' => false ),
				'step'    => array(
					'lead'    => '',
					'hasLead' => false,
					'key'     => 'deck',
				),
				'picture' => array(
					'heading' => 'Your deck',
					'empty'   => 'Blank deck',
					'side'    => 'top',
				),
				'url'     => 'https://shop.example.com/kit/',
			),
			$view
		);
		self::assertSame( 'Choose a width for Blank deck', AloneWidthWords::heading( 'Blank deck' ) );
	}

	public function test_the_title_says_the_error_where_the_page_shows_one(): void {
		self::assertSame( 'Error: Choose a width for Blank deck', AloneAsking::onto( self::view( true ), 'Blank deck' )['title'] );
	}

	public function test_a_deck_with_no_name_leaves_the_view_as_it_is(): void {
		self::assertSame( self::view(), AloneAsking::onto( self::view(), '' ) );
	}
}
