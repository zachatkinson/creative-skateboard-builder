<?php
/**
 * The names shoppers' graphics are stored under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post type, its meta key, the session's key and the folder (spec: Your own graphic, Storage). In a class of its
 * own, not `Options`, which the previous release ships (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.9.0
 */
final class GraphicKeys {

	/**
	 * The private post type each upload is recorded as: its token is the post's name, its owner the title, its user
	 * the author and its upload the post's date (D-2101).
	 *
	 * @since 1.9.0
	 */
	public const POST_TYPE = 'cbuild_graphic';

	/**
	 * The post's meta: the type, the pixels, the bytes and the order that holds it.
	 *
	 * @since 1.9.0
	 */
	public const META = '_cbuild_graphic';

	/**
	 * A deck product's Part spec "Takes your own graphic": `yes` where ticked, left out where not (D-2111).
	 *
	 * @since 1.9.0
	 */
	public const DECK = '_cbuild_takes_graphic';

	/**
	 * The shop's settings for shoppers' graphics in `cbuild_settings`, as `Domain\Graphic\GraphicSettings` reads them
	 * (D-2112), and from 1.10.0 as `Domain\Graphic\PrintSettings` reads their printing's (D-2200).
	 *
	 * @since 1.9.0
	 * @since 1.10.0 With the printing's seven.
	 */
	public const SETTINGS = array( 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_print_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_colour', 'graphic_print_bleed', 'graphic_refusals' );

	/**
	 * The shop session's key for a guest's private token.
	 *
	 * @since 1.9.0
	 */
	public const SESSION = 'cbuild_graphic_owner';

	/**
	 * The session's key for where the shopper placed a graphic on each kit's deck (spec: The editor (A2)): kit ID to
	 * the graphic's token and its placement.
	 *
	 * @since 1.9.0
	 */
	public const PLACED = 'cbuild_placed_art';

	/**
	 * The folder in the plugin's own uploads folder (`Options::UPLOADS_FOLDER`).
	 *
	 * @since 1.9.0
	 */
	public const FOLDER = 'graphics';
}
