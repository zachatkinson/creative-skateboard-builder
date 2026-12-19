<?php
/**
 * WooCommerce > Builder, Import and export: the screen, its posts and the files it is handed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Port\Uploads;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\AdminPosts;

/**
 * WooCommerce > Builder, Import and export: the screen, its posts and the files it is handed.
 */
trait ImportScreenFixture {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\PartSpecsPanels;

	use AdminPosts;

	private const FIELDS = array( 'cbuild_action', 'cbuild_token', 'cbuild_key', '_wpnonce' );

	public function tear_down(): void {
		foreach ( self::FIELDS as $field ) {
			unset( $_POST[ $field ], $_REQUEST[ $field ] );
		}
		unset( $_GET['tab'], $_GET['notice'], $_FILES[ ImportScreen::FILE ] );
		delete_option( 'woocommerce_price_decimal_sep' );
		delete_option( Options::IMPORT );
		parent::tear_down();
	}

	/**
	 * The screen, with this text as the file sent, or this reason for there being none.
	 *
	 * @param string $text   The file's text.
	 * @param string $refuse Why the upload is refused, '' when it is not.
	 */
	private function screen( string $text = '', string $refuse = '' ): ImportScreen {
		$uploads = new class( $text, $refuse ) implements Uploads {
			public function __construct( private string $text, private string $refuse ) {}
			public function csv( string $field, int $most ): string {
				if ( '' !== $this->refuse || ImportScreen::FILE !== $field || SpecImport::MAX_BYTES !== $most ) {
					throw new UploadRefused( $this->refuse );
				}
				return $this->text;
			}
		};
		return new ImportScreen( $this->service( SpecImport::class ), $this->service( SpecExport::class ), $uploads );
	}

	/**
	 * Set a form's fields, slashed as PHP's superglobals are in WordPress.
	 *
	 * @param array<string, string> $fields The form's fields.
	 * @param bool                  $nonce  Whether the form's nonce is sent.
	 */
	private static function post( array $fields, bool $nonce = true ): void {
		self::posted( self::FIELDS, $fields, $nonce ? ImportScreen::NONCE : '' );
	}

	/**
	 * Send a file to be checked.
	 *
	 * @param string $text The file's text.
	 * @param string $key  What parts are matched by.
	 * @return array{0: ImportScreen, 1: string|null}
	 */
	private function read( string $text, string $key = 'id' ): array {
		self::post(
			array(
				'cbuild_action' => 'read',
				'cbuild_key'    => $key,
			)
		);
		$screen = $this->screen( $text );
		return array( $screen, $screen->handle() );
	}

	/**
	 * What the tab draws.
	 *
	 * @param ImportScreen $screen The screen.
	 * @param string       $notice The notice the address asks for.
	 */
	private static function drawn( ImportScreen $screen, string $notice = '' ): string {
		unset( $_GET['notice'] );
		if ( '' !== $notice ) {
			$_GET['notice'] = $notice;
		}
		ob_start();
		$screen->render();
		return (string) ob_get_clean();
	}

	/**
	 * A simple product.
	 *
	 * @param string                $sku    Its SKU.
	 * @param array<string, string> $fields Its own specs.
	 * @param string                $name   Its name.
	 */
	private static function part( string $sku, array $fields = array(), string $name = 'Katie 7.75' ): \WC_Product_Simple {
		return self::simple( $fields, $sku, $name );
	}

	/**
	 * A part's own specs, read from the database.
	 *
	 * @param int $id The part.
	 * @return mixed
	 */
	private static function stored( int $id ) {
		return wc_get_product( $id )->get_meta( Options::META_SPECS, true );
	}

	private function chart(): int {
		return $this->service( SpecTables::class )->create(
			'Independent',
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => array( 'axle_width' => '8.5000' ),
					),
				)
			)
		);
	}

	/**
	 * The kit's descriptions a page carries, by the form's or table's id (D-631).
	 *
	 * @param string $page The page.
	 * @return array<string, array<string, mixed>>
	 */
	private static function described( string $page ): array {
		$dom = new \DOMDocument();
		$dom->loadHTML( '<!doctype html><html><body>' . $page . '</body></html>', LIBXML_NOERROR );
		$found = array();
		foreach ( ( new \DOMXPath( $dom ) )->query( '//script[@class="cbuild-form__description" or @class="cbuild-table__description"]' ) ?: array() as $script ) {
			$json = json_decode( (string) $script->textContent, true );
			if ( is_array( $json ) && is_string( $json['id'] ?? null ) ) {
				$found[ $json['id'] ] = $json;
			}
		}
		return $found;
	}

	/**
	 * The step a page marks as the one the import is at.
	 *
	 * @param string $page The page.
	 */
	private static function step( string $page ): string {
		return 1 === preg_match( '#<li aria-current="step">([^<]+)</li>#', $page, $found ) ? $found[1] : '';
	}
}
