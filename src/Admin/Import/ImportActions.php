<?php
/**
 * What the import tab's forms ask for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Port\Uploads;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Acts on the import tab's forms once who sent one may and the nonce is theirs: reads a file into an import that
 * waits, confirms the import or discards it, and answers with where to go next or why the file was not read (the
 * cohesion review's C-48, D-1228).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, in `ImportScreen`.
 */
final class ImportActions {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecImport $import  Reads, confirms and discards a file.
	 * @param Uploads    $uploads The file a form sent.
	 */
	public function __construct( private SpecImport $import, private Uploads $uploads ) {}

	/**
	 * What the form sent asked for, once who sent it may ask and the nonce is theirs; '' where nothing was.
	 *
	 * @since 1.7.0 From `ImportScreen` (0.3.0).
	 */
	public static function asked(): string {
		if ( ! isset( $_POST['cbuild_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return '';
		}
		check_admin_referer( ImportScreen::NONCE );
		return is_string( $_POST['cbuild_action'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_action'] ) ) : '';
	}

	/**
	 * What the form that was sent came to.
	 *
	 * @since 1.7.0
	 */
	public function handle(): ImportAnswer {
		$action = self::asked();
		if ( 'discard' === $action ) {
			$this->import->discard();
			return new ImportAnswer( ImportScreen::url( array( 'notice' => 'discarded' ) ) );
		}
		if ( 'confirm' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in asked().
			$token = isset( $_POST['cbuild_token'] ) && is_string( $_POST['cbuild_token'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_token'] ) ) : '';
			return new ImportAnswer( ImportScreen::url( array( 'notice' => $this->import->confirm( $token, get_current_user_id() ) ? 'started' : 'stale' ) ) );
		}
		if ( 'read' !== $action ) {
			return new ImportAnswer();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in asked().
		$key = isset( $_POST['cbuild_key'] ) && is_string( $_POST['cbuild_key'] ) ? sanitize_key( wp_unslash( $_POST['cbuild_key'] ) ) : '';
		$key = SpecSheet::SKU === $key ? SpecSheet::SKU : SpecSheet::ID;
		try {
			$refused = $this->import->read( $this->uploads->csv( ImportScreen::FILE, SpecImport::MAX_BYTES ), $key, wc_get_price_decimal_separator(), get_current_user_id() );
		} catch ( UploadRefused $refusal ) {
			$refused = array( $refusal->getMessage() );
		}
		return array() === $refused ? new ImportAnswer( ImportScreen::url(), array(), $key ) : new ImportAnswer( null, $refused, $key );
	}
}
