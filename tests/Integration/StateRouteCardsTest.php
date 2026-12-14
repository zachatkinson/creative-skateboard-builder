<?php
/**
 * The part cards the state route answers with.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;

/**
 * Spec, Extending: a part another plugin or the shop rules out is taken from the route, a plugin's own prices give
 * each shopper their own card, and a card has the rating the shop shows unless the kit's switches take it away.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteCardsTest extends StateRouteCase {

	public function test_a_plugin_that_rules_a_part_out_takes_it_from_the_route(): void {
		$query = array(
			'picks' => array( 'deck' => $this->parts['deck 8.5'] ),
			'step'  => 'trucks',
		);
		$with  = $this->answer( $query );
		self::assertSame( array( $this->parts['truck 149'] ), array_column( $with['options'], 'id' ) );
		self::assertSame( $this->parts['truck 149'], $with['steps'][1]['recommended'] );

		$out   = $this->parts['truck 149'];
		$asked = array();
		add_filter(
			'cbuild_part_available',
			static function ( bool $available, int $id, $product ) use ( $out, &$asked ): bool {
				$asked[ $id ] = $product instanceof \WC_Product && $id === $product->get_id();
				return $out === $id ? false : $available;
			},
			10,
			3
		);

		// A slot's parts are kept for an hour (D-116), so a plugin whose answer changes says so.
		self::assertSame( $with, $this->answer( $query ) );
		self::assertSame( array(), $asked );
		do_action( 'cbuild_parts_changed' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The plugin's own prefix.

		$without = $this->answer( $query );
		self::assertSame( array(), $without['options'] );
		self::assertNull( $without['steps'][1]['recommended'] );
		self::assertSame( 0, $without['steps'][1]['offered'] );
		self::assertSame( array( $this->parts['truck 139'] ), array_column( $without['hidden'], 'id' ), 'The other trucks are still the slot\'s.' );
		self::assertSame( array( $this->parts['deck 8.0'], $this->parts['deck 8.5'] ), array_column( $this->answer()['options'], 'id' ) );
		self::assertTrue( $asked[ $out ], 'Asked with the part\'s ID and its product.' );

		// Picked all the same, it is refused as any product that is not the slot's.
		$picked = $this->answer( array( 'picks' => array( 'trucks' => $out ) ) );
		self::assertSame( 'part_not_in_slot', $picked['refused'][0]['code'] );
	}

	// Issue #116: a part ticked Not offered in the builder leaves the route as a plugin's false does, and a link or a
	// saved build that names it is refused as any part that is not the slot's.
	public function test_a_part_the_shop_keeps_out_is_taken_from_the_route_and_refused_when_picked(): void {
		$query = array(
			'picks' => array( 'deck' => $this->parts['deck 8.5'] ),
			'step'  => 'trucks',
		);
		$out   = $this->parts['truck 149'];
		self::assertSame( array( $out ), array_column( $this->answer( $query )['options'], 'id' ) );

		$truck = wc_get_product( $out );
		$truck->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$truck->save();
		do_action( 'cbuild_parts_changed', array( $out ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The plugin's own prefix.

		self::assertSame( array(), $this->answer( $query )['options'], 'kept out of the slot' );
		$picked = $this->answer( array( 'picks' => array( 'deck' => $this->parts['deck 8.5'], 'trucks' => $out ) ) );
		self::assertSame( 'part_not_in_slot', $picked['refused'][0]['code'], 'and refused when a link names it' );
	}

	public function test_a_plugin_that_prices_some_shoppers_apart_says_so_and_each_gets_their_own_card(): void {
		$deck  = $this->parts['deck 8.0'];
		$price = fn(): string => $this->answer()['options'][0]['card']['price'];
		self::assertSame( '$60.00', $price() );

		// A dealer's price, from a plugin that says nothing of it to the builder: the card kept is the one shown.
		$dealer  = false;
		$cheaper = static function ( $amount, $product ) use ( &$dealer, $deck ) {
			return $dealer && $deck === $product->get_id() ? '45' : $amount;
		};
		add_filter( 'woocommerce_product_get_price', $cheaper, 10, 2 );
		$dealer = true;
		self::assertSame( '$60.00', $price(), 'Kept: nothing told the builder this shopper is priced apart.' );

		// The plugin adds what tells its shoppers apart, and each kind has a card of its own.
		add_filter(
			'cbuild_price_context',
			static function ( array $context ) use ( &$dealer ): array {
				$context[] = $dealer ? 'dealer' : 'retail';
				return $context;
			}
		);
		self::assertSame( '$45.00', $price() );
		$dealer = false;
		self::assertSame( '$60.00', $price() );
		$dealer = true;
		self::assertSame( '$45.00', $price() );
	}

	/**
	 * #137 (D-392): a part's card has its star rating and review count from WooCommerce's product API, which Creative
	 * Reviews keeps right for its reviews, so it shows with that plugin or without it. None where the shop shows no
	 * ratings (`wc_review_ratings_enabled()`, includes/wc-conditional-functions.php:531) or the part has no reviews. A
	 * new review moves it, kept card and all, and a variation has its product's.
	 */
	public function test_a_card_has_the_rating_the_shop_shows_and_none_where_it_shows_none(): void {
		$options = array( 'woocommerce_enable_reviews', 'woocommerce_enable_review_rating' );
		$was     = array_map( 'get_option', array_combine( $options, $options ) );
		update_option( 'woocommerce_enable_reviews', 'yes' );
		update_option( 'woocommerce_enable_review_rating', 'yes' );
		$whole     = $this->whole();
		$this->kit = $whole['kit'];
		self::review( $this->parts['truck 139'], 5, 1 );
		self::review( $this->parts['truck 139'], 4, 2 );
		$trucks = function (): array {
			$cards  = array();
			$answer = $this->answer(
				array(
					'picks' => array( 'deck' => $this->parts['deck 8.0'] ),
					'step'  => 'trucks',
				)
			);
			// The 149s do not fit the 8.0 deck, and are listed as hidden, with their cards.
			foreach ( array_merge( $answer['options'], $answer['hidden'] ) as $option ) {
				$cards[ $option['id'] ] = $option['card']['rating'];
			}
			return $cards;
		};
		self::assertSame(
			array(
				'average' => 4.5,
				'count'   => 2,
				'text'    => '4.5 out of 5, 2 reviews',
			),
			$trucks()[ $this->parts['truck 139'] ]
		);
		self::assertNull( $trucks()[ $this->parts['truck 149'] ], 'a part with no reviews' );

		// The shop's ratings off, then its reviews: none, though the card is kept.
		update_option( 'woocommerce_enable_review_rating', 'no' );
		self::assertNull( $trucks()[ $this->parts['truck 139'] ], 'ratings off' );
		update_option( 'woocommerce_enable_review_rating', 'yes' );
		update_option( 'woocommerce_enable_reviews', 'no' );
		self::assertNull( $trucks()[ $this->parts['truck 139'] ], 'reviews off' );
		update_option( 'woocommerce_enable_reviews', 'yes' );

		// A third review: the kept card is read again with the product it was saved with.
		self::review( $this->parts['truck 139'], 3, 3 );
		self::assertSame( '4 out of 5, 3 reviews', $trucks()[ $this->parts['truck 139'] ]['text'] ?? null );

		// A deck sold in widths: reviewed as one product, each width has its rating.
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Reviewed widths' );
		$parent->set_status( 'publish' );
		$parent->save();
		wp_set_object_terms( $parent->get_id(), array( $this->categories['deck'] ), 'product_cat' );
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_status( 'publish' );
		$variation->set_regular_price( '65' );
		$variation->set_attributes( array( 'width' => '8.0000' ) );
		$variation->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.0000' ) );
		$variation->save();
		$this->service( SpecIndexer::class )->index( $variation->get_id() );
		self::review( $parent->get_id(), 4, 4 );
		$decks = array();
		foreach ( $this->answer( array( 'width' => '8in' ) )['shelf']['looks'] as $look ) {
			$decks[ $look['part']['id'] ] = $look['part']['card']['rating'];
		}
		self::assertSame( '4 out of 5, 1 review', $decks[ $variation->get_id() ]['text'] ?? null, 'its product\'s' );

		foreach ( $was as $option => $value ) {
			update_option( $option, $value );
		}
	}

	/**
	 * D-409, wired to #137's cards: the kit's Ready-build picks on cards and Ratings on cards. Picks off, no card says
	 * "Picked for"; ratings off, or WooCommerce's star ratings off, no card has a star or a score. Each is its own: one
	 * off leaves the other. A kit saved before 1.2.0, or with 1.2.0's settings and none of the keys, shows both. The
	 * view says so for the page and the state route alike, so the card's line is hidden, not drawn empty.
	 */
	public function test_the_kits_switches_take_the_cards_picks_and_ratings_away_and_a_kit_without_them_shows_both(): void {
		$options = array( 'woocommerce_enable_reviews', 'woocommerce_enable_review_rating' );
		$was     = array_map( 'get_option', array_combine( $options, $options ) );
		update_option( 'woocommerce_enable_reviews', 'yes' );
		update_option( 'woocommerce_enable_review_rating', 'yes' );
		self::review( $this->parts['truck 139'], 5, 1 );
		self::review( $this->parts['truck 139'], 4, 2 );
		$card = function ( ?array $settings ): array {
			$whole     = $this->whole(
				null,
				static fn( array $picks ): array => array(
					array(
						'name'  => 'Street',
						'picks' => $picks,
					),
				),
				$settings
			);
			$this->kit = $whole['kit'];
			$answer    = $this->answer(
				array(
					'cbuild' => array(
						'deck' => (string) $whole['picks']['deck'],
						'step' => 'trucks',
					),
				)
			);
			$card = array_column( $answer['view']['step']['options'], null, 'id' )[ $this->parts['truck 139'] ];
			return array(
				'picks'  => array( $card['pickedFor'], $card['hasPickedFor'] ),
				'rating' => array( $card['score'], $card['rated'], $card['hasRating'] ),
			);
		};
		$picks  = array( 'Picked for Street', true );
		$rating = array( '4.5 (2)', '4.5 out of 5, 2 reviews', true );
		$none   = array( '', '', false );
		foreach ( array(
			'a kit saved before 1.2.0'               => null,
			'1.2.0\'s settings, none of the keys'    => array(
				'schema_version' => 1,
				'start_button'   => true,
			),
			'each said on'                           => array(
				'schema_version' => 1,
				'picks'          => true,
				'ratings'        => true,
			),
		) as $case => $settings ) {
			self::assertSame(
				array(
					'picks'  => $picks,
					'rating' => $rating,
				),
				$card( $settings ),
				$case
			);
		}
		self::assertSame(
			array(
				'picks'  => array( '', false ),
				'rating' => $rating,
			),
			$card(
				array(
					'schema_version' => 1,
					'picks'          => false,
				)
			),
			'picks off: no line, and the rating stays'
		);
		self::assertSame(
			array(
				'picks'  => $picks,
				'rating' => $none,
			),
			$card(
				array(
					'schema_version' => 1,
					'ratings'        => false,
				)
			),
			'ratings off: no star or score, and the picks stay'
		);
		update_option( 'woocommerce_enable_review_rating', 'no' );
		self::assertSame(
			array(
				'picks'  => $picks,
				'rating' => $none,
			),
			$card( null ),
			'the kit\'s on, WooCommerce\'s star ratings off'
		);

		foreach ( $was as $option => $value ) {
			update_option( $option, $value );
		}
	}
}
