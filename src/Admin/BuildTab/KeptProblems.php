<?php
/**
 * The problems a refused save kept, read for the tab.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The problems a refused save kept (`KeptRefusal::take()`), read for the tab: by the document each section lists them
 * under, what was not saved by the ID of its field, and what the admin kit's form sums up. `BuildTab` read them itself
 * beside hooking and laying out the tab (the 1.13.0 release audit's ADM-6, D-3899).
 *
 * @since 1.13.0
 */
final class KeptProblems {

	/**
	 * The problems kept from the save, by the document they are in, as each section lists them; what was not saved, by
	 * the ID of the field or of the row it belongs to: the ID of the sentence that says why; and what was not saved for
	 * the admin kit's form, each with its sentence without the field's name (D-609).
	 *
	 * @since 1.13.0
	 *
	 * @param array<mixed> $problems The problems the save kept.
	 * @return array{array<string, list<array{error: string, field: string, text: string}>>, array<string, string>, list<array{field: string, text: string, said: string}>}
	 */
	public static function of( array $problems ): array {
		$errors = array();
		$kept   = array();
		$listed = array();
		foreach ( $problems as $problem ) {
			if ( is_array( $problem ) && is_string( $problem['document'] ?? null ) && is_string( $problem['field'] ?? null ) && is_string( $problem['error'] ?? null ) && is_string( $problem['text'] ?? null ) ) {
				$kept[]                           = array(
					'field' => $problem['field'],
					'text'  => $problem['text'],
					'said'  => is_string( $problem['said'] ?? null ) ? $problem['said'] : $problem['text'],
				);
				$errors[ $problem['field'] ]    ??= $problem['error'];
				$listed[ $problem['document'] ][] = array(
					'error' => $problem['error'],
					'field' => $problem['field'],
					'text'  => $problem['text'],
				);
			}
		}
		return array( $listed, $errors, $kept );
	}
}
