<?php
/**
 * Which kit "Build a complete with this deck" opens, and with what.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\CartKit;
use CreativeBranding\SkateboardBuilder\Service\PartSlotsOf;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What StartButton decides from the kits, the product's ID and its variations' IDs: the kit and part the button opens,
 * the button a shop's filter answered with, read back, and each variation's own address. StartButton reads the
 * product and prints the button through WordPress, so this is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `StartButton::start()`, `::taking()`, `::starts()` and part of `::place()`.
 */
final class StartChoice {

	/**
	 * The kit and the part the button opens, or null where no kit offers the product or a variation of it first.
	 *
	 * @since 1.9.0
	 *
	 * @param Kits       $every    The kits.
	 * @param int        $product  The product's ID.
	 * @param array<int> $children Its variations' IDs.
	 * @return array{kit: int, part: int, slot: string}|null
	 */
	public static function first( Kits $every, int $product, array $children ): ?array {
		$ids  = array( $product, ...$children );
		$kits = self::taking( $every, $product );
		foreach ( KitOrder::sort( array_keys( $kits ) ) as $kit ) {
			$slot = $kits[ $kit ];
			foreach ( $every->offered( $kit, $slot ) as $part ) {
				if ( $part->inStock && in_array( $part->id, $ids, true ) ) {
					return array(
						'kit'  => $kit,
						'part' => $part->id,
						'slot' => $slot->key,
					);
				}
			}
		}
		return null;
	}

	/**
	 * The button a shop's filter answered with, read: a kit a visitor may see, its slot (the one named, else its
	 * first), a part, words and a hook; or null where any is missing. From 1.13.0 the step it opens on, where it names
	 * one of the kit's slots, else empty: the step after the part's, as before (#373, D-3808).
	 *
	 * @since 1.9.0
	 * @since 1.13.0 Reads `step`, and `alone`: deck-alone mode, where it is true (#374, D-3812).
	 *
	 * @param mixed $said What `cbuild_start_button` returned.
	 * @param Kits  $kits The kits.
	 * @return array{kit: int, read: Kit, slot: Slot, part: int, text: string, hook: string, priority: int, step: string, alone: bool}|null
	 */
	public static function chosen( mixed $said, Kits $kits ): ?array {
		$said = is_array( $said ) ? $said : array();
		$kit  = Cast::int( $said['kit'] ?? null );
		$part = Cast::int( $said['part'] ?? null );
		$text = wp_strip_all_tags( Cast::str( $said['text'] ?? null ) );
		$hook = Cast::str( $said['hook'] ?? null );
		$read = $kit > 0 ? CartKit::of( $kits, $kit ) : null;
		if ( null === $read || $part < 1 || '' === $text || '' === $hook ) {
			return null;
		}
		// A kit has a slot at least: its document is refused without one.
		$slot = $read->slots->get( Cast::str( $said['slot'] ?? null ) ) ?? $read->slots->all()[0];
		return array(
			'kit'      => $kit,
			'read'     => $read,
			'slot'     => $slot,
			'part'     => $part,
			'text'     => $text,
			'hook'     => $hook,
			'priority' => Cast::int( $said['priority'] ?? 10 ),
			'step'     => $read->slots->get( Cast::str( $said['step'] ?? null ) )->key ?? '',
			'alone'    => true === ( $said['alone'] ?? null ),
		);
	}

	/**
	 * On a variable product's page, the builder's link for each of its variations the slot offers in stock, by ID.
	 *
	 * @since 1.9.0
	 *
	 * @param Kits       $every    The kits.
	 * @param array<int> $children The product's variations' IDs.
	 * @param int        $kit      The kit product's ID.
	 * @param Slot       $slot     The slot the deck is picked in.
	 * @param Kit        $read     The kit.
	 * @param string     $base     The builder's address for the kit.
	 * @param string     $step     From 1.13.0, the step each link opens on, where the filter names one, or empty
	 *                             (#373, D-3808): written as the simple deck's button writes it (the whole read's F6-5).
	 * @return array<int, string>
	 */
	public static function variations( Kits $every, array $children, int $kit, Slot $slot, Kit $read, string $base, string $step = '' ): array {
		$starts = array();
		foreach ( $every->offered( $kit, $slot ) as $part ) {
			if ( $part->inStock && in_array( $part->id, $children, true ) ) {
				$link                = ( new BuildLink() )->pick( $slot->key, $part->id );
				$starts[ $part->id ] = ( '' === $step ? $link : $link->at( $step ) )->address( $base, $read->slots );
			}
		}
		return $starts;
	}

	/**
	 * The first slot of each kit that may start with the product, by the kit's ID: each kit is read once, as every kit
	 * is (S12-7). A kit a visitor may not see, with no slot, or whose Show "Build a complete with this deck" on its
	 * parts' pages is off, is passed over, and the next that offers the part places it (#115, D-349). Asked of the
	 * product, its variations are in its categories, brands and attributes; a kit that takes it in its first slot then
	 * finds its parts among what is kept of the slot's, with no product read (the auditor's M10 review, 4).
	 *
	 * @param Kits $every   The kits.
	 * @param int  $product The product's ID.
	 * @return array<int, Slot>
	 */
	private static function taking( Kits $every, int $product ): array {
		$slots = PartSlotsOf::kits( $every );
		if ( null !== $slots ) {
			// Each kit's first slot alone, the kits asked whether they are public in one read and the product loaded once
			// (PERF-8, D-1776): the kits were read again one by one, and every slot of each was tried.
			return PartSlotsOf::starting( $slots, $every->all(), $product );
		}
		$kits = array();
		foreach ( $every->all() as $kit => $listed ) {
			$read = $listed['kit'];
			$slot = $read->slots->all()[0] ?? null;
			if ( null !== $slot && $read->settings->startButton && $every->isPublic( $kit ) && in_array( $slot->key, $every->slotsOf( $product, $read ), true ) ) {
				$kits[ $kit ] = $slot;
			}
		}
		return $kits;
	}
}
