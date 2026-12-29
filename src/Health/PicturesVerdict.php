<?php
/**
 * The composed pictures' Site Health test.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Check\ReindexButton;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Service\PictureHealth;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The composed pictures' test on Tools > Site Health: whether this host can draw and keep them, and the parts whose
 * layer images have no resized copies, named (D-198, D-209, D-372). Split from `SiteHealth`, which registers it (the
 * 1.10.0 audit's ALL-G-3).
 *
 * @phpstan-import-type Result from HealthResult
 *
 * @since 1.11.0
 */
final class PicturesVerdict {

	/**
	 * How many of the parts with no resized copies the test names.
	 */
	private const int NAMED = 5;

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): ComposedPictures      $pictures   Builds the composed pictures' service, when the test runs.
	 * @param (Closure(): PartRenditions)|null $renditions Builds the layer images' renditions, when the test runs; none
	 *                                                    leaves their count out.
	 */
	public function __construct( private Closure $pictures, private ?Closure $renditions = null ) {}

	/**
	 * The test of the composed pictures: whether this host can draw them and keep them (D-198).
	 *
	 * @since 1.11.0
	 *
	 * @return Result
	 */
	public function result(): array {
		$verdict = ( $this->pictures )()->health();
		if ( ComposedPictures::HEALTH_NO_LIBRARY === $verdict['code'] ) {
			return HealthResult::of( SiteHealth::TEST_PICTURES, $verdict['status'], __( 'The skateboard builder cannot compose pictures on this server', 'creative-skateboard-builder' ), __( 'PHP has neither GD nor Imagick able to read PNG and WebP and write WebP and JPEG, so carts and share cards show the deck\'s photo instead of the built board. The page\'s own picture is not affected. Your host can turn on GD or Imagick with WebP.', 'creative-skateboard-builder' ), '' );
		}
		if ( ComposedPictures::HEALTH_UNWRITABLE === $verdict['code'] ) {
			// The site's own uploads folder, which a host may have moved from wp-content/uploads (the rotation read's ROT-A-502).
			$folder = wp_upload_dir( null, false )['basedir'];
			/* translators: %s: the uploads folder's path on the server, such as /var/www/wp-content/uploads. */
			$says = sprintf( __( 'The uploads folder cannot be written, so carts and share cards show the deck\'s photo instead of the built board. Your host can make %s writable by the web server.', 'creative-skateboard-builder' ), $folder );
			return HealthResult::of( SiteHealth::TEST_PICTURES, $verdict['status'], __( 'The skateboard builder cannot save composed pictures', 'creative-skateboard-builder' ), $says, '' );
		}
		if ( PictureHealth::FAILED === $verdict['code'] ) {
			return HealthResult::of( SiteHealth::TEST_PICTURES, $verdict['status'], __( 'The skateboard builder could not draw a picture', 'creative-skateboard-builder' ), sprintf( /* translators: %s: the log's source, creative-skateboard-builder. */ __( 'The last composed picture could not be drawn, so its cart and share card show the deck\'s photo instead of the built board. WooCommerce > Status > Logs has the reason, under %s. This clears once a picture is drawn.', 'creative-skateboard-builder' ), Options::LOG_SOURCE ), '' );
		}
		// Cowork's M7 review, F2: a part whose layer image has no resized copy is drawn from the full-size file (D-209).
		$parts      = null === $this->renditions ? array() : ( $this->renditions )()->unrenderedParts();
		$unrendered = count( $parts );
		if ( $unrendered > 0 ) {
			/* translators: %s: a number of parts. */
			$label = sprintf( _n( '%s part\'s layer image has no resized copies', '%s parts\' layer images have no resized copies', $unrendered, 'creative-skateboard-builder' ), number_format_i18n( $unrendered ) );
			$says  = __( 'The builder draws each part from copies of its layer image in AVIF and WebP at the sizes it shows, made in the background when the part is saved. Without them the page loads the full-size image, which is slower.', 'creative-skateboard-builder' );
			// The fix named is the one for the cause, and each says only what is so (Cowork's 0.7.0 recheck, N1; D-214):
			// a host whose editors write neither type; a copy that failed in the last 30 days, whose reason is logged;
			// or copies not made yet, which the Catalogue check's reindex button queues the parts' jobs to make.
			if ( ! self::writesOne() ) {
				$says = ListWords::sentences( $says, sprintf( /* translators: %s: the Catalogue check's button, Read every part again. */ __( 'This server\'s image editors write neither AVIF nor WebP. Your host can turn on WebP in GD or Imagick, and then "%s" on the Catalogue check makes them in the background.', 'creative-skateboard-builder' ), ReindexButton::label() ) );
			} elseif ( false !== get_transient( Options::RENDITIONS_FAILED ) ) {
				$says = ListWords::sentences( $says, sprintf( /* translators: 1: the log's source, creative-skateboard-builder. 2: the Catalogue check's button, Read every part again. */ __( 'Making a copy failed in the last 30 days. WooCommerce > Status > Logs has the reason, under %1$s. Once it is fixed, "%2$s" on the Catalogue check makes the missing copies in the background.', 'creative-skateboard-builder' ), Options::LOG_SOURCE, ReindexButton::label() ) );
			} else {
				$says = ListWords::sentences( $says, sprintf( /* translators: %s: the Catalogue check's button, Read every part again. */ __( '"%s" on the Catalogue check makes the missing copies in the background, a part at a time.', 'creative-skateboard-builder' ), ReindexButton::label() ) );
			}
			$named = self::named( $parts );
			$says  = '' === $named ? $says : ListWords::sentences( $says, $named );
			return HealthResult::of( SiteHealth::TEST_PICTURES, Health::RECOMMENDED, $label, $says, CheckLink::html() );
		}
		return HealthResult::of( SiteHealth::TEST_PICTURES, $verdict['status'], __( 'The skateboard builder can compose pictures', 'creative-skateboard-builder' ), __( 'Each build added to a cart gets pictures of the built board for the cart and share cards, made in the background. Pictures not shown for 30 days are deleted.', 'creative-skateboard-builder' ), '' );
	}

	/**
	 * Whether this server's image editors write one of the types the renditions are made in (`Renditions::TYPES`, the
	 * 1.13.0 whole read's W6-6, D-3920). The words say AVIF and WebP, held to the list by `PicturesVerdictTypesTest`.
	 */
	private static function writesOne(): bool {
		foreach ( array_keys( Renditions::TYPES ) as $type ) {
			if ( wp_image_editor_supports( array( 'mime_type' => $type ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The parts whose layer images have no resized copies, by name, so the shop knows which they are (issue #129,
	 * D-372): all of them up to five, else the first five the kits offer. Nothing where none can be read.
	 *
	 * @param list<int> $parts The parts' IDs.
	 */
	private static function named( array $parts ): string {
		$names = array();
		foreach ( array_slice( $parts, 0, self::NAMED ) as $part ) {
			$product = wc_get_product( $part );
			if ( $product instanceof \WC_Product ) {
				$names[] = $product->get_name();
			}
		}
		if ( array() === $names ) {
			return '';
		}
		$list = ListWords::joined( $names );
		if ( count( $parts ) > self::NAMED ) {
			/* translators: %s: the names of the first few parts, as a list. */
			return sprintf( __( 'Among them: %s.', 'creative-skateboard-builder' ), $list );
		}
		/* translators: %s: the names of the parts, as a list. */
		return sprintf( _n( 'The part without them: %s.', 'The parts without them: %s.', count( $names ), 'creative-skateboard-builder' ), $list );
	}
}
