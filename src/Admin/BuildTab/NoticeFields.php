<?php
/**
 * The field a section's or a list's notice leads to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The field a notice of a card's section, or of a list, leads to (the cohesion review's C-92). A class of its own, as
 * 1.6.0's cards have no such constants (D-1351).
 *
 * @since 1.7.0
 */
final class NoticeFields {

	/**
	 * The rules' section: R1's switch.
	 */
	public const string RULES = 'r1_on';

	/**
	 * The Assembly section: whether it is chosen at the start.
	 */
	public const string ASSEMBLY = 'default_on';

	/**
	 * The Picture section: its layers.
	 */
	public const string PICTURE = 'layers';

	/**
	 * The Layout section, and the settings': the stage's side.
	 */
	public const string LAYOUT = 'stage_side';

	/**
	 * The risers' list, which a refused riser is summed up on.
	 */
	public const string RISERS = 'r3_risers';
}
