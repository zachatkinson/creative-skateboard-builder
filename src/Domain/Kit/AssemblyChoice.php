<?php
/**
 * Who decides whether a kit's build is assembled.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * Who decides assembly (1.5.0, the options audit's B6, D-651): the shopper, as every kit before 1.5.0, with the kit's
 * default first; or the kit, every build assembled or none. The server decides with it whatever a request sends.
 *
 * @since 1.5.0
 */
enum AssemblyChoice: string {

	/**
	 * The shopper adds or removes it, starting from the kit's default.
	 */
	case Shopper = 'shopper';

	/**
	 * Every build is assembled, with the fee.
	 */
	case Always = 'always';

	/**
	 * No build is assembled.
	 */
	case Never = 'never';

	/**
	 * Whether a build is assembled: what was asked, or the kit's default where nothing was, while the shopper
	 * decides; otherwise the kit's choice, whatever was asked.
	 *
	 * @since 1.5.0
	 *
	 * @param bool|null $asked     What a request asked for, or null for nothing.
	 * @param bool      $defaultOn Whether a build starts with assembly on.
	 */
	public function decides( ?bool $asked, bool $defaultOn ): bool {
		if ( self::Shopper === $this ) {
			return $asked ?? $defaultOn;
		}
		return self::Always === $this;
	}

	/**
	 * What a build's line says of assembly, in the builder's summary, the cart and the order: nothing for a kit that
	 * never assembles, as the review says nothing (Cowork's 1.5.0 review, F5, #204); otherwise not added, free or a
	 * fee. The one rule each of those places asks.
	 *
	 * @since 1.6.0
	 *
	 * @param bool $on   Whether the build is assembled.
	 * @param bool $free Whether assembly costs nothing.
	 * @return 'unsaid'|'none'|'free'|'fee'
	 */
	public function said( bool $on, bool $free ): string {
		if ( self::Never === $this ) {
			return 'unsaid';
		}
		if ( ! $on ) {
			return 'none';
		}
		return $free ? 'free' : 'fee';
	}

	/**
	 * Whether the shopper may add or remove it.
	 *
	 * @since 1.5.0
	 */
	public function shopperChooses(): bool {
		return self::Shopper === $this;
	}
}
