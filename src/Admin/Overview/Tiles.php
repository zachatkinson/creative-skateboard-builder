<?php
/**
 * The Overview's four tiles.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\SiteTime;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065): what needs the shop, in four counts, each a heading, a line and a link, in that order for a screen
 * reader. Plain text, no chart. Each line is one sentence with its number in it, which the page draws large, so a
 * language whose plural forms turn on the number has it in front of the translator, and a screen reader reads the
 * number with its words (the 1.14.0 diff audit's A-12). A count that has nothing to say has no number: a check not run
 * yet, and a shop with no kit. Each link is named for its list, so two read out of their tiles are told apart (the
 * rotation read's ROT-A-203).
 *
 * @since 1.14.0
 */
final class Tiles {

	/**
	 * Where a line's number goes: `%s`, or `%1$s` as a translation may write it.
	 */
	private const string FIGURE = '/%(?:1\$)?s/';

	/**
	 * The tiles, in their order.
	 *
	 * @since 1.14.0
	 *
	 * @param int                                                              $approve How many orders have a graphic to approve.
	 * @param array{fixes: int, ran: DateTimeImmutable|null, stale: bool}|null $check The Catalogue check's last run: what it
	 *                                                                  found to fix, when, and whether it is out of date;
	 *                                                                  null where it has not run.
	 * @param int                                                              $kits    How many kits the shop has.
	 * @param int                                                              $own     How many of them differ from the shop's defaults.
	 * @param int                                                              $decks   How many decks take a shopper's graphic.
	 * @return list<array{id: string, title: string, figure: string, line: string, note: string, link: string, action: string}>
	 */
	public static function of( int $approve, ?array $check, int $kits, int $own, int $decks ): array {
		return array(
			array(
				'id'     => 'graphics',
				'title'  => ListNames::approve(),
				'figure' => PlainNumber::of( $approve ),
				/* translators: %s: how many orders wait, such as 2, which the page draws large. */
				'line'   => _n( '%s order waits for your review', '%s orders wait for your review', $approve, 'creative-skateboard-builder' ),
				'note'   => '',
				'link'   => Links::ordersUrl(),
				'action' => __( 'Review them', 'creative-skateboard-builder' ),
			),
			array(
				'id'     => 'check',
				'title'  => __( 'Catalogue check', 'creative-skateboard-builder' ),
				'figure' => null === $check ? '' : PlainNumber::of( $check['fixes'] ),
				'line'   => self::fixes( $check ),
				'note'   => self::checked( $check ),
				'link'   => CheckScreen::url(),
				'action' => null === $check ? __( 'Run it', 'creative-skateboard-builder' ) : __( 'Open it', 'creative-skateboard-builder' ),
			),
			array(
				'id'     => 'kits',
				'title'  => __( 'Kits', 'creative-skateboard-builder' ),
				'figure' => 0 === $kits ? '' : PlainNumber::of( $kits ),
				'line'   => self::kits( $kits ),
				'note'   => self::own( $kits, $own ),
				'link'   => Links::kitsUrl(),
				'action' => __( 'List the kits', 'creative-skateboard-builder' ),
			),
			array(
				'id'     => 'decks',
				'title'  => ListNames::decks(),
				'figure' => PlainNumber::of( $decks ),
				/* translators: %s: how many decks take a shopper's graphic, such as 4, which the page draws large. */
				'line'   => _n( '%s deck takes a shopper\'s own graphic', '%s decks take a shopper\'s own graphic', $decks, 'creative-skateboard-builder' ),
				'note'   => '',
				'link'   => Links::decksUrl(),
				'action' => __( 'List the decks', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * A tile's line as the page draws it, escaped: its words, with its number in their place, large. A line with no
	 * number, or a translation that left the number out, is its words alone, the number before them.
	 *
	 * @since 1.14.0
	 *
	 * @param array{figure: string, line: string} $tile The tile.
	 */
	public static function line( array $tile ): string {
		if ( '' === $tile['figure'] ) {
			return esc_html( $tile['line'] );
		}
		$figure = '<span class="cbuild-overview__figure">' . esc_html( $tile['figure'] ) . '</span>';
		$around = preg_split( self::FIGURE, $tile['line'], 2 );
		if ( ! is_array( $around ) || 2 !== count( $around ) ) {
			return $figure . esc_html( $tile['line'] );
		}
		return esc_html( $around[0] ) . $figure . esc_html( $around[1] );
	}

	/**
	 * The check's line: how many things it found to fix, or that it has not run.
	 *
	 * @param array{fixes: int, ran: DateTimeImmutable|null, stale: bool}|null $check The last run, or null.
	 */
	private static function fixes( ?array $check ): string {
		if ( null === $check ) {
			return __( 'Not run yet', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many things the Catalogue check found to fix, such as 3, which the page draws large. */
		return _n( '%s thing to fix', '%s things to fix', $check['fixes'], 'creative-skateboard-builder' );
	}

	/**
	 * The kits' line: how many the shop has, or that it has none.
	 *
	 * @param int $kits How many kits the shop has.
	 */
	private static function kits( int $kits ): string {
		if ( 0 === $kits ) {
			return __( 'No kit yet', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many kits the shop has, such as 2, which the page draws large. */
		return _n( '%s kit', '%s kits', $kits, 'creative-skateboard-builder' );
	}

	/**
	 * The check's note: when it ran, or that the shop has changed since. Nothing before a run.
	 *
	 * @param array{fixes: int, ran: DateTimeImmutable|null, stale: bool}|null $check The last run, or null.
	 */
	private static function checked( ?array $check ): string {
		if ( null === $check ) {
			return '';
		}
		if ( $check['stale'] ) {
			return __( 'From a run the shop has changed since', 'creative-skateboard-builder' );
		}
		return null === $check['ran'] ? '' : sprintf(
			/* translators: %s: the day the check last ran, as the site writes dates, such as December 19, 2026. */
			__( 'Run on %s', 'creative-skateboard-builder' ),
			SiteTime::said( $check['ran'] )[0]
		);
	}

	/**
	 * The kits' note: how many set features of their own. Nothing where the shop has no kit.
	 *
	 * @param int $kits How many kits the shop has.
	 * @param int $own  How many of them differ from the shop's defaults.
	 */
	private static function own( int $kits, int $own ): string {
		if ( 0 === $kits ) {
			return '';
		}
		return 0 === $own ? __( 'Each follows the shop\'s features', 'creative-skateboard-builder' ) : sprintf(
			/* translators: %s: how many kits set features of their own, such as 1. */
			_n( '%s sets its own features', '%s set their own features', $own, 'creative-skateboard-builder' ),
			PlainNumber::of( $own )
		);
	}
}
