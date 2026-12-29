<?php
/**
 * Picks the size of a look the build takes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

use function in_array;

/**
 * Of a look's parts, the one the build takes, among those the engine offers, a size in stock before one sold out
 * (SPEC-CONFIGURATOR, One card per look; D-240):
 *
 * - deck: the width asked, and no other;
 * - trucks: the axle nearest the deck's width;
 * - risers: the thinnest that covers the thickness the wheels ask for, or the thinnest when nothing asks;
 * - hardware: the length nearest the one R4 makes usual, 1 in plus the riser, the longer where two are as near;
 * - grip: the smallest sheet, narrowest and then shortest;
 * - anything else, where the shopper chooses: the size wanted, or the nearest to it.
 *
 * Where sizes are as near, the smaller comes first, and then the first given. It decides nothing about fit itself.
 */
final readonly class SizePicker {

	/**
	 * The slots whose size the build decides.
	 */
	private const array DECIDES = array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::RISERS, SlotKey::HARDWARE, SlotKey::GRIP );

	/**
	 * Ranks a look's sizes once the engine has judged them (D-4128).
	 *
	 * @var JudgedSize
	 */
	private JudgedSize $judged;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param FitEngine $engine The engine.
	 */
	public function __construct( private FitEngine $engine ) {
		$this->judged = new JudgedSize( $engine );
	}

	/**
	 * Whether the build decides a slot's size, so that the shopper never chooses it.
	 *
	 * @since 1.0.0
	 *
	 * @param string $slot The slot's key.
	 */
	public static function decides( string $slot ): bool {
		return in_array( $slot, self::DECIDES, true );
	}

	/**
	 * The option of a look's parts the build takes, or null when the engine offers none of them.
	 *
	 * @since 1.0.0
	 *
	 * @param Kit          $kit    The kit.
	 * @param string       $slot   The slot's key.
	 * @param list<Part>   $parts  The look's parts, narrowed to the choices made.
	 * @param Picks        $build  The build so far.
	 * @param Measure|null $wanted For a deck, the width asked; where the shopper chooses, the size their chip or the
	 *                             recommendation wants.
	 */
	public function pick( Kit $kit, string $slot, array $parts, Picks $build, ?Measure $wanted = null ): ?Option {
		return $this->judged->among( $slot, $this->engine->options( $kit, $slot, $build, $parts )->offered, $wanted, $this->judged->target( $kit, $slot, $build, $wanted ) );
	}
}
