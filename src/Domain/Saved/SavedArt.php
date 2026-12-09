<?php
/**
 * The shopper's own graphic a saved build keeps.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Saved;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;

/**
 * The graphic placed on a saved build's deck, by its token, and where it was placed (Module A; Zach's answer to the
 * spec review's S6, D-2150). The token names the shopper's own graphic, which its route shows to its owner alone; the
 * placement is checked again on the deck whenever the build opens.
 *
 * @since 1.9.0
 */
final readonly class SavedArt {

	/**
	 * Where the picks document keeps it: no slot key, so a release before 1.9.0 reads the picks alone.
	 *
	 * @since 1.9.0
	 */
	public const string KEY = '_art';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $at    Its placement, as `Placement::written()` writes it.
	 */
	public function __construct( public string $token, public string $at ) {}

	/**
	 * From what `toArray()` gave, or null where it is not that: a graphic's token and a placement.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $kept What was kept.
	 */
	public static function fromArray( mixed $kept ): ?self {
		if ( ! is_array( $kept ) || ! is_string( $kept['token'] ?? null ) || ! GraphicToken::is( $kept['token'] ) ) {
			return null;
		}
		$at = Placement::read( $kept['at'] ?? null );
		return null === $at ? null : new self( $kept['token'], $at->written() );
	}

	/**
	 * As a plain array, as the picks document and the Undo copy keep it.
	 *
	 * @since 1.9.0
	 *
	 * @return array{token: string, at: string}
	 */
	public function toArray(): array {
		return array(
			'token' => $this->token,
			'at'    => $this->at,
		);
	}
}
