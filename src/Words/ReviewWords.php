<?php
/**
 * What staff and the shopper are told of a graphic's review and its print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The refusal reasons staff choose from, where they stand, why a decision was not taken, and the order's notes
 * (spec: Proof, rights, approval and the print file (A3); D-2206, D-2207).
 *
 * @since 1.10.0
 */
final class ReviewWords {

	/**
	 * The plugin's own reasons, as kept on a refused line: in English, so each reader puts them in its own language
	 * (`told()`, A4's audit, F4, D-2694).
	 */
	private const string OWN_ART  = 'The graphic uses art you don\'t own or have permission to print.';
	private const string SOFT     = 'The graphic is too low in resolution to print well on the deck.';
	private const string NOT_OURS = 'The graphic shows something the shop doesn\'t print.';

	/**
	 * The reasons staff choose from, as a refused line keeps them: the shop's own, in its own words, or the plugin's
	 * three, in English (D-2694).
	 *
	 * @since 1.10.0
	 *
	 * @param PrintSettings $settings The shop's printing settings.
	 * @return list<string>
	 */
	public static function kept( PrintSettings $settings ): array {
		$own = $settings->reasons();
		return array() !== $own ? $own : array( self::OWN_ART, self::SOFT, self::NOT_OURS );
	}

	/**
	 * A reason as kept, in the language of the request or the email that shows it: the plugin's own translated, the
	 * shop's own as the shop wrote it (D-2694), then as another plugin says it, since the shop writes its own in one
	 * language (the 1.10.0 audit's UX-5, D-2926).
	 *
	 * @since 1.10.0
	 *
	 * @param string $kept The reason as kept.
	 */
	public static function told( string $kept ): string {
		$told = match ( $kept ) {
			self::OWN_ART  => __( 'The graphic uses art you don\'t own or have permission to print.', 'creative-skateboard-builder' ),
			self::SOFT     => __( 'The graphic is too low in resolution to print well on the deck.', 'creative-skateboard-builder' ),
			self::NOT_OURS => __( 'The graphic shows something the shop doesn\'t print.', 'creative-skateboard-builder' ),
			default        => $kept,
		};
		/**
		 * Filter a reason a graphic was refused for, as its reader is told it: staff choosing one on the order screen,
		 * in their language; the shopper in the Graphic refused email, and staff in the order's note, which the shopper
		 * never sees, in the order's.
		 *
		 * @since 1.10.0
		 *
		 * @param string $told The reason in the reader's language: the plugin's own translated, the shop's own as the
		 *                     shop wrote it.
		 * @param string $kept The reason as kept on the order's line: the shop's own words, or the plugin's own in
		 *                     English.
		 */
		$said = apply_filters( 'cbuild_graphic_reason', $told, $kept );
		$said = is_string( $said ) ? wp_strip_all_tags( $said ) : '';
		return '' === $said ? $told : $said;
	}

	/**
	 * The reasons staff choose from, in their language, each by the key the form sends: a hash of the reason as kept, so
	 * a form drawn before the shop changed its reasons sends one that no longer matches, and is refused (A4's audit, F9,
	 * D-2694).
	 *
	 * @since 1.10.0
	 *
	 * @param PrintSettings $settings The shop's printing settings.
	 * @return array<string, string>
	 */
	public static function reasons( PrintSettings $settings ): array {
		$reasons = array();
		foreach ( self::kept( $settings ) as $kept ) {
			$reasons[ self::key( $kept ) ] = self::told( $kept );
		}
		return $reasons;
	}

	/**
	 * The reason as kept that a form's key names, or empty where none does now.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintSettings $settings The shop's printing settings.
	 * @param string        $key      The key sent.
	 */
	public static function chosen( PrintSettings $settings, string $key ): string {
		foreach ( self::kept( $settings ) as $kept ) {
			if ( self::key( $kept ) === $key ) {
				return $kept;
			}
		}
		return '';
	}

	/**
	 * The key a form sends for a reason: 16 hex digits of its SHA-256.
	 *
	 * @since 1.10.0
	 *
	 * @param string $kept The reason as kept.
	 */
	public static function key( string $kept ): string {
		return substr( hash( 'sha256', $kept ), 0, 16 );
	}

