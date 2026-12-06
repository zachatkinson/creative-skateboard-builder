<?php
/**
 * The name of the Catalogue check's list of mixed packs.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The name `Findings::lists()` and `listed()` give the list of mixed packs whose faces fall back (D-1903). It is a
 * class of its own, not a constant of `Findings`, which 1.7.0 shipped (D-1351, D-2000).
 *
 * @since 1.8.0
 */
final class PackList {

	/**
	 * The list's name.
	 *
	 * @since 1.8.0
	 */
	public const string NAME = 'packs';
}
