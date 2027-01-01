<?php
/**
 * A build with a graphic placed, held out of the cart until the shopper confirms it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;

/**
 * Spec: The editor (A2): a build with a graphic placed is held out of the cart, with the reason in words, until the
 * shopper confirms it at the review, whichever form or route adds it; a build whose editor shows no graphic is added
 * (D-2156, from 1.10.0 D-2204).
 */
final class GraphicCartHoldTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\EditsAGraphic;

	// A3 lifts A2's cart hold (D-2156), and the held line goes with it (D-2258, D-2505): with a graphic placed, neither
	// the deck step's editor nor the review says the shop can't take the order.
	public function test_with_a_graphic_placed_no_page_says_the_build_is_held_out_of_the_cart(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		foreach ( array( 'deck', 'review' ) as $step ) {
			$link = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => $step ) );
			$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
			self::assertStringContainsString( 'deck' === $step ? 'cbuild-graphic__rights' : 'cbuild-proof__confirm', $html, "the {$step} step is drawn, with the graphic placed" );
			self::assertStringNotContainsString( 'cbuild-graphic__held', $html, "no held line in the editor on the {$step} step" );
			self::assertStringNotContainsString( 'cbuild-review__held', $html, "no held line at the review on the {$step} step" );
			self::assertStringNotContainsString( "can't take orders for your own graphic", html_entity_decode( $html, ENT_QUOTES ), "the {$step} step" );
		}
	}

	public function test_a_build_with_a_graphic_placed_is_held_out_of_the_cart_in_words_until_it_is_confirmed(): void {
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$answer = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertSame( 400, $answer->get_status() );
		self::assertSame( OrderRefusal::Unconfirmed->value, $answer->get_data()['code'] ?? null, 'refused for want of the boxes ticked' );
		self::assertStringContainsString( 'tick each box under it', html_entity_decode( (string) wp_json_encode( $answer->get_data() ), ENT_QUOTES ) );
		self::assertSame( array(), self::builds() );
		$this->service( ArtPlacing::class )->remove( $this->kit );
		$added = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		// From 1.13.0 the deck asks for artwork (#373, D-3808): with the graphic removed it is not held but refused for
		// want of one, and goes to the cart where the kit offers none.
		self::assertSame( 400, $added->get_status(), 'with the graphic removed it asks for artwork' );
		self::assertSame( ArtRequiredWords::complete(), $added->get_data()['message'] ?? null );
		$this->offer( false );
		self::assertSame(
			201,
			$this->store(
				array(
					'id'     => $this->kit,
					'cbuild' => array( 'picks' => $this->picks() ),
				)
			)->get_status(),
			'a kit that offers none adds it'
		);
		self::assertNull( $this->service( GraphicCheckout::class )->placed( $this->kit, $this->picks() ), 'a kit that offers none holds nothing' );
	}

	/**
	 * Each way a placed graphic stops being shown: the cart holds the build only while the editor would show it, with
	 * Remove graphic beside it (audit #3, spec review S1, D-2221). From 1.13.0 a deck that takes a graphic, in a kit
	 * that offers one, asks for artwork (#373, D-3808): there the build is not held but refused for want of one, and a
	 * plain deck is added.
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function unheld(): iterable {
		yield 'a deck that takes none' => array( 'plain deck' );
		yield 'the graphic deleted by the retention' => array( 'deleted' );
		yield 'a sign-in mid-build' => array( 'signed in' );
	}

	/**
	 * @dataProvider unheld
	 *
	 * @param string $how How the graphic stops being shown.
	 */
	public function test_a_build_whose_editor_shows_no_graphic_is_not_held_and_added_only_on_a_plain_deck( string $how ): void {
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$picks = $this->picks();
		if ( 'plain deck' === $how ) {
			$picks['deck'] = $this->deck( '8.5000' );
		} elseif ( 'deleted' === $how ) {
			$this->service( GraphicStore::class )->remove( self::TOKEN );
		} else {
			wp_set_current_user( self::factory()->user->create( array( 'user_email' => 'shopper+219@example.com' ) ) );
		}
		self::assertFalse( $this->editor( $picks['deck'] )['art']['shown'], 'the editor shows no graphic' );
		$added = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $picks ),
			)
		);
		if ( 'plain deck' === $how ) {
			self::assertSame( 201, $added->get_status(), $how );
			return;
		}
		self::assertSame( 400, $added->get_status(), $how );
		self::assertSame( ArtRequiredWords::complete(), $added->get_data()['message'] ?? null, 'refused for want of artwork, not held' );
	}

	public function test_the_shops_form_is_held_by_the_deck_it_posts(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$hooks = $this->service( GraphicCartHooks::class );
		$_POST = array( 'cbuild' => array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertFalse( $hooks->validate( true, $this->kit ), 'the deck it posts shows the graphic' );
		$_POST['cbuild']['picks']['deck'] = (string) $this->deck( '8.5000' );
		self::assertTrue( $hooks->validate( true, $this->kit ), 'a deck that takes none' );
		$_POST = array();
		self::assertTrue( $hooks->validate( true, $this->kit ), 'no picks, no deck to hold' );
	}

	// The release audit's COH-9 (D-2288): the Store API's line is read as `LineRoles::build()` reads it, and only where
	// its build is for this kit, as `CartHooks::validate()` checks; else the form is read, as `CartHooks` reads it.
	public function test_the_store_apis_line_holds_the_build_only_where_its_build_is_this_kits(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$hooks = $this->service( GraphicCartHooks::class );
		$_POST = array();
		$line  = static fn( int $kit, array $picks ): array => array(
			Options::CART_BUILD => ( new \CreativeBranding\SkateboardBuilder\Service\Build( 'b1', $kit, $picks, array_fill_keys( array_keys( $picks ), 1 ), false ) )->toArray(),
		);
		self::assertFalse( $hooks->validate( true, $this->kit, 1, 0, array(), $line( $this->kit, $this->picks() ) ), 'this kit\'s build, its deck showing the graphic' );
		self::assertTrue( $hooks->validate( true, $this->kit, 1, 0, array(), $line( $this->kit + 1000, $this->picks() ) ), 'another kit\'s build is not this one\'s' );
		$_POST = array( 'cbuild' => array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertFalse( $hooks->validate( true, $this->kit, 1, 0, array(), $line( $this->kit + 1000, $this->picks() ) ), 'and the form is read instead' );
		$_POST = array();
	}
}
