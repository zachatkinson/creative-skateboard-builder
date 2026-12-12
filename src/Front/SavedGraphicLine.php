<?php
/**
 * What a saved build says of its graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Service\GraphicsUntil;
use CreativeBranding\SkateboardBuilder\Service\GraphicUntil;
use CreativeBranding\SkateboardBuilder\Support\ShopDate;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use CreativeBranding\SkateboardBuilder\Words\KeptWords;
use DateTimeImmutable;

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
	 * @param GraphicUntil       $until When the shop deletes it.
	 * @param GraphicsUntil|null $each  The same for a page of graphics at once, or null to ask one at a time.
	 */
	public function __construct( private GraphicUntil $until, private ?GraphicsUntil $each = null ) {}

	/**
	 * Until when each of a page's graphics is kept, read together (the 1.10.0 audit's ALL-D-1, D-2978): what
	 * `GraphicUntil::of()` answers for each token, for `said()`.
	 *
	 * @since 1.10.0
	 *
	 * @param list<string> $tokens The graphics' tokens.
	 * @return array<string, DateTimeImmutable|false|null>
	 */
	public function read( array $tokens ): array {
		if ( null !== $this->each ) {
			return $this->each->of( $tokens );
		}
		$read = array();
		foreach ( $tokens as $token ) {
			$read[ $token ] = $this->until->of( $token );
		}
		return $read;
	}

	/**
	 * What My builds says beside a build with a graphic: until when it is kept; that it is gone; or, while an order not
	 * completed holds it, that the build has it.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedArt $art The build's graphic.
	 */
	public function row( SavedArt $art ): string {
		return self::said( $this->until->of( $art->token ) );
	}

	/**
	 * The same, of an answer already read: `read()`'s for a page of builds.
	 *
	 * @since 1.10.0
	 *
	 * @param DateTimeImmutable|false|null $until When it is to be deleted; null while an order holds it; false once gone.
	 */
	public static function said( DateTimeImmutable|false|null $until ): string {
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
		if ( null === $art ) {
			return '';
		}
		$until = $this->until->of( $art->token );
		return $until instanceof DateTimeImmutable ? self::day( $until ) : '';
	}

	/**
	 * Until a day, as the shop writes dates.
	 *
	 * @param DateTimeImmutable $until The moment.
	 */
	private static function day( DateTimeImmutable $until ): string {
		// As My builds dates the build beside it (D-2744).
		return KeptWords::until( ShopDate::of( $until ) );
	}
}
