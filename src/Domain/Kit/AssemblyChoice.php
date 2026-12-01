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
	 * Whether the shopper may add or remove it.
	 *
	 * @since 1.5.0
	 */
	public function shopperChooses(): bool {
		return self::Shopper === $this;
	}
}
