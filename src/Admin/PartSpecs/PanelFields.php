<?php
/**
 * The part's panel's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Service\SpecWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The keys of the part's panel's fields, which `Inputs` makes each one's ID and posted name from. The panel, its
 * groups, its builder fields, the layer's save and the Catalogue check each wrote them (the 1.9.0 release audit's
 * COH-B2-6, D-2348). A class of its own, as those shipped in 1.8.0 (D-1612).
 *
 * @since 1.9.0
 */
final class PanelFields {

	/**
	 * The specs, one field each under it.
	 *
	 * @since 1.9.0
	 */
	public const string SPECS = 'specs';

	/**
	 * The size chart the part is read from.
	 *
	 * @since 1.9.0
	 */
	public const string TABLE = SpecWriter::TABLE;

	/**
	 * The layer image.
	 *
	 * @since 1.9.0
	 */
	public const string LAYER = 'layer';

	/**
	 * Not offered in the builder.
	 *
	 * @since 1.9.0
	 */
	public const string NOT_OFFERED = 'not_offered';

	/**
	 * The rank among its slot's parts.
	 *
	 * @since 1.9.0
	 */
	public const string RANK = 'rank';
}
