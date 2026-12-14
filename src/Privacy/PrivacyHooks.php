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
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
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
		// The Undo sentence on its own, so make-pot reads its translators comment with the call (D-1796).
		$undo = sprintf(
			/* translators: %s: how many minutes a deleted build can be brought back for, such as 15. */
			_n( 'When you delete a saved build, a copy of it stays in your session on this site, so you can undo the delete for %s minute. After that the copy cannot be brought back, and it goes when your session ends, at most a week after your last visit.', 'When you delete a saved build, a copy of it stays in your session on this site, so you can undo the delete for %s minutes. After that the copy cannot be brought back, and it goes when your session ends, at most a week after your last visit.', UndoStore::MINUTES, 'creative-skateboard-builder' ),
			number_format_i18n( UndoStore::MINUTES ) 
		);
		// The shop's own retention periods, not the defaults (audit NEW-1, D-2278).
		$retention = GraphicRetention::read( get_option( Options::SETTINGS, array() ) );
		$unordered = sprintf(
			/* translators: %s: how many days an uploaded image no order holds is kept, such as 7. */
			_n( 'An image no order holds is deleted %s day after you upload it.', 'An image no order holds is deleted %s days after you upload it.', $retention->unorderedDays, 'creative-skateboard-builder' ),
			number_format_i18n( $retention->unorderedDays )
		);
		$ordered = sprintf(
			/* translators: %s: how many days an image that is part of an order is kept after the order is completed, such as 90. */
			_n( 'An image that is part of an order is kept with the order, and deleted %s day after the order is completed.', 'An image that is part of an order is kept with the order, and deleted %s days after the order is completed.', $retention->orderedDays, 'creative-skateboard-builder' ),
			number_format_i18n( $retention->orderedDays )
		);
		// From 1.10.0 an order that ends, or a refusal, lets the image go on the unordered clock (D-2507, D-2834).
		$ended = sprintf(
			/* translators: %s: how many days an image is kept after its order ended or the shop refused it, such as 7. */
			_n( 'Where the order is cancelled, fails or is refunded, or the shop refuses the image, it is deleted %s day after that.', 'Where the order is cancelled, fails or is refunded, or the shop refuses the image, it is deleted %s days after that.', $retention->unorderedDays, 'creative-skateboard-builder' ),
			number_format_i18n( $retention->unorderedDays )
		);
		$text = '<p>' . esc_html__( 'When you are signed in, you can save a skateboard build from the builder. We keep each saved build with your account: the parts you picked, whether you asked for assembly, the name you gave it, when you saved it, and what the parts and the build cost then. You find them under My builds in your account, where you can rename or delete them.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'Saved builds are kept until you delete them or your account is deleted. They are included when you ask us for a copy of your personal data, and deleted when you ask us to erase it.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html( $undo ) . '</p>'
			. '<p>' . esc_html__( 'When we erase your saved builds at your request, we keep the time of that erasure with your account, so a build deleted before it cannot be brought back.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'A link to a build holds only the parts picked, and nothing about you. A picture of a build holds only the parts\' images.', 'creative-skateboard-builder' ) . '</p>'
			// The shopper's own graphic, as 1.10.0 keeps it (the release audit's SEC-5, D-2834; docs/PRIVACY.md).
			. '<p>' . esc_html__( 'Where the shop lets you put a graphic of your own on a deck, we keep each image you upload, saved again without its metadata, with the time you uploaded it and its size. It is not in the site\'s Media Library, and the shop shows it only to you and its staff. Its file is named by a long random code that is never published. If you are not signed in, it is kept with your visit to the shop, through the shop\'s cart cookie, and it becomes your account\'s if you sign in during that visit.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html( ListWords::sentences( $unordered, __( 'Remove graphic, or another image put in its place, deletes it at once, unless a build you saved, your cart or an order holds it.', 'creative-skateboard-builder' ) ) ) . '</p>'
			. '<p>' . esc_html( ListWords::sentences( $ordered, $ended ) ) . '</p>'
			. '<p>' . esc_html__( 'The shop\'s staff look at each image on an order before it is printed, and approve or refuse it. The shop can email you its decision. A refused deck is refunded where the order was paid. For an approved image we make a copy at print size, kept and deleted with the image.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'When you ask us for a copy of your personal data, it holds the images kept with your account and those on orders placed with your email address. The smaller copy the builder shows and the copy made for print are left out, as both are made from those images. An image uploaded without an account that is on no order cannot be found by an email address, and is deleted as said above.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'When you ask us to erase your personal data, or your account is deleted, your account\'s images that no order holds are deleted. An image that is part of an order stays with the order until it is deleted as said above.', 'creative-skateboard-builder' ) . '</p>'
			. '<p>' . esc_html__( 'When you use See it at real size, your phone shows the board through its camera. The camera\'s picture stays on your phone: this site doesn\'t receive, keep or send it.', 'creative-skateboard-builder' ) . '</p>';
		wp_add_privacy_policy_content( __( 'Creative Skateboard Builder', 'creative-skateboard-builder' ), wp_kses_post( $text ) );
	}
}
