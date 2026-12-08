<?php
/**
 * Shoppers' graphics in WordPress's privacy tools.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Install\Sites;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WP_User;
use WP_User_Request;
use ZipArchive;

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
	 * The folder of the export's archive the images are put in.
	 */
	private const string FOLDER = 'uploaded-graphics';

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
		if ( array() === $files ) {
			return;
		}
		$zip   = new ZipArchive();
		$added = true === $zip->open( Cast::str( $archive ) );
		if ( $added ) {
			foreach ( $files as $name => $path ) {
				$added = $zip->addFile( $path, self::FOLDER . '/' . $name ) && $added;
			}
			$added = $zip->close() && $added;
		}
		if ( ! $added && null !== $this->log ) {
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
				'exporter_friendly_name' => self::name(),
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
				'eraser_friendly_name' => self::name(),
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
		$user  = get_user_by( 'email', $email );
		$items = array();
		if ( $user instanceof WP_User && $page < 2 ) {
			$graphics = ( $this->graphics )();
			$files    = $graphics->files( $user->ID );
			foreach ( $graphics->of( $user->ID ) as $graphic ) {
				$items[] = self::item( $graphic, isset( $files[ $graphic->fileName() ] ) );
			}
		}
		return array(
			'data' => $items,
			'done' => true,
		);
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
		$user  = get_user_by( 'email', $email );
		$count = $user instanceof WP_User && $page < 2 ? ( $this->graphics )()->erase( $user->ID ) : array(
			'removed' => 0,
			'kept'    => 0,
		);
		return array(
			'items_removed'  => $count['removed'] > 0,
			'items_retained' => $count['kept'] > 0,
			'messages'       => $count['kept'] > 0 ? array( __( 'A graphic that is part of an order is kept with the order, and deleted on the shop\'s retention once the order is completed.', 'creative-skateboard-builder' ) ) : array(),
			'done'           => true,
		);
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
		Sites::each(
			static function () use ( $id, $graphics ): void {
				if ( false !== get_option( Options::DB_VERSION ) ) {
					$graphics->erase( $id );
				}
			}
		);
	}

	/**
	 * One graphic, as the export lists it.
	 *
	 * @param Graphic $graphic The graphic.
	 * @param bool    $found   Whether its file is there to put in the archive; one that is gone is said to be missing
	 *                         (the 1.9.0 audit's ALL-D-2, D-2381).
	 * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}
	 */
	private static function item( Graphic $graphic, bool $found ): array {
		return array(
			'group_id'          => 'cbuild-graphics',
			'group_label'       => self::name(),
			'group_description' => __( 'Images you uploaded to put on a skateboard deck.', 'creative-skateboard-builder' ),
			'item_id'           => 'cbuild-graphic-' . $graphic->token,
			'data'              => array(
				array(
					'name'  => __( 'File in this export', 'creative-skateboard-builder' ),
					'value' => $found ? self::FOLDER . '/' . $graphic->fileName() : __( 'Missing from the site, so it is not in this export', 'creative-skateboard-builder' ),
				),
				array(
					'name'  => __( 'Type', 'creative-skateboard-builder' ),
					'value' => $graphic->type->value,
				),
				array(
					'name'  => __( 'Size in pixels', 'creative-skateboard-builder' ),
					/* translators: 1: an image's width in pixels, such as 2700. 2: its height, such as 9900. */
					'value' => sprintf( __( '%1$s by %2$s', 'creative-skateboard-builder' ), number_format_i18n( $graphic->width ), number_format_i18n( $graphic->height ) ),
				),
				array(
					'name'  => __( 'File size', 'creative-skateboard-builder' ),
					'value' => (string) size_format( $graphic->bytes ),
				),
				array(
					'name'  => __( 'Uploaded', 'creative-skateboard-builder' ),
					'value' => ExportTime::of( $graphic->uploaded ),
				),
			),
		);
	}

	/**
	 * The tools' name.
	 */
	private static function name(): string {
		return __( 'Uploaded graphics', 'creative-skateboard-builder' );
	}
}
