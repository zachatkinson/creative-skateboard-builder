<?php
/**
 * The kinds of part a kit's slots hold, named once for the admin and the shopper.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each kind of part's name, "Deck" to "Spacers", in the site's language: the admin's kinds, a new kit's labels and the
 * shopper's steps. A kit keeps the labels it was made with, so a kit made in English said "Deck" to a French shopper
 * while the admin said « Planche » (#448). A label left as the plugin's own English name for its kind is the plugin's
 * word, not the owner's, and is said as the kind; a label the owner typed is kept (D-4293).
 *
 * @since 1.16.0
 */
final class SlotKindWords {

	/**
	 * The plugin's own English name for each kind, as a kit made in English stores it.
	 */
	private const array STORED = array(
		SlotKey::DECK     => 'Deck',
		SlotKey::TRUCKS   => 'Trucks',
		SlotKey::WHEELS   => 'Wheels',
		SlotKey::RISERS   => 'Risers',
		SlotKey::BEARINGS => 'Bearings',
		SlotKey::HARDWARE => 'Hardware',
		SlotKey::GRIP     => 'Grip tape',
		SlotKey::SPACERS  => 'Spacers',
	);

	/**
	 * Each kind's name in the site's language, by slot key.
	 *
	 * @since 1.16.0
	 *
	 * @return array<string, string>
	 */
	public static function names(): array {
		return array(
			SlotKey::DECK     => _x( 'Deck', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => _x( 'Trucks', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => _x( 'Wheels', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => _x( 'Risers', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => _x( 'Bearings', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => _x( 'Hardware', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => _x( 'Grip tape', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
			SlotKey::SPACERS  => _x( 'Spacers', 'a kind of skateboard part, naming a kit slot and the builder step that fills it', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * A slot's label as it is read: its kind's name where the label is the plugin's own name for that kind, else the
	 * label as the owner gave it.
	 *
	 * @since 1.16.0
	 *
	 * @param string $label The label the kit stores.
	 * @param string $slot  The slot's key.
	 */
	public static function said( string $label, string $slot ): string {
		return ( self::STORED[ $slot ] ?? null ) === $label ? self::names()[ $slot ] : $label;
	}
}
