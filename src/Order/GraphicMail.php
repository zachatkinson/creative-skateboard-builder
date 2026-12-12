<?php
/**
 * The shopper's own graphic, carried inside an order's email.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use PHPMailer\PHPMailer\PHPMailer;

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
 *
 * @since 1.10.0
 */
final class GraphicMail {

	/**
	 * The parts named so far, by their name: the file's path, its type and its name.
	 *
	 * @var array<string, array{0: string, 1: string, 2: string}>
	 */
	private array $parts = array();

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicStore $store The graphics' records.
	 * @param Closure(): GraphicFiles $files The private folder.
	 */
	public function __construct( private Closure $store, private Closure $files ) {}

	/**
	 * The `cid:` address of a graphic's display copy, to be carried by the email being written, or null where the shop
	 * keeps no display copy of it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function cid( string $token ): ?string {
		$graphic = ( $this->store )()->find( $token );
		foreach ( null === $graphic ? array() : $graphic->views() as $type => $file ) {
			$path = ( $this->files )()->found( $file );
			if ( null !== $path ) {
				$name                 = 'cbuild-graphic-' . $token;
				$this->parts[ $name ] = array( $path, $type, $file );
				return 'cid:' . $name;
			}
		}
		return null;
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
		foreach ( $parts as $name => [ $path, $type, $file ] ) {
			if ( str_contains( $mailer->Body, 'cid:' . $name ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own.
				$mailer->addEmbeddedImage( $path, $name, $file, PHPMailer::ENCODING_BASE64, $type );
			}
		}
	}
}
