<?php
/**
 * The words that lead a shopper from a picked deck to its upload.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * On the picked deck's card and in the status, once a deck that takes the shopper's graphic is picked (#295).
 *
 * @since 1.10.0
 */
final class UploadWords {

	/**
	 * The picked card's link to the upload.
	 *
	 * @since 1.10.0
	 */
	public static function link(): string {
		return __( 'Upload your graphic', 'creative-skateboard-builder' );
	}

	/**
	 * What the status adds: where the upload is.
	 *
	 * @since 1.10.0
	 */
	public static function below(): string {
		return __( 'This deck takes your own graphic: upload it under the list of decks.', 'creative-skateboard-builder' );
	}
}
