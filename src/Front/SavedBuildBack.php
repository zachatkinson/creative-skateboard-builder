<?php
/**
 * Where a refused save goes back to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\Clock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A save refused goes back to the kit's review, the address My builds opens a build at (ROT-F-201, D-4139); a build
 * not yet saved is opened without My builds' marker. `SavedBuildHooks::answer()` held it as a closure, logic in a hooks
 * class (the 1.14.0 re-read's RR-F-5, D-4218).
 *
 * @since 1.14.0
 */
final class SavedBuildBack {

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(SavedBuild): ?string $open  Where My builds opens a build, `MyBuildsView::open()`.
	 * @param Clock                        $clock The clock.
	 */
	public function __construct( private Closure $open, private Clock $clock ) {}

	/**
	 * The address: the build at its kit's review, as the customer's, or null where My builds opens it nowhere.
	 *
	 * @since 1.14.0
	 *
	 * @param int                $kit      The kit.
	 * @param array<string, int> $picks    The picks, by slot.
	 * @param bool               $assembly Whether it is assembled.
	 * @param string             $uuid     The saved build's UUID, or '' for a build not yet saved.
	 */
	public function at( int $kit, array $picks, bool $assembly, string $uuid ): ?string {
		$now = $this->clock->now();
		$at  = ( $this->open )( new SavedBuild( $uuid, get_current_user_id(), $kit, $picks, $assembly, '', $now, $now ) );
		return null === $at || '' !== $uuid ? $at : remove_query_arg( MyBuildsView::PARAM, $at );
	}
}
