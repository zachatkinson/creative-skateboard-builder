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
 * with the visit's own links as `cbuild[_for]`, never with a shared one (D-4010). Ask is Change's, from the bar: it asks the question again, with the picks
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
	 * The answer the build's lines keep (#380, D-3891), or empty: only one that says who the board is for, never Skip
	 * or Ask, nor anything it can't hold.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $sent The value sent.
	 */
	public static function kept( mixed $sent ): string {
		$answer = self::read( $sent );
		return in_array( $answer, array( self::Skate, self::First, self::Gift ), true ) ? $answer->value : '';
	}
}
