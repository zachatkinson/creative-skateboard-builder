<?php
/**
 * A failure as the log says it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A failure is logged by its class and code alone, never its message, which may quote what a plugin or a shopper put
 * in it (D-2276, D-2030): one home for that context, which the services and the hooks ask (the whole service read's
 * W1-14, D-3928). In Service, as Service may not read `Support`.
 *
 * @since 1.13.0
 */
final class ThrownContext {

	/**
	 * The log's context of a failure.
	 *
	 * @since 1.13.0
	 *
	 * @param Throwable $failed The failure.
	 * @return array{class: class-string<Throwable>, code: int|string}
	 */
	public static function of( Throwable $failed ): array {
		return array(
			'class' => $failed::class,
			'code'  => $failed->getCode(),
		);
	}
}
