<?php
/**
 * Slot keys a build link keeps for itself.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit saved by 0.4.0 or 0.5.0 may key a slot `step`, `assembly`, `preset` or `review`, which 0.6.0's build link
 * uses for itself and so refuses (D-142). Each such key is renamed `<key>_slot`, counted on (`_2`, `_3`) where that
 * is taken, in the slots and in each preset's picks. The label the shopper reads is kept (D-169).
 *
 * @since 0.6.0
 */
final class ReservedSlotKeys {

	/**
	 * A kit's slots and presets with each reserved key renamed, and what became what; null where none is.
	 *
	 * @since 0.6.0
	 *
	 * @param array<string, mixed>|null $slots   The slots document as stored, decoded.
	 * @param array<string, mixed>|null $presets The presets document as stored, decoded.
	 * @return array{slots: array<string, mixed>, presets: array<string, mixed>|null, renamed: array<string, string>}|null
	 */
	public static function renamed( ?array $slots, ?array $presets ): ?array {
		$list = $slots['slots'] ?? null;
		if ( ! is_array( $list ) ) {
			return null;
		}
		[ $list, $renamed ] = self::renaming( $list );
		if ( array() === $renamed ) {
			return null;
		}
		$slots['slots'] = $list;
		$kept           = $presets['presets'] ?? null;
		if ( is_array( $kept ) ) {
			$presets['presets'] = self::presets( $kept, $renamed );
		}
		return array(
			'slots'   => $slots,
			'presets' => $presets,
			'renamed' => $renamed,
		);
	}

	/**
	 * The slots with each reserved key renamed, and what became what: two slots with the same reserved key each get a
	 * key of their own, and the second is what the presets' picks are renamed to.
	 *
	 * @param array<mixed> $rows The slots.
	 * @return array{array<mixed>, array<string, string>}
	 */
	private static function renaming( array $rows ): array {
		$taken   = self::taken( $rows );
		$renamed = array();
		foreach ( $rows as $at => $slot ) {
			$key = is_array( $slot ) ? self::reserved( $slot ) : null;
			if ( ! is_array( $slot ) || null === $key ) {
				continue;
			}
			$new             = self::free( $key, $taken );
			$taken[]         = $new;
			$renamed[ $key ] = $new;
			$slot['key']     = $new;
			$rows[ $at ]     = $slot;
		}
		return array( $rows, $renamed );
	}

	/**
	 * Every key the slots hold.
	 *
	 * @param array<mixed> $rows The slots.
	 * @return list<string>
	 */
	private static function taken( array $rows ): array {
		$taken = array();
		foreach ( $rows as $slot ) {
			if ( is_array( $slot ) && is_string( $slot['key'] ?? null ) ) {
				$taken[] = $slot['key'];
			}
		}
		return $taken;
	}

	/**
	 * A slot's key where a build link keeps it for itself, or null.
	 *
	 * @param array<mixed> $slot The slot.
	 */
	private static function reserved( array $slot ): ?string {
		$key = $slot['key'] ?? null;
		return is_string( $key ) && isset( Slots::KEPT[ $key ] ) ? $key : null;
	}

	/**
	 * The first of `<key>_slot`, `<key>_slot_2`, `<key>_slot_3` and on that no slot holds.
	 *
	 * @param string       $key   The reserved key.
	 * @param list<string> $taken The keys held.
	 */
	private static function free( string $key, array $taken ): string {
		$new   = $key . '_slot';
		$count = 2;
		while ( in_array( $new, $taken, true ) ) {
			$new = $key . '_slot_' . $count;
			++$count;
		}
		return $new;
	}

	/**
	 * The presets with their picks under the slots' new keys.
	 *
	 * @param array<mixed>          $kept    The presets.
	 * @param array<string, string> $renamed What became what.
	 * @return array<mixed>
	 */
	private static function presets( array $kept, array $renamed ): array {
		foreach ( $kept as $at => $preset ) {
			$was = is_array( $preset ) ? ( $preset['picks'] ?? null ) : null;
			if ( ! is_array( $preset ) || ! is_array( $was ) ) {
				continue;
			}
			$picks = array();
			foreach ( $was as $key => $part ) {
				$picks[ $renamed[ $key ] ?? $key ] = $part;
			}
			$preset['picks'] = $picks;
			$kept[ $at ]     = $preset;
		}
		return $kept;
	}
}
