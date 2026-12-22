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
 * #391 (D-4065): what needs the shop, in four counts, each a heading, a figure, a line and a link, in that order for a
 * screen reader. Plain text, no chart.
 *
 * @since 1.14.0
 */
final class Tiles {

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
	 * @return list<array{id: string, title: string, figure: string, line: string, link: string, action: string}>
	 */
	public static function of( int $approve, ?array $check, int $kits, int $own, int $decks ): array {
		return array(
			array(
				'id'     => 'graphics',
				'title'  => __( 'Graphics to approve', 'creative-skateboard-builder' ),
				'figure' => PlainNumber::of( $approve ),
				/* translators: the line under how many orders wait, such as 2. */
				'line'   => _n( 'order waits for your review', 'orders wait for your review', $approve, 'creative-skateboard-builder' ),
				'link'   => Links::ordersUrl(),
				'action' => __( 'Review them', 'creative-skateboard-builder' ),
			),
			array(
				'id'     => 'check',
				'title'  => __( 'Catalogue check', 'creative-skateboard-builder' ),
				'figure' => null === $check ? '0' : PlainNumber::of( $check['fixes'] ),
				'line'   => self::checked( $check ),
				'link'   => CheckScreen::url(),
				'action' => null === $check ? __( 'Run it', 'creative-skateboard-builder' ) : __( 'Open it', 'creative-skateboard-builder' ),
			),
			array(
				'id'     => 'kits',
				'title'  => __( 'Kits', 'creative-skateboard-builder' ),
				'figure' => PlainNumber::of( $kits ),
				'line'   => 0 === $own ? __( 'Each follows the shop\'s features', 'creative-skateboard-builder' ) : sprintf(
					/* translators: %s: how many kits set features of their own, such as 1. */
					_n( '%s sets its own features', '%s set their own features', $own, 'creative-skateboard-builder' ),
					PlainNumber::of( $own )
				),
				'link'   => Links::kitsUrl(),
				'action' => __( 'List them', 'creative-skateboard-builder' ),
			),
			array(
				'id'     => 'decks',
				'title'  => __( 'Decks that take a graphic', 'creative-skateboard-builder' ),
				'figure' => PlainNumber::of( $decks ),
				/* translators: the line under how many decks take a shopper's graphic, such as 4. */
				'line'   => _n( 'deck takes a shopper\'s own graphic', 'decks take a shopper\'s own graphic', $decks, 'creative-skateboard-builder' ),
				'link'   => Links::decksUrl(),
				'action' => __( 'List them', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * The check's line: not run, what it found and when, or that it is out of date.
	 *
	 * @param array{fixes: int, ran: DateTimeImmutable|null, stale: bool}|null $check The last run, or null.
	 */
	private static function checked( ?array $check ): string {
		if ( null === $check ) {
			return __( 'Not run yet', 'creative-skateboard-builder' );
		}
		if ( $check['stale'] ) {
			return __( 'Things to fix, from a run the shop has changed since', 'creative-skateboard-builder' );
		}
		return null === $check['ran'] ? __( 'Things to fix', 'creative-skateboard-builder' ) : sprintf(
			/* translators: %s: the day the check last ran, as the site writes dates, such as December 19, 2026. */
			__( 'Things to fix, run on %s', 'creative-skateboard-builder' ),
			SiteTime::said( $check['ran'] )[0]
		);
	}
}
