<?php
/**
 * What the shop's catalogue and settings say of its setup, for the Overview.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4071): the reads the Overview's checklist and tiles need that no other port answers; the Products
 * list's view and the settings' card of kits that differ read them too. One write beside them: whether the shop hid
 * the checklist (`hide()`, D-4072), which `hidden()` reads back, kept here with its read rather than in a port of its
 * own (the 1.14.0 release read's RR-S-5).
 *
 * @since 1.14.0
 */
interface ShopStanding {

	/**
	 * How many decks, in any status but the bin, have Takes your own graphic ticked. Asked by the Overview's tile, and
	 * by the Products list on each load for its view's count, as WordPress counts its own views on each load (the
	 * 1.14.0 diff audit's A-11).
	 *
	 * @since 1.14.0
	 */
	public function decks(): int;

	/**
	 * Whether the shop's settings hold the print lead time, as a save of the settings writes it.
	 *
	 * @since 1.14.0
	 */
	public function lead(): bool;

	/**
	 * Each kit that sets a feature of its own at a value not the shop's default, by its ID: its name, its Build tab's
	 * address, and each such feature with the kit's value (`OwnDifferences`).
	 *
	 * @since 1.14.0
	 *
	 * @return array<int, array{name: string, edit: string, differs: array<string, bool|string>}>
	 */
	public function differing(): array;

	/**
	 * Whether the shop hid "Set up the builder" (D-4072).
	 *
	 * @since 1.14.0
	 */
	public function hidden(): bool;

	/**
	 * Hide "Set up the builder" for the site, or show it again (D-4072).
	 *
	 * @since 1.14.0
	 *
	 * @param bool $hidden Whether it is hidden.
	 */
	public function hide( bool $hidden ): void;
}
