<?php
/**
 * The settings tab's cards, each titled once for the admin kit's form and the form with no script.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TabForm;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 mutation run on #218: the tab draws its seven cards in their order, each titled as `Cards` says it, the
 * settings any build is sold on and where specs come from open, the new kits' and the visitors' shut with what they
 * hold.
 */
final class CardsTest extends TestCase {

	public function test_the_tab_draws_each_card_in_order_by_its_title(): void {
		$cards = TabForm::of( array(), array(), array(), Errors::none() )->toArray()['cards'];
		self::assertIsArray( $cards );
		self::assertSame(
			array(
				Cards::SPECS    => 'Where specs come from',
				Cards::PRICING  => 'Builds',
				Cards::KITS     => 'New kits',
				'switches'      => 'Kit features',
				'graphics'      => 'Shoppers\' own graphics',
				'printing'      => 'Proofs, approval and printing',
				Cards::REQUESTS => 'Advanced: visitor requests',
			),
			array_column( $cards, 'label', 'id' )
		);
		self::assertSame( array_column( $cards, 'label', 'id' ), array_map( static fn( array $card ): string => $card['title'], Cards::all() ), 'the form with no script heads each card the same' );
		self::assertSame( array( 'mapping', 'order' ), $cards[0]['fields'] );
		self::assertSame( array( 'kits_said', 'switches_said', 'graphics_said', 'printing_said', 'requests_said' ), array( $cards[2]['summary'], $cards[3]['summary'], $cards[4]['summary'], $cards[5]['summary'], $cards[6]['summary'] ) );
		self::assertSame( array( 'switch_start_button', 'switch_swaps', 'switch_guide', 'switch_picks', 'switch_ratings', 'switch_board_view', 'switch_tricks', 'switch_view_graphic', 'switch_ar', 'switch_save_build', 'switch_build_link', 'switch_own_graphic' ), $cards[3]['fields'], 'the kits\' features\' card, shut, from 1.10.0 (D-2492)' );
		self::assertSame( array( 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin' ), $cards[4]['fields'], 'the graphics\' card, shut, from 1.9.0 (D-2112), with the free space to keep from 1.10.0 (D-2546)' );
		self::assertSame( array( 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals', 'graphic_refusals_own' ), $cards[5]['fields'], 'the printing\'s card, shut, from 1.10.0 (D-2200), with the plugin\'s own reasons under the field from 1.12.0 (#363)' );
	}

	// The walkthrough's D-5 (D-2820): from 1.10.0 a build with a shopper's graphic is ordered, so no card says it can't be.
	public function test_the_graphics_card_says_a_build_with_one_is_ordered_once_its_proof_is_confirmed(): void {
		$desc = array_column( Cards::all(), 'desc', 'title' )['Shoppers\' own graphics'];
		self::assertStringEndsWith( 'A build that holds a shopper\'s graphic goes to the cart once the shopper confirms its proof, and is printed once staff approve it.', $desc );
		self::assertStringNotContainsString( 'yet', $desc );
	}

	public function test_a_card_holds_its_terms_and_one_that_is_not_a_card_holds_none(): void {
		self::assertSame( array( 'rate', 'header' ), Cards::terms( Cards::REQUESTS ) );
		self::assertSame( array(), Cards::terms( Cards::SPECS ) );
		self::assertSame( array(), Cards::terms( 'colours' ) );
	}
}
