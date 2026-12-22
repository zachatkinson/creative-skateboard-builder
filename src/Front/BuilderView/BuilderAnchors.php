<?php
/**
 * The builder's ids that its links and names point at.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The ids the templates print and the views point at, written once (the 1.13.0 whole read's F5-23): the editor and the
 * search, which links go to, and the two titles that name the stage (F7-11, D-3970). A class of its own, as the views
 * that shipped before it gain no constant (D-1351).
 *
 * @since 1.13.0
 */
final class BuilderAnchors {

	/**
	 * The shopper's own graphic's editor.
	 *
	 * @since 1.13.0
	 */
	public const string GRAPHIC = 'cbuild-graphic';

	/**
	 * The editor's title.
	 *
	 * @since 1.13.0
	 */
	public const string GRAPHIC_HEADING = 'cbuild-graphic-heading';

	/**
	 * The picture's title.
	 *
	 * @since 1.13.0
	 */
	public const string PICTURE_HEADING = 'cbuild-picture-heading';

	/**
	 * The step's search field.
	 *
	 * @since 1.13.0
	 */
	public const string SEARCH = 'cbuild-search';
}
