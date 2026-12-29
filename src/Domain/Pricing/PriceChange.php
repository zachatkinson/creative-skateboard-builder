<?php
/**
 * What picking a part does to the total.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Pricing;

/**
 * What picking a part does to the total, against the part its step counts: the kind a card's change is said by. The
 * value is what the state route carries (`options[].delta.kind`), said once here (FRT-405).
 *
 * @since 1.14.0
 */
enum PriceChange: string {

	// No change to say: the step's part is not priced against it.
	case None = 'none';

	// It takes something off the total.
	case Less = 'less';

	// It costs the same as the part counted.
	case Free = 'free';

	// It adds to the total.
	case More = 'more';

	// It is the part the total counts already.
	case Included = 'included';

	/**
	 * The kind of a change.
	 *
	 * @since 1.14.0
	 *
	 * @param int|null $change  What picking the part changes the total by, in minor units, or null where it is not
	 *                          priced against the step's part.
	 * @param bool     $counted Whether the part is the one the total counts already.
	 */
	public static function of( ?int $change, bool $counted ): self {
		if ( null === $change ) {
			return self::None;
		}
		if ( $counted ) {
			return self::Included;
		}
		return match ( true ) {
			$change < 0 => self::Less,
			$change > 0 => self::More,
			default     => self::Free,
		};
	}
}
