<?php
/**
 * Where the Part specs panel's fields are named and posted, on the product's tab or a variation's row.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Service\SpecWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The names and IDs one part's fields take: `cbuild_specs`, `cbuild_spec_table`, `cbuild_layer`,
 * `cbuild_not_offered` (1.2.0, #116) and `cbuild_rank` (1.3.0, #135) on the product's tab, and each under
 * `cbuild_variation_` with the row's number on a variation, as WooCommerce posts a page of variations together. The
 * product's tab and a variation's row are drawn and saved by the one code, each through its own Inputs (the 1.6.0
 * cohesion review's §1.2, D-1180).
 *
 * @since 1.7.0
 */
final readonly class Inputs {

	/**
	 * The prefix of each control's ID on the product's tab; a variation's adds its row number.
	 */
	private const FIELDS = 'cbuild-spec';

	/**
	 * Inputs.
	 *
	 * @param string   $prefix The prefix of each control's ID.
	 * @param string   $suffix What follows each form's ID: '' or a hyphen and the row's number.
	 * @param int|null $loop   The variation's row number, or null for the product's tab.
	 */
	private function __construct( public string $prefix, public string $suffix, private ?int $loop ) {}

	/**
	 * The product's tab.
	 *
	 * @since 1.7.0
	 */
	public static function product(): self {
		return new self( self::FIELDS, '', null );
	}

	/**
	 * A control's ID: the prefix, then the spec key with hyphens, or `chart` for the maker's chart. The screen's script
	 * opens a field an address names by it (D-1176; the cohesion review's C-38, which folded `Ids` in).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The spec key, or `SpecWriter::TABLE`.
	 */
	public function id( string $key ): string {
		return $this->prefix . '-' . ( SpecWriter::TABLE === $key ? 'chart' : str_replace( '_', '-', $key ) );
	}

	/**
	 * A variation's row.
	 *
	 * @since 1.7.0
	 *
	 * @param int $loop Its row number on the page.
	 */
	public static function variation( int $loop ): self {
		return new self( self::FIELDS . '-' . $loop, '-' . $loop, $loop );
	}

	/**
	 * Whether these are a variation's.
	 *
	 * @since 1.7.0
	 */
	public function variable(): bool {
		return null !== $this->loop;
	}

	/**
	 * The name a field is posted under.
	 *
	 * @since 1.7.0
	 *
	 * @param string $field `specs`, `spec_table`, `layer`, `not_offered` or `rank`.
	 */
	public function name( string $field ): string {
		return null === $this->loop ? 'cbuild_' . $field : 'cbuild_variation_' . $field . '[' . $this->loop . ']';
	}

	/**
	 * What a field posted, unslashed, or null where it sent nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param string $field As name() takes it.
	 */
	public function sent( string $field ): mixed {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks a nonce before it fires the save hooks: woocommerce_meta_nonce (includes/admin/class-wc-admin-meta-boxes.php:228), and for variations the save-variations one (includes/class-wc-ajax.php:3137).
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised by what stores it.
		if ( null === $this->loop ) {
			return isset( $_POST[ 'cbuild_' . $field ] ) ? wp_unslash( $_POST[ 'cbuild_' . $field ] ) : null;
		}
		$all = isset( $_POST[ 'cbuild_variation_' . $field ] ) && is_array( $_POST[ 'cbuild_variation_' . $field ] ) ? wp_unslash( $_POST[ 'cbuild_variation_' . $field ] ) : array();
		// phpcs:enable
		return is_array( $all ) ? ( $all[ $this->loop ] ?? null ) : null;
	}

	/**
	 * Whether the form the fields are on was sent, so a box not ticked is unticked: the product data box on the
	 * product's tab, which another plugin's save lacks; a variation's row whenever WooCommerce saves it.
	 *
	 * @since 1.7.0
	 */
	public function formSent(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only whether the field is there is read; WooCommerce checked its nonce.
		return null !== $this->loop || isset( $_POST['product-type'] );
	}
}
