<?php
/**
 * Who the board is for, as the deck step asked it until 1.14.0.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Who's this board for?" (#380, D-3803) was an optional answer that changed what was open, never what existed. From
 * 1.14.0 the deck step starts on the width alone and nothing asks it (#420, D-4124): no link carries `cbuild[_for]` and
 * nothing reads it. What is left is how an order placed on 1.13.0 says its answer, which the personal data export
 * words (`Order\BoardForSaid`). What only 1.13.0's code reached in the request that replaces the files (D-208), the
 * link's key and the lines' kept answer, went in 1.15.0.
 *
 * @since 1.13.0
 */
enum BoardFor: string {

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
}
