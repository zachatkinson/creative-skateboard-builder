<?php
/**
 * The editor's plain form, for a page with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\SentFile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Takes the editor's plain form (spec: The editor (A2), Without JavaScript): an upload, which is placed with Fit to
 * deck, or Remove graphic. Each checks the graphics' nonce and goes through the builder's rate limit, as the routes
 * do, then sends the shopper back to the build they came from, with what was refused as a code the editor puts in
 * words (D-2155).
 *
 * @since 1.9.0
 */
final class GraphicForm implements Hookable {

	/**
	 * The field that names what the form asks: `upload` or `remove`.
	 *
	 * @since 1.9.0
	 */
	public const string ASK = 'cbuild_graphic_ask';

	/**
	 * The file's field.
	 *
	 * @since 1.9.0
	 */
	public const string FILE = 'cbuild_graphic_file';

	/**
	 * The code a form past the rate limit comes back with.
	 *
	 * @since 1.9.0
	 */
	public const string LIMITED = 'cbuild_rate_limited';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicUploads $uploads Takes an upload.
	 * @param Closure(): ArtPlacing     $placing Places it on the deck.
	 * @param Closure(): RateLimit      $limit   The builder's rate limit.
	 */
	public function __construct( private Closure $uploads, private Closure $placing, private Closure $limit ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'answer' ), 5 );
	}

	/**
	 * Take the form, where one was sent, and send the shopper back.
	 *
	 * @since 1.9.0
	 */
	public function answer(): void {
		$back = $this->taken();
		if ( null !== $back && wp_safe_redirect( $back, 303 ) ) {
			exit;
		}
	}

	/**
	 * What the form asked, done, and where to go back to; null where no form was sent.
	 */
	private function taken(): ?string {
		if ( '' === self::posted( self::ASK ) ) {
			return null;
		}
		$back = wp_validate_redirect( self::address(), home_url( '/' ) );
		$ask  = sanitize_key( self::posted( self::ASK ) );
		$kit  = absint( self::posted( 'cbuild_graphic_kit' ) );
		$deck = absint( self::posted( 'cbuild_graphic_deck' ) );
		$sent = self::posted( '_wpnonce' );
		if ( false === wp_verify_nonce( $sent, GraphicAnswers::NONCE ) ) {
			return add_query_arg( GraphicView::SAID, UploadRefusal::NoSession->value, $back );
		}
		$wait = $this->wait();
		if ( $wait > 0 ) {
			return add_query_arg( GraphicView::SAID, self::LIMITED, $back );
		}
		if ( 'remove' === $ask ) {
			( $this->placing )()->remove( $kit );
			return $back;
		}
		$said = $this->upload( $kit, $deck );
		return '' === $said ? $back : add_query_arg( GraphicView::SAID, $said, $back );
	}

	/**
	 * Take the file sent and place it on the deck with Fit to deck: '' where it is placed, a refusal's code otherwise.
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck's part ID.
	 */
	private function upload( int $kit, int $deck ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in taken(); PHP's own record of the upload, read field by field.
		[ $path, $bytes ] = SentFile::of( $_FILES[ self::FILE ] ?? null );
		try {
			$graphic = ( $this->uploads )()->upload( $path, $bytes );
		} catch ( GraphicRefused $refused ) {
			return $refused->reason->value;
		}
		( $this->placing )()->place( $kit, $deck, $graphic->token, Frame::Fit );
		return '';
	}

	/**
	 * A field the form sent, or '' where it sent none.
	 *
	 * @param string $field The field's name.
	 */
	private static function posted( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked in taken(), before anything is done.
		return isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
	}

	/**
	 * The address the form names to come back to, as an address, its encoded brackets kept.
	 */
	private static function address(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked in taken(), before anything is done.
		return isset( $_POST['cbuild_graphic_back'] ) && is_string( $_POST['cbuild_graphic_back'] ) ? esc_url_raw( wp_unslash( $_POST['cbuild_graphic_back'] ) ) : '';
	}

	/**
	 * How long the sender must wait, by the builder's rate limit, as the routes count it.
	 */
	private function wait(): int {
		$limit  = ( $this->limit )();
		$header = $limit->header();
		$key    = 'HTTP_' . strtoupper( str_replace( '-', '_', $header ) );
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__ -- read as an address or not at all, and only to count.
		$remote = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ), FILTER_VALIDATE_IP );
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders -- the header the shop names for its proxy, read only to count.
		$forwarded = '' !== $header && isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
		return $limit->wait( false === $remote ? '' : $remote, $forwarded );
	}
}
