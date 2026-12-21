<?php
/**
 * What a build ability answers: the state route's answer, cut to its schema's keys.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Abilities;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build ability keeps of the state route's answer the keys its output schema requires, read from the schema, so the
 * keys are written once (the 1.13.0 whole read's W6-9, D-3920). A new class, as `BuildAbility` shipped and its
 * subclasses may be loaded beside the previous release's copy of it (D-1351, D-1352).
 *
 * @since 1.13.0
 */
final class RequiredKeys {

	/**
	 * The answer cut to the keys the schema requires, or the refusal as it is.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed>|WP_Error $answer The state route's answer, or why there is none.
	 * @param array<string, mixed>          $schema The ability's output schema.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function of( array|WP_Error $answer, array $schema ): array|WP_Error {
		return $answer instanceof WP_Error ? $answer : array_intersect_key( $answer, array_flip( Cast::strings( $schema['required'] ?? null ) ) );
	}
}
