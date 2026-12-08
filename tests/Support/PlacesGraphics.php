<?php
/**
 * What the editor's tests share: the kit's switch, a deck that takes a graphic, and a graphic's record.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use DateTimeImmutable;
use DateTimeZone;
use WC_Product_Simple;

/**
 * For a CartTestCase: its kit and parts.
 */
trait PlacesGraphics {

	/**
	 * Start a count that must stay inside one rate-limit window clear of the window's turn (#271).
	 *
	 * The limits count by the real Clock's minute, and a count that crosses a turn starts again past it, so a test that
	 * fills a window and checks the one past it is refused waits, here, for the next window when fewer than `$needed`
	 * seconds of this one are left. It waits at most that long.
	 *
	 * @param int $needed The seconds the count takes, with room to spare.
	 */
	protected function inOneWindow( int $needed = 15 ): void {
		$now  = $this->service( Clock::class )->now()->getTimestamp();
		$left = RateLimit::WINDOW - $now % RateLimit::WINDOW;
		if ( $left < $needed ) {
			usleep( $left * 1000000 + 100000 );
		}
	}


	/**
	 * Turn the kit's Your own graphic switch on or off.
	 *
	 * @param bool $on Whether it is on.
	 */
	protected function offer( bool $on ): void {
		$kit = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		$settings                = json_decode( (string) $kit->get_meta( Options::META_KIT_SETTINGS ), true );
		$settings                = is_array( $settings ) ? $settings : array( 'schema_version' => 1 );
		$settings['own_graphic'] = $on;
		$kit->update_meta_data( Options::META_KIT_SETTINGS, (string) wp_json_encode( $settings ) );
		$kit->save();
	}

	/**
	 * Tick a deck's Takes your own graphic.
	 *
	 * @param int $deck The deck.
	 */
	protected function takes( int $deck ): void {
		$product = wc_get_product( $deck );
		self::assertNotFalse( $product );
		$product->update_meta_data( GraphicKeys::DECK, 'yes' );
		$product->save();
	}

	/**
	 * Another deck in the kit's deck step.
	 *
	 * @param string $width Its width, in inches.
	 */
	protected function deck( string $width ): int {
		$deck = wc_get_product( $this->parts['deck'] );
		self::assertNotFalse( $deck );
		$product = new WC_Product_Simple();
		$product->set_name( 'Another deck' );
		$product->set_status( 'publish' );
		$product->set_regular_price( '70' );
		$product->update_meta_data( Options::META_SPECS, array( 'deck_width' => $width, 'deck_length' => '31.5000', 'hole_pattern' => 'new_school' ) );
		$product->set_category_ids( $deck->get_category_ids() );
		$product->save();
		$this->service( SpecIndexer::class )->index( $product->get_id() );
		return $product->get_id();
	}

	/**
	 * Keep a graphic's record.
	 *
	 * @param string $token  Its token.
	 * @param string $owner  Its owner's key.
	 * @param int    $width  Its width in pixels.
	 * @param int    $height Its height in pixels.
	 */
	protected function graphic( string $token, string $owner, int $width, int $height ): void {
		$this->service( GraphicStore::class )->add( new Graphic( $token, $owner, GraphicType::Png, $width, $height, 1000, new DateTimeImmutable( '2026-12-06 12:00:00', new DateTimeZone( 'UTC' ) ), 0 ) );
	}
}