	/**
	 * Where a review stands.
	 *
	 * @since 1.10.0
	 *
	 * @param ReviewState $state    The state.
	 * @param bool        $refunded Whether a refusal refunded the deck (D-2692).
	 * @param bool        $byHand   Whether its refund is the shop's to pay back by hand (D-2826).
	 * @param string      $paidBack The day staff marked it paid back, as the shop writes a date, or empty (D-3252).
	 */
	public static function state( ReviewState $state, bool $refunded = true, bool $byHand = false, string $paidBack = '' ): string {
		return match ( true ) {
			ReviewState::Pending === $state  => __( 'Waiting for approval. Nothing prints until you approve it.', 'creative-skateboard-builder' ),
			ReviewState::Approved === $state => __( 'Approved for print.', 'creative-skateboard-builder' ),
			$refunded && $byHand             => '' === $paidBack ? self::paidBack() : PaidBackWords::state( $paidBack ),
			$refunded                        => __( 'Refused, and the deck refunded.', 'creative-skateboard-builder' ),
			default                          => __( 'Refused. Nothing was refunded, as the order isn\'t paid.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * What the workshop is told of a deck that carries the shopper's own graphic, in the Build box and on the assembly
	 * ticket (the 1.10.0 walkthrough's D-3, D-2818): that it is custom printed, where its review stands, as the Your own
	 * graphic box says it, and for an approved one whether its print file is made.
	 *
	 * @since 1.10.0
	 *
	 * @param ReviewState $state    Where the review stands.
	 * @param bool        $refunded Whether a refusal refunded the deck (D-2692).
	 * @param bool        $printed  Whether the line has a print file.
	 * @param bool        $byHand   Whether a refusal's refund is the shop's to pay back by hand (D-2826): then it says
	 *                              so, as the Your own graphic box does (walkthrough D-7, D-3133).
	 * @param string      $paidBack The day staff marked it paid back, as the shop writes a date, or empty (#331,
	 *                              D-3252): then it says when, and stops asking.
	 */
	public static function workshop( ReviewState $state, bool $refunded, bool $printed, bool $byHand = false, string $paidBack = '' ): string {
		$said = array( __( 'The deck is custom printed with the shopper\'s own graphic.', 'creative-skateboard-builder' ), self::state( $state, $refunded, $byHand, $paidBack ) );
		// A refused deck isn't printed, and the shopper is asked to choose another (D-3254): the build's deck waits for it
		// (the pre-audit walkthrough's defect 15, D-3294).
		if ( ReviewState::Refused === $state ) {
			$said[] = __( 'The deck waits for the shopper to choose one of the shop\'s decks or order another graphic.', 'creative-skateboard-builder' );
		}
		if ( ReviewState::Approved === $state ) {
			$said[] = $printed
				? __( 'Its print file is made.', 'creative-skateboard-builder' )
				: __( 'Its print file isn\'t made yet.', 'creative-skateboard-builder' );
		}
		return ListWords::sentencesOf( $said );
	}

	/**
	 * Staff's refusal button, which says what the press does to the deck's money, in the words the box says after it
	 * (D-3161): the refund, where the payment method sends it; the shop paying back by hand, where it can't (D-3133);
	 * and nothing to refund, on an order not paid (D-2692).
	 *
	 * @since 1.10.0
	 *
	 * @param bool $paid   Whether the order is paid.
	 * @param bool $byHand Whether the refund would be recorded but not sent, for staff to pay back.
	 */
	public static function refuse( bool $paid, bool $byHand ): string {
		return match ( true ) {
			! $paid => __( 'Refuse; nothing to refund, as the order isn\'t paid', 'creative-skateboard-builder' ),
			$byHand => __( 'Refuse; pay the shopper back by hand', 'creative-skateboard-builder' ),
			default => __( 'Refuse and refund the deck', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * Why staff's decision was not taken.
	 *
	 * @since 1.10.0
	 *
	 * @param ReviewRefusal $refusal Why.
	 */
	public static function refused( ReviewRefusal $refusal ): string {
		return match ( $refusal ) {
			ReviewRefusal::Missing     => __( 'This order has no such deck with a graphic. Reload the order and try again.', 'creative-skateboard-builder' ),
			ReviewRefusal::Decided     => __( 'This graphic was decided already. Reload the order to see how.', 'creative-skateboard-builder' ),
			ReviewRefusal::NotApproved => __( 'Approve the graphic before its print file is made.', 'creative-skateboard-builder' ),
			ReviewRefusal::NoReason    => __( 'Choose a reason to refuse the graphic.', 'creative-skateboard-builder' ),
			ReviewRefusal::NotRefunded => __( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. Check the order\'s notes, then try again.', 'creative-skateboard-builder' ),
			ReviewRefusal::Busy        => __( 'This graphic is being approved or refused in another window. Reload the order in a moment to see how it went.', 'creative-skateboard-builder' ),
			ReviewRefusal::Ended       => __( 'This order is cancelled, failed or refunded, so its graphic isn\'t printed.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The order's private note for staff once the graphic is approved: of the shopper, not to them, with the deck's
	 * name, as a note stands alone on the order screen (D-3253), without the label "your own graphic" before it; and on an
	 * order not paid, that it goes to print once paid, as the shopper's email says (#349, D-3291; from 1.12.0, Cowork's
	 * 1.11.0 review, #367, D-3712).
	 *
	 * @since 1.10.0
	 *
	 * @param string $deck The deck's name.
	 * @param bool   $paid From 1.12.0, whether the order is paid. True unless given.
	 */
	public static function approved( string $deck, bool $paid = true ): string {
		if ( ! $paid ) {
			/* translators: %s: the deck's name, as its order line has it. */
			return sprintf( __( 'The shopper\'s graphic for %s is approved. It goes to print once the order is paid.', 'creative-skateboard-builder' ), $deck );
		}
		/* translators: %s: the deck's name, as its order line has it. */
		return sprintf( __( 'The shopper\'s graphic for %s is approved and goes to print.', 'creative-skateboard-builder' ), $deck );
	}

	/**
	 * The order's private note for staff once the graphic is refused, of the shopper, not to them (from 1.12.0, #367,
	 * D-3712): what became of the deck's price, and why.
	 *
	 * @since 1.10.0
	 *
	 * @param string $deck     The deck's name.
	 * @param string $reason   Why, as told in the note's language.
	 * @param bool   $refunded Whether the deck was refunded: not on an order not paid (D-2692).
	 * @param bool   $byHand   Whether the refund is recorded but not sent, so the shop pays it back (D-2826).
	 */
	public static function refusedNote( string $deck, string $reason, bool $refunded = true, bool $byHand = false ): string {
		if ( ! $refunded ) {
			/* translators: 1: the deck's name, as its order line has it. 2: why the shop refused the graphic, a sentence. */
			return sprintf( __( 'The shopper\'s graphic for %1$s is refused. Nothing was taken for the deck, so there is nothing to refund. %2$s', 'creative-skateboard-builder' ), $deck, self::given( $reason ) );
		}
		if ( $byHand ) {
			/* translators: 1: the deck's name, as its order line has it. 2: why the shop refused the graphic, a sentence. */
			return sprintf( __( 'The shopper\'s graphic for %1$s is refused, and the deck is to be paid back by hand. %2$s', 'creative-skateboard-builder' ), $deck, self::given( $reason ) );
		}
		/* translators: 1: the deck's name, as its order line has it. 2: why the shop refused the graphic, a sentence. */
		return sprintf( __( 'The shopper\'s graphic for %1$s is refused, and the deck is refunded. %2$s', 'creative-skateboard-builder' ), $deck, self::given( $reason ) );
	}

	/**
	 * The reason a refusal gave, framed as what the shopper was told, since the reason is written to them and the note
	 * is read by staff (the 1.12.0 walkthrough, defect 4, D-3732).
	 *
	 * @param string $reason Why, as told in the note's language; may be empty.
	 */
	private static function given( string $reason ): string {
		/* translators: %s: the reason the shop gave the shopper for refusing their graphic, a sentence, quoted. */
		return '' === $reason ? '' : sprintf( __( 'Reason given to the shopper: “%s”', 'creative-skateboard-builder' ), $reason );
	}

	/**
	 * The order's note for staff where a refusal refunded nothing, as the order isn't paid (D-2692).
	 *
	 * @since 1.10.0
	 */
	public static function unpaid(): string {
		return __( 'Nothing was refunded, as the order isn\'t paid. Take the deck off the order before it is paid.', 'creative-skateboard-builder' );
	}

	/**
	 * The order's note for staff where WooCommerce didn't refund the deck (D-2693).
	 *
	 * @since 1.10.0
	 */
	public static function notRefunded(): string {
		/* translators: %s: what WooCommerce or the payment method said, which may be empty. */
		return __( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. It said: %s', 'creative-skateboard-builder' );
	}

	/**
	 * Where a refusal stands, and the notice once it is made, where the payment method can't send its refund: nothing
	 * was paid back, and staff pay it, then mark it (walkthrough D-7, D-2826; from 1.11.0, D-3176).
	 *
	 * @since 1.10.0
	 */
	public static function paidBack(): string {
		return __( 'Refused. Nothing was paid back, as the payment method can\'t send refunds. Pay the shopper back yourself, then mark it paid back.', 'creative-skateboard-builder' );
	}

	/**
	 * The order's note for staff where the payment's gateway can't send a refusal's refund: from 1.11.0 none is recorded
	 * until staff mark it paid back (D-3176).
	 *
	 * @since 1.10.0
	 */
	public static function byHand(): string {
		/* translators: "Mark as paid back" is the button in the order screen's "Your own graphic box"; word both as they are there. */
		return __( 'The deck isn\'t refunded yet, as the payment method can\'t send refunds. Pay the shopper back yourself, then press Mark as paid back in the Your own graphic box, which records the refund.', 'creative-skateboard-builder' );
	}

	/**
	 * The order's note for staff once the print file's job has run.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintOutcome $outcome How it went.
	 * @param string       $deck    The deck's name.
	 */
	public static function printed( PrintOutcome $outcome, string $deck ): string {
		return match ( $outcome ) {
			/* translators: %s: the deck's name. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			PrintOutcome::Made        => sprintf( __( 'The print file for %s is made. Download it from the Your own graphic box.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. */
			PrintOutcome::NotApproved => sprintf( __( 'No print file was made for %s, as its graphic isn\'t approved.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. */
			PrintOutcome::Missing     => sprintf( __( 'No print file was made for %s: the shopper\'s graphic is gone from the server.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			PrintOutcome::TooLarge    => sprintf( __( 'No print file was made for %s: at this resolution it is too large to make. Lower the print resolution in the settings, then make it again from the Your own graphic box.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			PrintOutcome::Failed      => sprintf( __( 'No print file was made for %s: the server couldn\'t read the graphic or write the file. Make it again from the Your own graphic box.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			PrintOutcome::NoMemory    => sprintf( __( 'No print file was made for %s: the server hasn\'t the memory to make it. Lower the print resolution in the settings, or ask the host for more memory or ImageMagick, then make it again from the Your own graphic box.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. "Free space to keep" is the setting of that name, and "Your own graphic box" the order screen's box; word each as it is there. */
			PrintOutcome::NoSpace     => sprintf( __( 'No print file was made for %s: the server hasn\'t the free space to keep it. Free some space on the host, ask the host for more, or lower Free space to keep in the settings, then make it again from the Your own graphic box.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			PrintOutcome::PastSide    => sprintf( __( 'No print file was made for %s: it is larger than ImageMagick may draw on this server. Lower the print resolution in the settings, or ask the host to raise ImageMagick\'s width and height limits, then make it again from the Your own graphic box. Site Health says what the limits are.', 'creative-skateboard-builder' ), $deck ),
			/* translators: %s: the deck's name. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			PrintOutcome::PastRoom    => sprintf( __( 'No print file was made for %s: it takes more memory and disk space to draw than ImageMagick may use on this server. Lower the print resolution in the settings, or ask the host to raise ImageMagick\'s memory and disk limits, then make it again from the Your own graphic box. Site Health says more.', 'creative-skateboard-builder' ), $deck ),
		};
	}

	/**
	 * The order's note for staff where GD has no room for the print file: why, the file's size and the memory it needs
	 * (D-2504).
	 *
	 * @since 1.10.0
	 *
	 * @param string $deck      The deck's name.
	 * @param int    $width     The file's width in pixels.
	 * @param int    $height    Its height.
	 * @param int    $megabytes The memory it needs, in megabytes.
	 */
	public static function noMemory( string $deck, int $width, int $height, int $megabytes ): string {
		return sprintf(
			/* translators: 1: the deck's name. 2: the print file's size, such as 2,700 by 9,900 pixels. 3: the memory it needs, in megabytes. "Your own graphic box" is the order screen's box of that name; word it as the box is. */
			__( 'No print file was made for %1$s: at %2$s it needs about %3$s MB of memory, more than the server leaves for images. Lower the print resolution in the settings, or ask the host for more memory or ImageMagick, then make it again from the Your own graphic box.', 'creative-skateboard-builder' ),
			$deck,
			PixelWords::by( $width, $height ),
			PlainNumber::of( $megabytes )
		);
	}
}
