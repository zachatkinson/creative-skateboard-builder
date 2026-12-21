<?php
/**
 * Who the board is for, as the deck step asks it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Who's this board for?" (#380, D-3803): an optional answer that changes what is open, never what exists. It travels
 * with the build's link as `cbuild[_for]`. Ask is Change's, from the bar: it asks the question again, with the picks
 * kept.
 *
 * @since 1.13.0
 */
enum BoardFor: string {

	/**
	 * The link's key.
	 *
	 * @since 1.13.0
	 */
	public const string KEY = '_for';

	case Skate = 'skate';
	case First = 'first';
	case Gift  = 'gift';
	case Skip  = 'skip';
	case Ask   = 'ask';

	/**
	 * The answer a link sends, or null where it sends none it can hold.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $sent The value sent.
	 */
	public static function read( mixed $sent ): ?self {
		return is_string( $sent ) ? self::tryFrom( $sent ) : null;
	}

	/**
	 * Whether the answer opens the sizing help: a first board, or a gift.
	 *
	 * @since 1.13.0
	 */
	public function helped(): bool {
		return self::First === $this || self::Gift === $this;
	}

	/**
	 * Whether it says who the board is for, so the build's line keeps it (#380, D-3891): not Skip or Ask.
	 *
	 * @since 1.13.0
	 */
	public function said(): bool {
		return self::Skip !== $this && self::Ask !== $this;
	}
}
