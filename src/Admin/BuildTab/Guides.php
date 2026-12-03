<?php
/**
 * The Build tab's two guide cards, as the previous release reaches them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hands the previous release's calls to the two guide cards, `WidthGuideCard` and `WheelGuideCard`, which 1.7.0 split
 * it into (the cohesion review's C-93, D-1233). Each method is one call, kept because the previous release calls it
 * from outside the class (D-208, D-1271).
 *
 * @since 1.6.0
 * @api
 */
final class Guides {

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The Width guide section's fields, as `WidthGuideCard::groups()` draws them.
	 *
	 * @since 1.6.0
	 * @api The previous release calls it from outside the class (D-208, D-1271).
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, hidden?: bool, remove?: string}>
	 */
	public function width( array $document ): array {
		return ( new WidthGuideCard( $this->fields ) )->groups( $document );
	}

	/**
	 * The Wheel guide section's fields, as `WheelGuideCard::groups()` draws them.
	 *
	 * @since 1.6.0
	 * @api The previous release calls it from outside the class (D-208, D-1271).
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function wheels( array $document ): array {
		return ( new WheelGuideCard( $this->fields ) )->groups( $document );
	}

	/**
	 * The Width guide card, as `WidthGuideCard::form()` gives it.
	 *
	 * @since 1.6.0
	 * @api The previous release calls it from outside the class (D-208, D-1271).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<\CreativeBranding\SkateboardBuilder\Admin\Form\Field>, card: \CreativeBranding\SkateboardBuilder\Admin\Form\Card}
	 */
	public static function widthForm( array $settings ): array {
		return WidthGuideCard::form( $settings );
	}

	/**
	 * The Wheel guide card, as `WheelGuideCard::form()` gives it.
	 *
	 * @since 1.6.0
	 * @api The previous release calls it from outside the class (D-208, D-1271).
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @return array{fields: list<\CreativeBranding\SkateboardBuilder\Admin\Form\Field>, card: \CreativeBranding\SkateboardBuilder\Admin\Form\Card}
	 */
	public static function wheelsForm( array $settings ): array {
		return WheelGuideCard::form( $settings );
	}

	/**
	 * Whether the width guide's rows were typed over the builder's, as `WidthGuideCard::typedOver()` says.
	 *
	 * @since 1.6.0
	 * @api The previous release calls it from outside the class (D-208, D-1271).
	 *
	 * @param array<mixed> $sent The tab's fields.
	 */
	public static function typedOver( array $sent ): bool {
		return WidthGuideCard::typedOver( $sent );
	}
}
