<?php
/**
 * The step a shelf's cards are for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

/**
 * What picks the part each card on a step shows: the kit, the slot, the build so far and the sizes it asks for.
 *
 * @since 1.7.0
 */
final readonly class ShelfStep {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kit          $kit    The kit.
	 * @param string       $slot   The step's slot.
	 * @param Picks        $build  The build so far.
	 * @param SpecKey|null $spec   The slot's size spec, whose sizes each card lists.
	 * @param Measure|null $width  The deck width asked, on decks.
	 * @param Measure|null $wanted The size the cards show where the build doesn't decide it.
	 * @param bool         $every  From 1.13.0, whether every width's decks are asked (#381).
	 */
	public function __construct(
		public Kit $kit,
		public string $slot,
		public Picks $build,
		public ?SpecKey $spec,
		public ?Measure $width,
		public ?Measure $wanted,
		public bool $every = false
	) {}
}
