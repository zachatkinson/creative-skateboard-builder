<?php
/**
 * What the Store API's check of a kit's line raises.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Service\CartRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The error `HeldSentences::refusal()` gives a kit's line to raise (D-2012): its code, its message and its problems.
 *
 * @since 1.8.0
 */
final readonly class HeldRefusal {

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param CartRefusal                                             $code     `BuildRefused` or `BuildIncomplete`.
	 * @param string                                                  $message  Every sentence, one after another.
	 * @param list<array{code: string, slot: string, part: int|null}> $problems Each refused build's problems.
	 */
	public function __construct( public CartRefusal $code, public string $message, public array $problems ) {}
}
