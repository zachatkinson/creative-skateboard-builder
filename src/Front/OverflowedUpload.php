<?php
/**
 * A plain upload too large for PHP to read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PostRequest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor's plain form sent with a file over the host's `post_max_size` (audit #4, spec review S2, D-2222). PHP
 * then keeps none of the request's fields or files, so the form's own fields can't say it was sent: its address
 * carries `cbuild_graphic_sent` for that, and the request said how long its body was. Nothing is done with it but
 * saying the file is too large, so no nonce is needed: there is none to read.
 *
 * @since 1.9.0
 */
final class OverflowedUpload {

	/**
	 * What the plain form's address carries, so a request PHP emptied is known to be the form's.
	 *
	 * @since 1.9.0
	 */
	public const string SENT = 'cbuild_graphic_sent';

	/**
	 * Whether this request is the plain form, sent with a body PHP threw away: a POST to the form's address with a body
	 * and no fields or files.
	 *
	 * @since 1.9.0
	 */
	public static function is(): bool {
		// phpcs:disable WordPress.Security.NonceVerification -- only whether fields came; none are read, nothing is done but saying so.
		$sent  = isset( $_GET[ self::SENT ] );
		$empty = array() === $_POST && array() === $_FILES;
		// phpcs:enable WordPress.Security.NonceVerification
		$post   = PostRequest::is();
		$length = Cast::int( isset( $_SERVER['CONTENT_LENGTH'] ) ? wp_unslash( $_SERVER['CONTENT_LENGTH'] ) : null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read as a whole number alone, which Cast::int() checks.
		return $sent && $empty && $post && $length > 0;
	}

	/**
	 * Where the plain form sends the shopper back from a request PHP emptied: the address it came to, unmarked, saying
	 * the file is too large. Null for any other request.
	 *
	 * @since 1.9.0
	 */
	public static function back(): ?string {
		return self::is() ? add_query_arg( GraphicView::SAID, UploadRefusal::Bytes->value, remove_query_arg( self::SENT ) ) : null;
	}
}
