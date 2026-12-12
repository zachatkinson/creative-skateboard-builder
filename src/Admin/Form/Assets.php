<?php
/**
 * `KitAssets`, under the name 1.5.0 gave it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * 1.6.0's screens loaded the admin kit by this name; the code has been KitAssets since 1.7.0 (C-61), and this name is
 * that class, with every public member it had here, each taking what it took. No code of this release or of 1.9.0
 * reaches it (`tests/Fixtures/previous-release/reaches.json`), but 1.9.0's container lists it (`services.json`), so the
 * update checks, PreviousContainerTest and `tools/upgrade/graph.php`, build it from this release's files, as they built
 * `Order\EmailHooks` (D-1613). It goes in 1.11.0, once the previous release's services list leaves out a name that only
 * aliases a class (D-2581).
 */
class_alias( KitAssets::class, __NAMESPACE__ . '\\Assets' );
