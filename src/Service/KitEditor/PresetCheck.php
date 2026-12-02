<?php
/**
 * Whether the kit that will be in force accepts the presets sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Preset;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Presets are held to the slots and rules that will be in force once the save is done, and are saved only when the
 * rules accept every one (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class PresetCheck {

	/**
	 * An assembly document that reads, for building a kit to hold presets to when the kit's own was refused: the
	 * rules do not read it.
	 *
	 * @since 1.7.0
	 */
	public const NO_ASSEMBLY = array(
		'schema_version' => 1,
		'default_on'     => false,
		'fee'            => '0',
	);

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits    $kits    Finds the parts a slot's sources take.
	 * @param Reading $reading Reads the documents.
	 */
	public function __construct( private Kits $kits, private Reading $reading ) {}

	/**
	 * The presets document from the tab's rows, what is wrong with it, the parts its slots no longer offer, and each
	 * slot's parts as they were asked for. Presets sent as they are stored, whose only fault is a part their slot
	 * doesn't offer now (the shop hid it, or it can't be bought), are not a failed save: nothing in them changed, and
	 * they stay as they are, so no document is given. The tab names each such part instead (issue #62). An edited
	 * preset is held to the slots as before.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed>                             $rows    The rows sent.
	 * @param array<string, mixed>|null                $stored  The presets as stored.
	 * @param array<string, array<string, mixed>|null> $inForce The slots, rules and assembly that will be stored.
	 * @return array{0: array{schema_version: int, presets: list<array<string, mixed>>}|null, 1: list<array{document: string, code: string, path: string, values: array<string, string>}>, 2: list<array{path: string, values: array<string, string>}>, 3: array<string, list<Part>>}
	 */
	public function check( array $rows, ?array $stored, array $inForce ): array {
		$parts     = array();
		$unoffered = array();
		$presets   = PresetsDocument::from( $rows );
		$found     = Reading::rows( KitEditor::PRESETS, $presets, 'presets', static fn( Fields $row ): Preset => Preset::fromFields( $row ) );
		if ( array() === $found && array() !== $presets['presets'] ) {
			$found = $this->accepted( $presets, $inForce, $parts );
		}
		$saving = $presets;
		if ( array() !== $found && $stored === $presets && array( KitEditor::NOT_IN_SLOT ) === array_unique( array_column( $found, 'code' ) ) ) {
			foreach ( $found as $problem ) {
				$unoffered[] = array(
					'path'   => $problem['path'],
					'values' => $problem['values'],
				);
			}
			$saving = null;
			$found  = array();
		}
		return array( $saving, $this->reading->held( KitEditor::PRESETS, $presets, $found ), $unoffered, $parts );
	}

	/**
	 * Whether the kit that will be in force accepts every preset: each names its slots' parts, fills what a build
	 * must, and holds no part the rules block. A part that is sold out is let through: stock comes and goes, and
	 * the Catalogue check and the builder say so when it is.
	 *
	 * @param array<string, mixed>                     $presets The presets document.
	 * @param array<string, array<string, mixed>|null> $inForce The slots, rules and assembly that will be stored.
	 * @param array<string, list<Part>>                $parts   Each slot's parts, filled as they are asked for.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	private function accepted( array $presets, array $inForce, array &$parts ): array {
		$key = KitEditor::PRESETS;
		if ( null === $inForce[ KitEditor::SLOTS ] ) {
			return array( Reading::problem( $key, KitEditor::NO_SLOTS, 'presets' ) );
		}
		try {
			$kit = Kit::fromDocuments( $inForce[ KitEditor::SLOTS ], $inForce[ KitEditor::RULES ] ?? RuleSettings::DEFAULTS, $presets, self::NO_ASSEMBLY );
		} catch ( InvalidDocument $refused ) {
			return array( Reading::problem( $key, $refused->reason->value, $refused->path ) );
		}

		$found     = array();
		$validator = new BuildValidator( FitEngine::standard() );
		foreach ( $kit->presets as $at => $preset ) {
			$picks = Picks::none();
			$ids   = array();
			foreach ( $kit->slots->all() as $slot ) {
				$parts[ $slot->key ] ??= $this->kits->parts( $slot->sources );
				$ids[ $slot->key ]     = array_map( static fn( Part $part ): int => $part->id, $parts[ $slot->key ] );
			}
			foreach ( $preset->picks as $slot => $id ) {
				$at_  = array_search( $id, $ids[ $slot ], true );
				$path = 'presets[' . $at . '].picks.' . $slot;
				if ( false === $at_ ) {
					$found[] = Reading::problem( $key, KitEditor::NOT_IN_SLOT, $path, self::named( $preset->name, $slot, $id ) );
					continue;
				}
				$picks = $picks->with( $slot, $parts[ $slot ][ $at_ ] );
			}
			// The validator names a misfit from both sides, the deck and the trucks that do not fit it. It is said
			// once, of the part picked later, as the builder's steps would meet it.
			$misfits = array();
			foreach ( $validator->validate( $kit, $picks, $ids )->problems as $problem ) {
				// A blocked part alone has findings, and it always names its part.
				foreach ( $problem->findings as $finding ) {
					// A message belongs to one rule, so it names the misfit.
					$misfits[ $finding->code->value ] = Reading::problem(
						$key,
						KitEditor::BLOCKED,
						'presets[' . $at . '].picks.' . $problem->slot,
						self::named( $preset->name, $problem->slot, $problem->part ) + array(
							'rule'    => $finding->rule->value,
							'message' => $finding->code->value,
						)
					);
				}
			}
			$found = array( ...$found, ...array_values( $misfits ) );
		}
		return $found;
	}

	/**
	 * The values a refused preset's words need.
	 *
	 * @param string $preset The preset's name.
	 * @param string $slot   The slot's key.
	 * @param ?int   $part   The part's ID; none where the problem names no part.
	 * @return array{preset: string, slot: string, part: string}
	 */
	private static function named( string $preset, string $slot, ?int $part ): array {
		return array(
			'preset' => $preset,
			'slot'   => $slot,
			'part'   => (string) $part,
		);
	}
}
