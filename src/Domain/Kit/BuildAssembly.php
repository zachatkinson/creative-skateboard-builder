<?php
/**
 * Whether a build has anything to assemble.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * A deck sold alone has nothing to assemble (walkthrough D-4, D-2771, D-2825). A kit that requires a part besides the
 * deck is a complete board, assembled as the kit decides, as before. A kit of the deck alone, or with the deck required
 * and the rest optional, is a deck until a part besides it is in the build: until then no line offers, charges or
 * names assembly, and the 3D view offers no tricks.
 *
 * @since 1.10.0
 */
final class BuildAssembly {

	/**
	 * Whether a build of these slots has anything to assemble.
	 *
	 * @since 1.10.0
	 *
	 * @param Kit                  $kit    The kit.
	 * @param array<string, mixed> $picked What the build fills, by slot.
	 */
	public static function needed( Kit $kit, array $picked ): bool {
		foreach ( $kit->slots->all() as $slot ) {
			if ( SlotKey::DECK !== $slot->key && $slot->required ) {
				return true;
			}
		}
		return array() !== array_diff_key( $picked, array( SlotKey::DECK => true ) );
	}

	/**
	 * Whether a build of these slots is assembled: as the kit decides, where it has anything to assemble; never where it
	 * has not, whatever was asked.
	 *
	 * @since 1.10.0
	 *
	 * @param Kit                  $kit    The kit.
	 * @param bool|null            $asked  What a request or a link asked for, or null for nothing.
	 * @param array<string, mixed> $picked What the build fills, by slot.
	 */
	public static function of( Kit $kit, ?bool $asked, array $picked ): bool {
		return self::needed( $kit, $picked ) && $kit->assembled( $asked );
	}

	/**
	 * The picks that give a slot a part, a slot asked with no part (0) left out.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, int> $picks The part's ID by slot.
	 * @return array<string, int>
	 */
	public static function filled( array $picks ): array {
		return array_filter( $picks, static fn( int $part ): bool => $part > 0 );
	}

	/**
	 * Who decides assembly for a build of these slots, as its lines say it: the kit's rule, or never where there is
	 * nothing to assemble, so no line offers, charges or names it.
	 *
	 * @since 1.10.0
	 *
	 * @param Kit                  $kit    The kit.
	 * @param array<string, mixed> $picked What the build fills, by slot.
	 */
	public static function rule( Kit $kit, array $picked ): AssemblyChoice {
		return self::needed( $kit, $picked ) ? $kit->settings->assembly : AssemblyChoice::Never;
	}
}
