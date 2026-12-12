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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\Sender;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\SentFile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Takes the editor's plain form (spec: The editor (A2), Without JavaScript): an upload, which is placed with Fit to
 * deck, or Remove graphic. Each checks the graphics' nonce and that it came from the shop's own page (`SameOrigin`,
 * D-2270), and goes through the builder's rate limit, as the upload route and the placement's removal do (D-2275),
 * then sends the shopper back to the build they came from, with what was refused as a code the editor puts in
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
	 * The field naming the address the form comes back to.
	 *
	 * @since 1.9.0
	 */
	public const string BACK = 'cbuild_graphic_back';

	/**
	 * The kit's field.
	 *
	 * @since 1.9.0
	 */
	public const string KIT = 'cbuild_graphic_kit';

	/**
	 * The deck's field, on the upload.
	 *
	 * @since 1.9.0
	 */
	public const string DECK = 'cbuild_graphic_deck';

	/**
	 * The nonce's field, WordPress's own.
	 *
	 * @since 1.9.0
	 */
	public const string NONCE = '_wpnonce';

	/**
	 * The editor's ID in the page, which the form comes back to (UX-5, D-2257).
	 *
	 * @since 1.9.0
	 */
	public const string AT = 'cbuild-graphic';

	/**
	 * The code a form past the rate limit comes back with.
	 *
	 * @since 1.9.0
	 */
	public const string LIMITED = 'cbuild_rate_limited';

	/**
	 * The code an upload comes back with where the deck the form names can't take a graphic (ALL-C-1, D-2391).
	 *
	 * @since 1.9.0
	 */
	public const string NO_DECK = 'cbuild_graphic_no_deck';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicUploads $uploads Takes an upload.
	 * @param Closure(): ArtPlacing     $placing Places it on the deck.
	 * @param Closure(): RateLimit      $limit   The builder's rate limit.
	 * @param Closure(): SentFiles      $sent    Whether PHP received the file sent (D-2230).
	 */
	public function __construct( private Closure $uploads, private Closure $placing, private Closure $limit, private Closure $sent ) {}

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
		// Back at the editor, where what happened is shown, not the page's top (UX-5, D-2257).
		if ( null !== $back && wp_safe_redirect( strtok( $back, '#' ) . '#' . self::AT, 303 ) ) {
			exit;
		}
	}

	/**
	 * What the form asked, done, and where to go back to; null where no form was sent.
	 */
	private function taken(): ?string {
		if ( '' === self::posted( self::ASK ) ) {
			// A file over the host's post_max_size empties the request: back to the form, saying it is too large (D-2222).
			return OverflowedUpload::back();
		}
		$back = wp_validate_redirect( self::address(), home_url( '/' ) );
		$ask  = sanitize_key( self::posted( self::ASK ) );
		$kit  = absint( self::posted( self::KIT ) );
		$deck = absint( self::posted( self::DECK ) );
		$sent = self::posted( self::NONCE );
		if ( false === wp_verify_nonce( $sent, GraphicAnswers::NONCE ) || ! SameOrigin::is() ) {
			// Stale, not a lost session: the page was open too long, or the shopper signed in or out (audit #11, D-2229).
			// A visitor's nonce is every visitor's, so a form from another site's page is refused with it (SEC-1, D-2270).
			return add_query_arg( GraphicView::SAID, GraphicAnswers::STALE, $back );
		}
		$limit = ( $this->limit )();
		$wait  = $limit->wait( ...Sender::of( $limit->header() ) );
		if ( $wait > 0 ) {
			// With the wait the limit gives, as the route's 429 says it (COH-B-7, D-2275).
			return add_query_arg(
				array(
					GraphicView::SAID => self::LIMITED,
					GraphicView::WAIT => $wait,
				),
				$back
			);
		}
		if ( 'remove' === $ask ) {
			( $this->placing )()->remove( $kit );
			return $back;
		}
		$said = $this->upload( $kit, $deck, Sender::who( $limit->header() ) );
		return '' === $said ? $back : add_query_arg( GraphicView::SAID, $said, $back );
	}

	/**
	 * Take the file sent and place it on the deck with Fit to deck: '' where it is placed, a refusal's code otherwise.
	 *
	 * @param int    $kit  The kit product's ID.
	 * @param int    $deck The deck's part ID.
	 * @param string $who  What the sender is counted as.
	 */
	private function upload( int $kit, int $deck, string $who ): string {
		$placing = ( $this->placing )();
		// A deck sold out, no longer taking a graphic, or a stale ID: refused before the file is kept or counted, as
		// nothing could be placed on it (ALL-C-1, D-2391).
		if ( $placing->refusesDeck( $kit, $deck ) ) {
			return self::NO_DECK;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in taken(); PHP's own record of the upload, read field by field.
		[ $path, $bytes ] = SentFile::of( $_FILES[ self::FILE ] ?? null, fn( string $path ): bool => ( $this->sent )()->received( $path ) );
		try {
			$graphic = ( $this->uploads )()->upload( $path, $bytes, $kit, $who );
		} catch ( GraphicRefused $refused ) {
			return $refused->reason->value;
		} catch ( SpaceRefused ) {
			return SpaceRefused::CODE;
		} catch ( EditorRefused ) {
			return EditorRefused::CODE;
		}
		$placing->place( $kit, $deck, $graphic->token, Frame::Fit );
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
		return isset( $_POST[ self::BACK ] ) && is_string( $_POST[ self::BACK ] ) ? esc_url_raw( wp_unslash( $_POST[ self::BACK ] ) ) : '';
	}
}
