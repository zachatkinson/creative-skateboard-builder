<?php
/**
 * The most bytes the site takes in one upload, and whether its network sets it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypedWhole;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The host's upload limit, `wp_max_upload_size()`, which holds a shopper's graphic below the Largest file setting
 * where it is lower (D-2222). On a network it is also the network's Max upload file size and the site's space left
 * (D-2485). The Largest file field says so where it holds the size the field shows (D-2486). Plain values: the page
 * reads them from WordPress.
 *
 * @since 1.9.0
 */
final readonly class UploadCap {

	/**
	 * Constructor.
	 *
	 * @param int  $bytes   The most bytes the site takes in one upload; 0 or less where the host names no limit.
	 * @param bool $network Whether the network's limit is the one that holds it.
	 */
	public function __construct( public int $bytes, public bool $network ) {}

	/**
	 * What the page with no script says under the Largest file where the site takes smaller uploads than the size it
	 * shows, and where an admin can raise it; nothing where the site takes as much, or the field does not show a whole
	 * number.
	 *
	 * @since 1.9.0
	 *
	 * @param string $shown What the field shows, in megabytes.
	 */
	public function said( string $shown ): string {
		if ( ! $this->holds( $shown ) ) {
			return '';
		}
		$size = GraphicWords::megabytes( $this->bytes );
		if ( $this->network ) {
			/* translators: %s: the most megabytes the network takes in one upload, such as 1.4. */
			return sprintf( __( 'This network takes uploads of up to %s MB, so a shopper\'s file is held to that, not to the size set here. A network admin can raise the network\'s Max upload file size.', 'creative-skateboard-builder' ), $size );
		}
		/* translators: %s: the most megabytes the site takes in one upload, such as 2. */
		return sprintf( __( 'This site takes uploads of up to %s MB, so a shopper\'s file is held to that, not to the size set here. The host can raise it.', 'creative-skateboard-builder' ), $size );
	}

	/**
	 * The admin kit's help for the Largest file where the site holds it, in place of its own, before its range; nothing
	 * where it does not.
	 *
	 * @since 1.9.0
	 *
	 * @param string $shown What the field shows, in megabytes.
	 */
	public function help( string $shown ): string {
		if ( ! $this->holds( $shown ) ) {
			return '';
		}
		$size = GraphicWords::megabytes( $this->bytes );
		if ( $this->network ) {
			/* translators: A field's help, 140 characters at most. %s: the most megabytes the network takes in one upload, such as 1.4. */
			return sprintf( __( 'Shoppers\' files are held to %s MB, the most this network takes in one upload.', 'creative-skateboard-builder' ), $size );
		}
		/* translators: A field's help, 140 characters at most. %s: the most megabytes the site takes in one upload, such as 2. */
		return sprintf( __( 'Shoppers\' files are held to %s MB, the most this site takes in one upload.', 'creative-skateboard-builder' ), $size );
	}

	/**
	 * Whether the site takes fewer bytes in one upload than the whole number of megabytes the field shows.
	 *
	 * @param string $shown What the field shows.
	 */
	private function holds( string $shown ): bool {
		return $this->bytes > 0 && TypedWhole::is( $shown ) && $this->bytes < (int) $shown * UploadLimits::MEGABYTE;
	}
}
