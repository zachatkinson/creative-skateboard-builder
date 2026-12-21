<?php
/**
 * Saved builds in WordPress's privacy tools, and when an account goes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\PolicyWords;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saved builds, and from 1.9.0 shoppers' uploaded graphics (`GraphicPrivacyHooks`), are the plugin's personal data
 * (docs/PRIVACY.md). WordPress's exporter and eraser find them by the
 * account's email address (wp-admin/includes/privacy-tools.php:822, :955); a deleted account's go with it, on its
 * site with `delete_user` (wp-admin/includes/user.php:386) and on every site of a network with `wpmu_delete_user`
 * (wp-admin/includes/ms.php:174); and the suggested policy text says what is kept, on `admin_init`, as
 * `wp_add_privacy_policy_content()` asks (wp-admin/includes/plugin.php:2417). D-220.
 *
 * @since 0.8.0
 */
final class PrivacyHooks implements Hookable {

	/**
	 * The exporter's and eraser's ID.
	 *
	 * @since 0.8.0
	 */
	public const string ID = 'creative-skateboard-builder';

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 *
	 * @since 1.8.0 $erased is required (D-1956).
	 *
	 * @param Closure(): SavedBuilds  $saved  The customer's builds, built when a tool or a deletion asks.
	 * @param Closure(): ErasedBuilds $erased @since 1.7.0. Erases a customer's builds and notes when.
	 */
	public function __construct( private Closure $saved, private Closure $erased ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 0.8.0
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'delete_user', array( $this, 'deleted' ) );
		add_action( 'wpmu_delete_user', array( $this, 'deletedFromNetwork' ) );
		add_action( 'admin_init', array( $this, 'policy' ) );
	}

	/**
	 * WordPress's exporters, with saved builds.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $exporters The exporters by ID.
	 * @return mixed
	 */
	public function exporters( mixed $exporters ): mixed {
		if ( is_array( $exporters ) ) {
			$exporters[ self::ID ] = array(
				'exporter_friendly_name' => __( 'Saved builds', 'creative-skateboard-builder' ),
				'callback'               => array( $this, 'export' ),
			);
		}
		return $exporters;
	}

	/**
	 * WordPress's erasers, with saved builds.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $erasers The erasers by ID.
	 * @return mixed
	 */
	public function erasers( mixed $erasers ): mixed {
		if ( is_array( $erasers ) ) {
			$erasers[ self::ID ] = array(
				'eraser_friendly_name' => __( 'Saved builds', 'creative-skateboard-builder' ),
				'callback'             => array( $this, 'erase' ),
			);
		}
		return $erasers;
	}

	/**
	 * The saved builds of the account with this email address, one item each, all on the first page: a customer keeps
	 * 100 at most.
	 *
	 * @since 0.8.0
	 *
	 * @param string $email The address.
	 * @param int    $page  The page WordPress asks for, from 1.
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	public function export( string $email, int $page = 1 ): array {
		$user = get_user_by( 'email', $email );
		return PrivacyAnswers::exported( $this->saved, $user instanceof WP_User ? $user->ID : null, $page, SavedBuildExport::item( ... ) );
	}

	/**
	 * Delete the saved builds of the account with this email address, and stop Undo bringing back one deleted before
	 * (S9-1, D-1105). A deleted build's copy still in the customer's session is reported kept (D-1769).
	 *
	 * @since 0.8.0
	 *
	 * @param string $email The address.
	 * @param int    $page  The page WordPress asks for, from 1.
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public function erase( string $email, int $page = 1 ): array {
		$user = get_user_by( 'email', $email );
		return PrivacyAnswers::erased( $this->erased, $user instanceof WP_User ? $user->ID : null, $page );
	}

	/**
	 * An account deleted from this site: its builds here go with it.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $user The user's ID.
	 */
	public function deleted( mixed $user ): void {
		if ( is_numeric( $user ) ) {
			( $this->saved )()->forget( (int) $user );
		}
	}

	/**
	 * An account deleted from the network: its builds go from every site the plugin is installed on, since the plugin
	 * may be active on only some of them. The must-use file does it where it is in place; this visits each site only
	 * where the file could not be written, which Site Health reports.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $user The user's ID.
	 */
	public function deletedFromNetwork( mixed $user ): void {
		if ( NetworkFile::inPlace() ) {
			// The must-use file does it, in one query to find the tables and a delete each (#8, D-220).
			return;
		}
		$id    = is_numeric( $user ) ? (int) $user : 0;
		$saved = ( $this->saved )();
		// The one walk of the sites the plugin runs on, which the graphics' handler takes too (COH-2, D-2289).
		RunningSites::each(
			static function () use ( $id, $saved ): void {
				$saved->forget( $id );
			}
		);
	}

	/**
	 * The suggested text for the site's privacy policy, in the site's language.
	 *
	 * @since 0.8.0
	 */
	public function policy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		// The shop's own retention periods, not the defaults (audit NEW-1, D-2278); the words are PolicyWords' (SRV-8).
		$text = PolicyWords::text( GraphicRetention::read( get_option( Options::SETTINGS, array() ) ) );
		wp_add_privacy_policy_content( __( 'Creative Skateboard Builder', 'creative-skateboard-builder' ), wp_kses_post( $text ) );
	}
}
