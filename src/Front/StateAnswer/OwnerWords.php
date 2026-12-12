<?php
/**
 * `Words\OwnerWords`, under the name 1.7.0 gave it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Words\OwnerWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The owner's words have been `Words\OwnerWords` since 1.8.0 (COH-13, D-2055), and this name is that class, with every
 * public member it had here, each taking what it took. No code of this release or of 1.9.0 reaches it
 * (`tests/Fixtures/previous-release/reaches.json`), but 1.9.0's container lists it (`services.json`), so the update
 * checks, PreviousContainerTest and `tools/upgrade/graph.php`, build it from this release's files, as they built
 * `Order\EmailHooks` (D-1613). It goes in 1.11.0, once the previous release's services list leaves out a name that only
 * aliases a class (D-2581).
 */
class_alias( Moved::class, __NAMESPACE__ . '\\OwnerWords' );
