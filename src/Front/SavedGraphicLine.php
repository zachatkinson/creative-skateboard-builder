<?php
/**
 * What a saved build says of its graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Service\GraphicUntil;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use CreativeBranding\SkateboardBuilder\Words\KeptWords;
use DateTimeImmutable;
use WC_DateTime;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Until when the shop keeps a saved build's graphic, as the build is saved and beside it in My builds, or that it is
 * gone (#299, D-2738). The day as My builds dates the build: WooCommerce's date format, in the site's time zone.
 *
 * @since 1.10.0
 */
final class SavedGraphicLine {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicUntil $until When the shop deletes it.
	 */
	public function __construct( private GraphicUntil $until ) {}

	/**
	 * What My builds says beside a build with a graphic: until when it is kept; that it is gone; or, while an order not
	 * completed holds it, that the build has it.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedArt $art The build's graphic.
	 */
	public function row( SavedArt $art ): string {
		$until = $this->until->of( $art->token );
		if ( false === $until ) {
			return KeptWords::gone();
		}
		return null === $until ? GraphicWords::saved() : self::day( $until );
	}

	/**
	 * What saving the build says of its graphic: until when it is kept, or nothing.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedArt|null $art The build's graphic, or none.
	 */
	public function saving( ?SavedArt $art ): string {
		$until = null === $art ? false : $this->until->of( $art->token );
		return $until instanceof DateTimeImmutable ? self::day( $until ) : '';
	}

	/**
	 * Until a day, as the shop writes dates.
	 *
	 * @param DateTimeImmutable $until The moment.
	 */
	private static function day( DateTimeImmutable $until ): string {
		// As My builds dates the build beside it: WooCommerce's date format, in the site's time zone.
		$day = new WC_DateTime( '@' . $until->getTimestamp() );
		$day->setTimezone( wp_timezone() );
		return KeptWords::until( wc_format_datetime( $day ) );
	}
}
