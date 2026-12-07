<?php
/**
 * The Part specs panel's specs as sent, and the refusals kept for their fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `SpecWriter` is given of the fields sent, and what of its problems is kept for each field (D-621).
 *
 * @since 1.9.0 Until 1.8.0, SpecsSave::store() read both beside the product (TEST-1, D-2141).
 */
final class SpecsSent {

	/**
	 * The specs typed, by spec key: each spec the sheet knows that was sent as text, sanitised. Anything else sent is
	 * not read.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $sent The fields, by spec key, unslashed, or null.
	 * @return array<string, string>
	 */
	public static function typed( mixed $sent ): array {
		$typed = array();
		foreach ( SpecSheet::specs() as $key ) {
			if ( is_array( $sent ) && isset( $sent[ $key ] ) && is_string( $sent[ $key ] ) ) {
				$typed[ $key ] = sanitize_text_field( $sent[ $key ] );
			}
		}
		return $typed;
	}

	/**
	 * Each field's first refusal, kept for the field it is on, as the kit shows it there when the panel is next drawn
	 * (D-621): the table's is the chart field's.
	 *
	 * @since 1.9.0
	 *
	 * @param list<array{key: string, code: string, text: string}> $problems What `SpecWriter` found wrong.
	 * @return array<string, string>
	 */
	public static function refused( array $problems ): array {
		$refused = array();
		foreach ( $problems as $problem ) {
			$refused[ SpecWriter::TABLE === $problem['key'] ? Chart::KEY : $problem['key'] ] ??= ProblemWords::of( $problem['key'], $problem['code'], $problem['text'] );
		}
		return $refused;
	}
}
