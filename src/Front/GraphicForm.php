<?php
/**
 * The editor's plain form, for a page with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Takes the editor's plain form (spec: The editor (A2), Without JavaScript): an upload, which is placed with Fit to
 * deck, or Remove graphic. Each checks the graphics' nonce and that it came from the shop's own page (`SameOrigin`,
 * D-2270), and goes through the builder's rate limit, as the upload route and the placement's removal do (D-2275),
 * then sends the shopper back to the build they came from, with what was refused as a code the editor puts in
 * words (D-2155). From 1.11.0 `GraphicFormAnswer` does all of it, and the hook calls it (ALL-D-8, D-3412).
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
	 * @param (Closure(): Logger)|null  $logger  From 1.11.0, where a failure is logged (the release audit's P-5, D-3556).
	 */
	public function __construct( private Closure $uploads, private Closure $placing, private Closure $limit, private Closure $sent, private ?Closure $logger = null ) {}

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
		$back = ( new GraphicFormAnswer( $this->uploads, $this->placing, $this->limit, $this->sent, $this->logger ) )->taken();
		// Back at the editor, where what happened is shown, not the page's top (UX-5, D-2257).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- what was asked, read to word the address alone: GraphicFormAnswer has checked the form's nonce.
		$upload = isset( $_POST[ self::ASK ] ) && is_string( $_POST[ self::ASK ] ) && 'upload' === sanitize_key( wp_unslash( $_POST[ self::ASK ] ) );
		// From 1.13.0 a graphic placed in deck-alone mode comes back to the choice's heading (#374, D-3813).
		if ( null !== $back && wp_safe_redirect( AloneMode::back( $back, self::AT, $upload ), 303 ) ) {
			exit;
		}
	}
}
