<?php
/**
 * Shoppers' graphics in WordPress's privacy tools.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_User;
use WP_User_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The exporter lists a signed-in shopper's graphics, and the eraser deletes those no order holds; deleting an account
 * deletes them too (spec: Your own graphic, Privacy tools). Registered apart from the saved builds' tools, under its
 * own name, so each says what it found. The export's archive holds the images themselves (D-2225).
 *
 * @since 1.9.0
 */
final class GraphicPrivacyHooks implements Hookable {

	/**
	 * The tools' ID.
	 *
	 * @since 1.9.0
	 */
	public const string ID = 'creative-skateboard-builder-graphics';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicPrivacy $graphics A user's graphics, built when a tool or a deletion asks.
	 * @param (Closure(): Logger)|null  $log      The log, built when an export's archive can't take the images (D-2381).
	 */
	public function __construct( private Closure $graphics, private ?Closure $log = null ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'delete_user', array( $this, 'deleted' ) );
		add_action( 'wpmu_delete_user', array( $this, 'deletedFromNetwork' ) );
		add_action( 'wp_privacy_personal_data_export_file_created', array( $this, 'archive' ), 10, 4 );
	}

	/**
	 * Put the images themselves in the export's archive, in a folder of their own beside WordPress's report, which
	 * lists each by that path (audit #7, D-2225). WordPress's exporters give it text alone, and its archive is closed
	 * when this action fires, so it is opened again.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $archive The archive's path.
	 * @param mixed $url     Its address.
	 * @param mixed $report  The HTML report's path.
	 * @param mixed $request The export request's ID.
	 */
	public function archive( mixed $archive, mixed $url, mixed $report, mixed $request ): void {
		unset( $url, $report );
		$asked = wp_get_user_request( Cast::int( $request ) );
		$user  = $asked instanceof WP_User_Request && 'export_personal_data' === $asked->action_name ? get_user_by( 'email', $asked->email ) : false;
		$files = $user instanceof WP_User ? ( $this->graphics )()->files( $user->ID ) : array();
		if ( array() !== $files && ! GraphicArchive::fill( Cast::str( $archive ), $files ) && null !== $this->log ) {
			// WordPress sends the archive anyway, so the owner is told here, with the request's ID alone (the 1.9.0
			// audit's ALL-D-1, D-2381).
			( $this->log )()->log( 'warning', sprintf( 'The uploaded graphics could not all be put in the archive of personal data export request %d.', Cast::int( $request ) ) );
		}
	}

	/**
	 * Add the exporter.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $exporters The exporters.
	 * @return mixed
	 */
	public function exporters( mixed $exporters ): mixed {
		if ( is_array( $exporters ) ) {
			$exporters[ self::ID ] = array(
				'exporter_friendly_name' => GraphicPrivacyAnswers::name(),
				'callback'               => array( $this, 'export' ),
			);
		}
		return $exporters;
	}

	/**
	 * Add the eraser.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $erasers The erasers.
	 * @return mixed
	 */
	public function erasers( mixed $erasers ): mixed {
		if ( is_array( $erasers ) ) {
			$erasers[ self::ID ] = array(
				'eraser_friendly_name' => GraphicPrivacyAnswers::name(),
				'callback'             => array( $this, 'erase' ),
			);
		}
		return $erasers;
	}

	/**
	 * A user's graphics, one item each: its file's name, type, pixels, size and when it came.
	 *
	 * @since 1.9.0
	 *
	 * @param string $email The user's email address.
	 * @param int    $page  The page asked for: there is one.
	 * @return array{data: list<array<string, mixed>>, done: bool}
	 */
	public function export( string $email, int $page = 1 ): array {
		$user = get_user_by( 'email', $email );
		return GraphicPrivacyAnswers::exported( $this->graphics, $user instanceof WP_User ? $user->ID : null, $page );
	}

	/**
	 * Delete a user's graphics no order holds.
	 *
	 * @since 1.9.0
	 *
	 * @param string $email The user's email address.
	 * @param int    $page  The page asked for: there is one.
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public function erase( string $email, int $page = 1 ): array {
		$user = get_user_by( 'email', $email );
		return GraphicPrivacyAnswers::erased( $this->graphics, $user instanceof WP_User ? $user->ID : null, $page );
	}

	/**
	 * An account was deleted: its graphics no order holds go with it.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $user The user's ID.
	 */
	public function deleted( mixed $user ): void {
		( $this->graphics )()->erase( is_numeric( $user ) ? (int) $user : 0 );
	}

	/**
	 * An account was deleted from the network: on each site that runs the plugin.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $user The user's ID.
	 */
	public function deletedFromNetwork( mixed $user ): void {
		$id       = is_numeric( $user ) ? (int) $user : 0;
		$graphics = ( $this->graphics )();
		RunningSites::each(
			static function () use ( $id, $graphics ): void {
				$graphics->erase( $id );
			}
		);
	}
}
