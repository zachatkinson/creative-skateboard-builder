<?php
/**
 * The graphic's emails, given to WooCommerce's mailer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicApprovedEmail;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicRefusedEmail;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicWaitingEmail;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The three emails join WooCommerce's on `woocommerce_email_classes` (`includes/class-wc-emails.php:339`, WooCommerce
 * 11.3.1), so WooCommerce > Settings > Emails lists them; and the approval's and refusal's actions join its email
 * actions on `woocommerce_email_actions` (`:98`), so its mailer loads when either fires and the emails hear them as
 * `<action>_notification`, as its own hear an order's status. Nothing else of the plugin sends mail (D-2510).
 *
 * WooCommerce's block email editor lists a plugin's email only where the plugin adds it to
 * `woocommerce_transactional_emails_for_block_editor` (`src/Internal/EmailEditor/WCTransactionalEmails/
 * WCTransactionalEmails.php:92`); these keep WooCommerce's classic templates, whose header and footer the shop's email
 * settings style, with the editor on or off.
 *
 * @since 1.10.0
 */
final class GraphicEmailHooks implements Hookable {

	/**
	 * The plugin's actions WooCommerce's mailer hears.
	 *
	 * @since 1.10.0
	 */
	public const array ACTIONS = array( 'cbuild_graphic_approved', 'cbuild_graphic_refused' );

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): PrintTerms     $terms   Nothing here reads it from 1.11.0 (#351, D-3253).
	 * @param Closure(): GraphicReviews $reviews The orders' graphic lines.
	 */
	public function __construct(
		/**
		 * The shop's printing settings, which this release no longer reads: the approved email says the days on the
		 * deck's line alone (#351, D-3253).
		 *
		 * @api 1.10.0's container builds these hooks with it first (`src/Wiring/OrderWiring.php:71` at v1.10.0), and in
		 *      the update's request its code may still run on this class (D-208). It goes in 2.0.0, with the other
		 *      removals.
		 *
		 * @var Closure(): PrintTerms
		 */
		public Closure $terms,
		private Closure $reviews
	) {}

	/**
	 * Hook in.
	 *
	 * @since 1.10.0
	 */
	public function register(): void {
		add_filter( 'woocommerce_email_classes', array( $this, 'emails' ) );
		add_filter( 'woocommerce_email_actions', array( $this, 'actions' ) );
	}

	/**
	 * WooCommerce's emails, with the graphic's three.
	 *
	 * @since 1.10.0
	 *
	 * @since 1.13.0 Each under its ID, which WooCommerce's settings screen can find it by (#385, D-3843).
	 *
	 * @param mixed $emails The emails, by key.
	 * @return mixed
	 */
	public function emails( mixed $emails ): mixed {
		if ( ! is_array( $emails ) ) {
			return $emails;
		}
		$reviews = $this->reviews;
		// The screen shows an email where its key, lowercased, is the section, which the email list's link and the request
		// pass through sanitize_title(): a class name's backslashes are lost there, and its email's screen is empty.
		foreach ( array( new GraphicApprovedEmail(), new GraphicRefusedEmail(), new GraphicWaitingEmail( static fn( int $order ): int => count( $reviews()->lines( $order ) ) ) ) as $email ) {
			$emails[ $email->id ] = $email;
		}
		return $emails;
	}

	/**
	 * WooCommerce's email actions, with the approval's and the refusal's.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $actions The actions.
	 * @return mixed
	 */
	public function actions( mixed $actions ): mixed {
		return is_array( $actions ) ? array_merge( $actions, self::ACTIONS ) : $actions;
	}
}
