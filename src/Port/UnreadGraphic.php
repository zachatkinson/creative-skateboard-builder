<?php
/**
 * A graphic's record that could not be read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A record of `cbuild_graphic` with no type, an unreadable time or a name that is no token: what the retention can
 * still read of it, so it is deleted on the same rule as a graphic and never counted against the site for ever (audit
 * UPD-3, D-2273).
 *
 * @since 1.9.0
 */
final readonly class UnreadGraphic {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int                    $id       The record's ID in the store.
	 * @param DateTimeImmutable|null $uploaded When it was recorded, or null where that can't be read.
	 * @param int                    $order    The order that holds it, or 0.
	 */
	public function __construct( public int $id, public ?DateTimeImmutable $uploaded, public int $order ) {}
}
