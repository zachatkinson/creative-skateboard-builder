<?php
/**
 * The layout document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\LayoutKeys;
use CreativeBranding\SkateboardBuilder\Service\SentFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The layout card's 1.1.0 choices become the layout document here; a later setting goes in the settings document
 * (D-354; S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class LayoutDocument {

	/**
	 * The layout document from the tab's fields (D-255): each choice sent as text, which the domain then holds to its
	 * choices. Show ready builds (1.1.0, #104) is a checkbox: one not ticked is not sent, and is off. It holds 1.1.0's
	 * keys alone: a later setting goes in the settings document (D-354).
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $sent The fields.
	 * @return array<string, mixed>
	 */
	public static function from( array $sent ): array {
		$document = array( 'schema_version' => 1 );
		foreach ( LayoutKeys::CHOICES as $key ) {
			if ( is_string( $sent[ $key ] ?? null ) ) {
				$document[ $key ] = SentFields::text( $sent, $key );
			}
		}
		$document[ LayoutKeys::SHOW_PRESETS ] = SentFields::on( $sent, LayoutKeys::SHOW_PRESETS );
		return $document;
	}
}
