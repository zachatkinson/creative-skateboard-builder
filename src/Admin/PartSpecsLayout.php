<?php
/**
 * The Part specs panel's layout, as 1.6.0 named it, kept empty.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Part specs panel's look as 1.6.0's PartSpecsPanel read it: the styles are assets/src/inline/admin-part-specs.css
 * (D-1313) and the pairs `SpecsForm::PAIRS` (the cohesion review's C-37). Neither 1.9.0's code nor this release's
 * reads the class (`tests/Fixtures/previous-release/reaches.json`), so 1.10.0 removes both constants, but 1.9.0's
 * container lists it (`services.json`), so the class stays, empty, for the update checks (D-2582). It has no moved
 * class to alias. It goes in 1.11.0 only if the previous release's services list no longer names it.
 *
 * @since 1.6.0
 * @deprecated 1.7.0
 */
final class PartSpecsLayout {
}
