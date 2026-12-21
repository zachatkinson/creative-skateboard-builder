<?php
/**
 * The keys a deck with the shopper's own graphic carries on its cart and order lines.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's own line carries its graphic from the cart to the print file (1.10.0, D-2205). Each order item key starts
 * with an underscore, so WooCommerce lists none of them to the shopper or on the order screen's items; staff see them
 * in the order's Your own graphic box. Untyped, as `uninstall.php` loads this file on PHP 7.4 too.
 *
 * It holds more than the line's keys, each for a reason (the 1.13.0 whole read's W5-11): the printing settings' keys
 * (`PRINTING`), the print file's two jobs (`JOB`, `OWED`) and their queue group (`PRINT_GROUP`), and the print file's
 * name pattern (`PRINTED`), each where the uninstall can load it below the floor. None moves: the previous release's
 * classes read them here, and would find nothing in a request that loaded this release's copy (D-1351, gate 39).
 *
 * @since 1.10.0
 */
final class GraphicLineKeys {

	/**
	 * The shop's settings for printing shoppers' graphics in `cbuild_settings`, as `Domain\Graphic\PrintSettings` reads
	 * them (D-2200), apart from 1.9.0's `GraphicKeys::SETTINGS`, which a request that began on 1.9.0 still holds. From
	 * 1.11.0 the floor, `graphic_least_dpi` (D-3182).
	 *
	 * @since 1.10.0
	 */
	public const PRINTING = array( 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals' );

	/**
	 * The deck's cart line: the graphic's token, the kit and the deck, the placement, its resolution, and the deck's
	 * width and length (`Domain\Graphic\GraphicLine`).
	 *
	 * @since 1.10.0
	 */
	public const CART = 'cbuild_graphic';

	/**
	 * The deck's order line: the same, as the cart line had it.
	 *
	 * @since 1.10.0
	 */
	public const LINE = '_cbuild_graphic_line';

	/**
	 * Staff's review of it: its state, the reason a refused one was refused, who decided and when (`Review`).
	 *
	 * @since 1.10.0
	 */
	public const REVIEW = '_cbuild_graphic_review';

	/**
	 * The print file made once it is approved: its name in the private graphics folder, or empty until it is made.
	 *
	 * @since 1.10.0
	 */
	public const PRINT = '_cbuild_graphic_print';

	/**
	 * The review form's confirmation that the shopper checked the proof, under the build's own `cbuild`.
	 *
	 * @since 1.10.0
	 */
	public const PROOF = 'proof';

	/**
	 * Its confirmation that they own the graphic or have permission to print it.
	 *
	 * @since 1.10.0
	 */
	public const RIGHTS = 'rights';

	/**
	 * The background job that makes an approved line's print file, `Service\GraphicApproval::PRINT_JOB`; deactivation
	 * cancels it with the plugin's other jobs.
	 *
	 * @since 1.10.0
	 */
	public const JOB = 'cbuild_make_print_file';

	/**
	 * The background job that queues `JOB` again for each approved line with no print file, which each activation
	 * queues (the release audit's UPD-3, D-2835).
	 *
	 * @since 1.10.0
	 */
	public const OWED = 'cbuild_requeue_print_files';

	/**
	 * The Action Scheduler group the two are filed in, one of their own: 1.9.0 has no callback for them and counts
	 * every failed action of the plugin's group in Site Health, so one left by a rollback would show there as a
	 * failed job, as D-1767 found of the upkeep's (the release audit's UPD-6, D-2835).
	 *
	 * @since 1.10.0
	 */
	public const PRINT_GROUP = 'creative-skateboard-builder-print';

	/**
	 * What follows a graphic's token in a line's print file's name (`PrintFile::PRINTED`), for the network's must-use
	 * file, which uninstall.php loads below the floor, where the domain can't be (D-2685).
	 *
	 * @since 1.10.0
	 */
	public const PRINTED = '\.print\.[1-9][0-9]{0,19}\.(?:png|jpg)';
}
