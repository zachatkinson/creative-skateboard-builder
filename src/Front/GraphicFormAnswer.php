<?php
/**
 * What the editor's plain form asked, done.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\RouteGuard;
use CreativeBranding\SkateboardBuilder\Rest\Sender;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\SentFile;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor's plain form taken (spec: The editor (A2), Without JavaScript): the nonce and the shop's own page checked
 * (`SameOrigin`, D-2270), the builder's rate limit counted (D-2275), then an upload placed with Fit to deck or the
 * graphic removed, and where to send the shopper back, with what was refused as a code (D-2155). `GraphicForm`, which
 * registers the hook, held all of it; the hook now calls this (the 1.11.0 audit's ALL-D-8, D-3412).
 *
 * @since 1.11.0
 */
final class GraphicFormAnswer {

	/**
	 * The code the form comes back with where something failed that the shopper can't help: the builder couldn't answer
	 * just now, as the routes say it (`BuildArguments::unavailable()`), not WordPress's error page (the 1.11.0 release
	 * audit's P-5, D-3556).
	 *
	 * @since 1.11.0
	 */
	public const string UNAVAILABLE = 'cbuild_unavailable';

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): GraphicUploads $uploads Takes an upload.
	 * @param Closure(): ArtPlacing     $placing Places it on the deck.
	 * @param Closure(): RateLimit      $limit   The builder's rate limit.
	 * @param Closure(): SentFiles      $sent    Whether PHP received the file sent (D-2230).
	 * @param (Closure(): Logger)|null  $logger  Where a failure is logged (P-5, D-3556).
	 */
	public function __construct( private Closure $uploads, private Closure $placing, private Closure $limit, private Closure $sent, private ?Closure $logger = null ) {}

	/**
	 * What the form asked, done, and where to go back to; null where no form was sent.
	 *
	 * @since 1.11.0
	 */
	public function taken(): ?string {
		if ( '' === self::posted( GraphicForm::ASK ) ) {
			// A file over the host's post_max_size empties the request: back to the form, saying it is too large (D-2222).
			return OverflowedUpload::back();
		}
		$back = wp_validate_redirect( self::address(), home_url( '/' ) );
		$ask  = sanitize_key( self::posted( GraphicForm::ASK ) );
		$kit  = absint( self::posted( GraphicForm::KIT ) );
		$deck = absint( self::posted( GraphicForm::DECK ) );
		$sent = self::posted( GraphicForm::NONCE );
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
					GraphicView::SAID => GraphicForm::LIMITED,
					GraphicView::WAIT => $wait,
				),
				$back
			);
		}
		try {
			$said = $this->done( $ask, $kit, $deck, Sender::who( $limit->header() ) );
		} catch ( Throwable $failure ) {
			// Logged, and the shopper sent back to the editor, told to try again, not left on WordPress's error page
			// (P-5, D-3556).
			RouteGuard::failed( null === $this->logger ? null : ( $this->logger )(), 'graphic_form_', 'The graphic form could not answer.', $failure );
			$said = self::UNAVAILABLE;
		}
		return '' === $said ? $back : add_query_arg( GraphicView::SAID, $said, $back );
	}

	/**
	 * Remove the graphic, or take the file sent: '' where it is done, a refusal's code otherwise.
	 *
	 * @param string $ask  What the form asked.
	 * @param int    $kit  The kit product's ID.
	 * @param int    $deck The deck's part ID.
	 * @param string $who  What the sender is counted as.
	 */
	private function done( string $ask, int $kit, int $deck, string $who ): string {
		if ( 'remove' === $ask ) {
			( $this->placing )()->remove( $kit );
			return '';
		}
		return $this->upload( $kit, $deck, $who );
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
			return GraphicForm::NO_DECK;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in taken(); PHP's own record of the upload, read field by field.
		[ $path, $bytes ] = SentFile::of( $_FILES[ GraphicForm::FILE ] ?? null, fn( string $path ): bool => ( $this->sent )()->received( $path ) );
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
		return isset( $_POST[ GraphicForm::BACK ] ) && is_string( $_POST[ GraphicForm::BACK ] ) ? esc_url_raw( wp_unslash( $_POST[ GraphicForm::BACK ] ) ) : '';
	}
}
