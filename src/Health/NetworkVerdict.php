<?php
/**
 * The network's Site Health test.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Service\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * On a network, the test of the must-use file that drops a deleted site's tables and a deleted account's saved builds
 * (#8, D-220). Split from `SiteHealth`, which registers it (the 1.10.0 audit's ALL-G-3).
 *
 * @since 1.11.0
 */
final class NetworkVerdict {

	/**
	 * On a network: whether the must-use file is in place that drops a deleted site's tables and a deleted account's
	 * saved builds where the plugin is not loaded (#8, D-220).
	 *
	 * @since 1.11.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public static function result(): array {
		if ( NetworkFile::inPlace() ) {
			return HealthResult::of(
				SiteHealth::TEST_NETWORK,
				Health::GOOD,
				__( 'Deleting a site or an account removes the skateboard builder\'s data', 'creative-skateboard-builder' ),
				__( 'A must-use file names the builder\'s tables, so deleting a site drops them and deleting an account deletes its saved builds, on every site of the network.', 'creative-skateboard-builder' ),
				''
			);
		}
		return HealthResult::of(
			SiteHealth::TEST_NETWORK,
			Health::RECOMMENDED,
			__( 'Deleting a site or an account may leave the skateboard builder\'s data behind', 'creative-skateboard-builder' ),
			/* translators: 1: a file's name; 2: a folder's path. */
			sprintf( __( 'The builder could not write %1$s to %2$s. Without it, a site deleted where the builder is not active for the whole network keeps its tables, and an account deleted from the network keeps its saved builds on such a site. Make the folder writable by the web server, then open any wp-admin page and the builder writes it.', 'creative-skateboard-builder' ), NetworkFile::NAME, WPMU_PLUGIN_DIR ),
			''
		);
	}
}
