<?php
/**
 * The width guide from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Service\SentFields;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The width guide's section becomes the settings' width guide here (#114, D-350; S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class WidthGuideSection {

	/**
	 * The width guide from its section's fields (#114, D-350): whether it is shown, and the shop's own rows unless the
	 * plugin's are ticked. A row left empty is no row, and no rows at all is the plugin's, which are stored as none so
	 * they keep their translatable words. A field left empty in a row that has others is left out, so the domain names
	 * it as missing.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $sent      The section's fields.
	 * @param string       $separator The shop's decimal separator.
	 * @return array<string, mixed>
	 */
	public static function from( array $sent, string $separator ): array {
		$guide = array( 'shown' => SentFields::on( $sent, 'shown' ) );
		$rows  = array();
		// The plugin's rows ticked, any typed are not kept.
		foreach ( SentFields::on( $sent, 'plugins' ) ? array() : SentFields::map( $sent['rows'] ?? null ) as $row ) {
			$fields = SentFields::filled( SentFields::map( $row ), array( 'shoe', 'from', 'to' ) );
			if ( array() === $fields ) {
				continue;
			}
			foreach ( array( 'from', 'to' ) as $width ) {
				if ( isset( $fields[ $width ] ) ) {
					$fields[ $width ] = SentFields::measure( $fields[ $width ], Unit::Inch, $separator );
				}
			}
			$rows[] = $fields;
		}
		if ( array() !== $rows ) {
			$guide['rows'] = $rows;
		}
		return $guide;
	}
}
