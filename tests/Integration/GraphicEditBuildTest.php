<?php
/**
 * Edit build from the cart, for a build with the shopper's own graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;

/**
 * Cowork's 1.12.0 review, #384 (D-3842): the cart's Edit build carried nothing of the build's graphic, so the builder
 * showed the graphic placed last on any build of the kit, and Save changes put it on the edited build's deck. Two
 * builds of one kit, each with its own graphic: Edit build of the first opens with the first's, and Save changes with
 * nothing changed leaves each line's graphic as it was. A build whose graphic the shop no longer keeps says so.
 */
final class GraphicEditBuildTest extends CartTestCase {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** The first build's graphic. */
	private const FIRST = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	/** The second build's. */
	private const SECOND = 'dddddddddddddddddddddddddddddddd';

	public function set_up(): void {
		parent::set_up();
		$this->visitorOnTheKit( self::VISITOR );
		$owner = GraphicOwner::session( self::VISITOR )->key;
		$this->graphic( self::FIRST, $owner, 2550, 9600 );
		$this->graphic( self::SECOND, $owner, 2550, 9600 );
	}

	public function tear_down(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		parent::tear_down();
	}

	public function test_edit_build_opens_with_its_own_graphic_and_save_changes_keeps_each_builds(): void {
		$first  = $this->carted( self::FIRST, Frame::Fit );
		$second = $this->carted( self::SECOND, Frame::Fill );
		self::assertSame( array( $first => self::FIRST, $second => self::SECOND ), self::graphics(), 'each build its own graphic in the cart' );
		$placed = self::graphics( true );
		self::assertNotSame( $placed[ $first ], $placed[ $second ], 'Fit and Fill place the two apart' );
		$this->edit( $first );
		self::assertSame( self::FIRST, $this->service( PlacedArts::class )->of( $this->kit )['token'] ?? null, 'Edit build of the first opens with its graphic' );
		self::assertSame( $placed[ $first ], $this->service( PlacedArts::class )->of( $this->kit )['at'] ?? null, 'where the first build placed it' );
		$this->addBuild( array( 'replace' => $first, 'proof' => true, 'rights' => true ), 0, 'Save changes' );
		$after = array_values( self::graphics() );
		sort( $after );
		self::assertSame( array( self::FIRST, self::SECOND ), $after, 'Save changes keeps each build\'s graphic, two builds still' );
		// The 1.13.0 audit's TST-8: each graphic keeps its own build's placement too, so the edited build reopened with
		// the right token and the other build's placement (`CartBuildArts`) fails here.
		$kept = array_combine( array_values( self::graphics() ), array_values( self::graphics( true ) ) );
		self::assertSame(
			array(
				self::FIRST  => $placed[ $first ],
				self::SECOND => $placed[ $second ],
			),
			array( self::FIRST => $kept[ self::FIRST ] ?? null, self::SECOND => $kept[ self::SECOND ] ?? null ),
			'each graphic where its own build placed it'
		);
	}

