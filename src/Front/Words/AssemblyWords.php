<?php
/**
 * `Words\AssemblyWords`, under the name 1.7.0 gave it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\AssemblyWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The words have been `Words\AssemblyWords` since 1.8.0 (SPEC-12, D-2001), and this name is that class, with every
 * public member it had here, each taking what it took. No code of this release or of 1.9.0 reaches it
 * (`tests/Fixtures/previous-release/reaches.json`), but 1.9.0's container lists it (`services.json`), so the update
 * checks, PreviousContainerTest and `tools/upgrade/graph.php`, build it from this release's files, as they built
 * `Order\EmailHooks` (D-1613). It goes in 1.11.0, once the previous release's services list leaves out a name that only
 * aliases a class (D-2581).
 */
class_alias( Moved::class, __NAMESPACE__ . '\\AssemblyWords' );
