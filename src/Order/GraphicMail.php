<?php
/**
 * The shopper's own graphic, carried inside an order's email.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\MailImages;
use PHPMailer\PHPMailer\PHPMailer;
use ReflectionFunction;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order's email shows a build with the shopper's own graphic by the graphic, never the stock deck (#288, D-2815).
 * The graphic is private: its address answers its owner's session and staff alone, which a mail app has neither of
 * (spec: Who sees it). So the email carries its display copy as an inline part, named in the email's HTML by `cid:`,
 * and sent only to the order's own addresses (D-2816). A part is added to the one mail whose body names it, as
 * `wp_mail()` hands PHPMailer over with the body set (wp-includes/pluggable.php, `phpmailer_init`, which
 * CustomerOrderHooks hears for it, so no hookable more is built at boot), and the list is emptied there, so a graphic drawn for an email never sent goes to no other.
 * From 1.11.0 a display copy kept as WebP, which Outlook for Windows desktop doesn't show, is carried as the graphic's
 * own type, PNG or JPEG, made from it as the mail is sent and kept nowhere (#336, D-3273).
 * From 1.14.0 an email core's mailer may not send carries no picture of the graphic: a mailer that answers
 * `pre_wp_mail`, or a `wp_mail()` of its own, never fires `phpmailer_init`, so the part would not be added and the
 * mail app would show a broken image (the 1.14.0 rotation read's ROT-S-14).
 *
 * @since 1.10.0
 */
final class GraphicMail {

	/**
	 * The parts named so far, by their name: the file's path, its type and its name.
	 *
	 * From 1.11.0 the graphic's own type too, which a WebP copy is carried as (#336, D-3273).
	 *
	 * @var array<string, array{0: string, 1: string, 2: string, 3: GraphicType}>
	 */
	private array $parts = array();

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 * @since 1.11.0 What makes a WebP copy the graphic's own type for the email (#336, D-3273); none, it is carried as
	 *               kept, as 1.10.0's wiring builds it.
	 *
	 * @param Closure(): GraphicStore      $store  The graphics' records.
	 * @param Closure(): GraphicFiles      $files  The private folder.
	 * @param (Closure(): MailImages)|null $copies Makes the email's copy.
	 */
	public function __construct( private Closure $store, private Closure $files, private ?Closure $copies = null ) {}

	/**
	 * A graphic's picture for the email being written: its display copy, named by the inline part the email carries, in
	 * a square box of the size given, at the art's own shape (the 1.10.0 walkthrough's N2, D-3132). The inliner gives
	 * every image `height:auto` and `max-width:100%`, so a box of the art's shape is drawn whole in its box, and a mail
	 * app that reads no `object-fit` draws it unstretched. Null where the shop keeps no display copy of it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token   The graphic's token.
	 * @param string $alt     Its alt text.
	 * @param string $classes Its classes.
	 * @param int    $box     The box's side, in CSS pixels.
	 */
	public function img( string $token, string $alt, string $classes, int $box ): ?string {
		$graphic = $this->carried() ? ( $this->store )()->find( $token ) : null;
		if ( null === $graphic ) {
			return null;
		}
		foreach ( $graphic->views() as $type => $file ) {
			$path = ( $this->files )()->found( $file );
			if ( null !== $path ) {
				$name                 = 'cbuild-graphic-' . $token;
				$this->parts[ $name ] = array( $path, $type, $file, $graphic->type );
				$long                 = max( $graphic->width, $graphic->height, 1 );
				return GraphicShown::img( 'cid:' . $name, $alt, $classes, self::side( $graphic->width, $long, $box ), self::side( $graphic->height, $long, $box ) );
			}
		}
		return null;
	}

	/**
	 * Whether core's mailer sends the mail, so `phpmailer_init` adds the part: no callback on `pre_wp_mail`, which
	 * may send it another way, and `wp_mail()` WordPress's own, not a plugin's (wp-includes/pluggable.php:239).
	 */
	private function carried(): bool {
		if ( has_filter( 'pre_wp_mail' ) ) {
			return false;
		}
		$file = ( new ReflectionFunction( 'wp_mail' ) )->getFileName();
		return is_string( $file ) && wp_normalize_path( $file ) === wp_normalize_path( ABSPATH . 'wp-includes/pluggable.php' );
	}

	/**
	 * One side of the art fitted in a box, its longer side the box's: at least a pixel.
	 *
	 * @param int $side The art's side, in pixels.
	 * @param int $long Its longer side.
	 * @param int $box  The box's side.
	 */
	private static function side( int $side, int $long, int $box ): int {
		return max( 1, (int) round( $box * $side / $long ) );
	}

	/**
	 * The mail about to be sent carries each part its body names; the list is emptied.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $mailer WordPress's PHPMailer.
	 */
	public function attach( mixed $mailer ): void {
		$parts       = $this->parts;
		$this->parts = array();
		if ( ! $mailer instanceof PHPMailer ) {
			return;
		}
		foreach ( $parts as $name => [ $path, $type, $file, $own ] ) {
			// WooCommerce prints a line's thumbnail through `wp_kses_post()` (templates/emails/email-order-items.php:80
			// and :166, WooCommerce 11.3.1), which takes off a scheme not in `wp_allowed_protocols()`, a list no filter
			// changes once `wp_loaded` has run (wp-includes/functions.php:7482): the part's name is left bare. The
			// scheme goes back on the part's own name alone (D-3132).
			$mailer->Body = str_replace( 'src="' . $name . '"', 'src="cid:' . $name . '"', $mailer->Body ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own.
			if ( ! str_contains( $mailer->Body, 'cid:' . $name ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own.
				continue;
			}
			// A WebP copy goes as the graphic's own type, where one can be made; else as it is kept (#336, D-3273).
			$copy = GraphicFile::VIEW_TYPE === $type && null !== $this->copies ? ( $this->copies )()->copy( $path, $own ) : null;
			if ( null !== $copy ) {
				$mailer->addStringEmbeddedImage( $copy, $name, $name . '.' . $own->extension(), PHPMailer::ENCODING_BASE64, $own->value );
				continue;
			}
			$mailer->addEmbeddedImage( $path, $name, $file, PHPMailer::ENCODING_BASE64, $type );
		}
	}
}
