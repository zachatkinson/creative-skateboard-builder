<?php
/**
 * What the editor says of a second file chosen while one uploads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor sends one file at a time (D-2254). Since a file uploads as it is chosen (D-2749), a second press is a
 * second file chosen, which the script refuses in these words rather than dropping it without one (Cowork's 1.10.0
 * review, #350, D-3271). A class of its own, as `GraphicWords` and `UploadWords` shipped in earlier releases gain no
 * member (D-1351).
 *
 * @since 1.11.0
 */
final class UploadBusyWords {

	/**
	 * What the script says, the first file still on its way.
	 *
	 * @since 1.11.0
	 */
	public static function said(): string {
		return __( 'One image is uploading. Choose another once it is placed.', 'creative-skateboard-builder' );
	}
}