	public function test_edit_build_of_a_build_with_no_graphic_opens_with_none(): void {
		$this->carted( self::FIRST, Frame::Fit );
		$this->service( ArtPlacing::class )->remove( $this->kit );
		// A build carted with none, as 1.12.0 took one: from 1.13.0 the kit's deck asks for artwork (#373, D-3808).
		$this->offer( false );
		$this->addBuild();
		$this->offer( true );
		$plain = '';
		foreach ( self::builds() as $line ) {
			if ( ! in_array( $line['build']->id, array_keys( self::graphics() ), true ) ) {
				$plain = $line['build']->id;
			}
		}
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::SECOND, Frame::Fit );
		$this->edit( $plain );
		self::assertNull( $this->service( PlacedArts::class )->of( $this->kit ), 'the build was added with none' );
	}

	public function test_edit_build_says_so_where_the_shop_no_longer_keeps_the_graphic(): void {
		$first = $this->carted( self::FIRST, Frame::Fit );
		$this->service( GraphicStore::class )->remove( self::FIRST );
		$shown = $this->edit( $first );
		self::assertSame( GraphicWords::gone(), $shown['view']['graphic']['gone'] ?? null, 'the graphic is gone, and the builder says so' );
	}

	public function test_a_link_without_the_carts_mark_keeps_what_the_shopper_placed_since(): void {
		$first = $this->carted( self::FIRST, Frame::Fit );
		$this->carted( self::SECOND, Frame::Fill );
		$this->edit( $first );
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::SECOND, Frame::Fit );
		// The next step's link, as the builder writes it from the page Edit build opened.
		$this->service( Builder::class )->show( $this->kit, BuildLink::read( $this->cartLink( $first )->at( 'trucks' )->query( $this->slots() ) ), home_url( '/' ) );
		self::assertSame( self::SECOND, $this->service( PlacedArts::class )->of( $this->kit )['token'] ?? null, 'a step after the first keeps the shopper\'s change' );
	}

	/**
	 * Place a graphic on the kit's deck and add the build, ticked, to the cart.
	 *
	 * @param string $token Its token.
	 * @param Frame  $frame How it is placed.
	 * @return string The build's identifier in the cart.
	 */
	private function carted( string $token, Frame $frame ): string {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], $token, $frame );
		$before = array_keys( self::graphics() );
		$this->addBuild( array( 'proof' => true, 'rights' => true ) );
		$added = array_values( array_diff( array_keys( self::graphics() ), $before ) );
		self::assertCount( 1, $added, 'one build added' );
		return $added[0];
	}

	/**
	 * Open the builder at the cart's Edit build link of a build.
	 *
	 * @param string $build The build's identifier in the cart.
	 * @return array<string, mixed>
	 */
	private function edit( string $build ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, $this->cartLink( $build ), home_url( '/' ) );
		self::assertNotNull( $shown );
		return $shown;
	}

	/**
	 * The link the cart's Edit build gives a build, read as the builder reads its address.
	 *
	 * @param string $build The build's identifier in the cart.
	 */
	private function cartLink( string $build ): BuildLink {
		foreach ( self::builds() as $line ) {
			if ( $build !== $line['build']->id ) {
				continue;
			}
			$data = apply_filters( 'woocommerce_get_item_data', array(), WC()->cart->get_cart()[ $line['key'] ] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
			foreach ( $data as $entry ) {
				if ( 1 === preg_match( '#href="([^"]+)"#', (string) ( $entry['display'] ?? '' ), $found ) ) {
					parse_str( (string) wp_parse_url( html_entity_decode( $found[1] ), PHP_URL_QUERY ), $query );
					self::assertSame( State::REVIEW, $query['cbuild']['step'] ?? null, 'Edit build opens the review' );
					return BuildLink::read( $query['cbuild'] );
				}
			}
		}
		self::fail( 'No Edit build link for ' . $build . '.' );
	}

	/**
	 * The kit's slots, as a link's query is written for them.
	 */
	private function slots(): Slots {
		$kit = $this->service( Kits::class )->kit( $this->kit );
		self::assertNotNull( $kit );
		return $kit->slots;
	}

	/**
	 * Each build in the cart with a graphic, by its identifier, and its deck line's graphic, or where it is placed.
	 *
	 * @param bool $at Whether its placement is wanted, not its token.
	 * @return array<string, string>
	 */
	private static function graphics( bool $at = false ): array {
		$cart = WC()->cart->get_cart();
		$out  = array();
		foreach ( self::builds() as $line ) {
			foreach ( $cart[ $line['key'] ][ Options::CART_CHILDREN ] ?? array() as $child ) {
				$token = $cart[ $child ][ GraphicLineKeys::CART ][ $at ? 'at' : 'token' ] ?? null;
				if ( is_string( $token ) ) {
					$out[ $line['build']->id ] = $token;
				}
			}
		}
		return $out;
	}
}
