<?php
/**
 * The labels of the Build tab cards' controls.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The labels of the Build tab cards' controls, each said once for the tab, the admin kit and a save's notices (the
 * cohesion review's C-88, D-1226). A class of its own, as 1.6.0's cards have no such methods (D-1351). The Layout and
 * Assembly cards' labels and the guides' are where 1.6.0 or their new classes keep them.
 *
 * @since 1.7.0
 */
final class ControlLabels {

	/**
	 * A slot field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function slot( string $key ): string {
		return match ( $key ) {
			'key' => __( 'Kind of part', 'creative-skateboard-builder' ),
			'label' => __( 'Label', 'creative-skateboard-builder' ),
			'question' => __( 'Question', 'creative-skateboard-builder' ),
			'help' => __( 'Help text', 'creative-skateboard-builder' ),
			'required' => __( 'A build must have one', 'creative-skateboard-builder' ),
			'units' => __( 'Units per build', 'creative-skateboard-builder' ),
			'default' => __( 'Default part', 'creative-skateboard-builder' ),
			'sources.categories' => __( 'Categories', 'creative-skateboard-builder' ),
			'sources.brands' => __( 'Brands', 'creative-skateboard-builder' ),
			'sources.products' => __( 'Products', 'creative-skateboard-builder' ),
			default => __( 'Attribute values', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * A rule setting's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function rule( string $key ): string {
		return match ( $key ) {
			'range_tolerance' => __( 'Allowed outside the maker\'s deck range', 'creative-skateboard-builder' ),
			'axle_fit' => __( 'With no range: the axle fits within', 'creative-skateboard-builder' ),
			'axle_warn' => __( 'With no range: the axle warns within', 'creative-skateboard-builder' ),
			'limits.low' => __( 'Largest wheel on a low truck', 'creative-skateboard-builder' ),
			'limits.mid' => __( 'Largest wheel on a mid truck', 'creative-skateboard-builder' ),
			'limits.high' => __( 'Largest wheel on a high truck', 'creative-skateboard-builder' ),
			'over' => __( 'For a wheel over the limit by up to', 'creative-skateboard-builder' ),
			'riser' => __( 'The riser to suggest', 'creative-skateboard-builder' ),
			default => __( 'Check the sheet\'s length as well as its width', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * A preset field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function preset( string $key ): string {
		return match ( $key ) {
			'name' => __( 'Name', 'creative-skateboard-builder' ),
			'description' => __( 'Description', 'creative-skateboard-builder' ),
			'photo' => __( 'Photo', 'creative-skateboard-builder' ),
			default => __( 'Show ready builds', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * A picture field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function picture( string $key ): string {
		return match ( $key ) {
			'layers' => __( 'Layers, from the bottom', 'creative-skateboard-builder' ),
			default => __( 'Wheelbase where a deck gives none', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function page(): string {
		return __( 'Builder page', 'creative-skateboard-builder' );
	}
}
