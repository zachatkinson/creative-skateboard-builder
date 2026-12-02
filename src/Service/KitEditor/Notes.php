<?php
/**
 * What to know of the kit as it will stand once saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A note is not a refusal: it tells the owner what the kit will do once saved, as the Build tab says it after the
 * save (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class Notes {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits $kits Finds the parts a slot's sources take.
	 */
	public function __construct( private Kits $kits ) {}

	/**
	 * What to know of the kit as it will stand: in each slot that takes more than one unit, how many of its parts
	 * give no set size (R7). None while the kit has no slots that read.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, array<string, mixed>|null> $inForce The slots, rules and assembly that will be stored.
	 * @param array<string, list<Part>>                $parts   Each slot's parts, where the presets asked for them.
	 * @return list<array{code: string, slot: string, count: int}>
	 */
	public function of( array $inForce, array $parts ): array {
		try {
			// A kit with no slots stored or sent does not read, and has nothing to count.
			$kit = Kit::fromDocuments(
				$inForce[ KitEditor::SLOTS ],
				RuleSettings::DEFAULTS,
				array(
					'schema_version' => 1,
					'presets'        => array(),
				),
				PresetCheck::NO_ASSEMBLY
			);
		} catch ( InvalidDocument ) {
			return array();
		}
		$engine = FitEngine::standard();
		$notes  = array();
		foreach ( $kit->slots->all() as $slot ) {
			if ( 1 === $slot->units ) {
				continue;
			}
			$count = 0;
			foreach ( $parts[ $slot->key ] ?? $this->kits->parts( $slot->sources ) as $part ) {
				$count += null === $engine->quantity( $kit, $slot->key, $part ) ? 1 : 0;
			}
			if ( $count > 0 ) {
				$notes[] = array(
					'code'  => KitEditor::SET_SIZE,
					'slot'  => $slot->key,
					'count' => $count,
				);
			}
		}
		return $notes;
	}
}
