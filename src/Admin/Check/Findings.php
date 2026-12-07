<?php
/**
 * A Catalogue check run's findings, in the tab's lists.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\FindingParts;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use CreativeBranding\SkateboardBuilder\Service\SceneOnly;
use CreativeBranding\SkateboardBuilder\Service\ThingsToFix;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A run's findings sorted into the lists the tab shows, each in the order the check found them.
 *
 * The things to fix are counted as Site Health and WP-CLI count them, by the one rule (D-485, D-532, D-1168). The rest
 * are listed apart, each cut at its own length, so on a large catalogue they don't fill the page after what keeps a
 * part out (Cowork's M7 review, F4; D-211): parts with no layer image, sizes only the 3D view assumes (each part's one
 * finding, naming every size it leaves out; F52, #191, D-633), variations that share a card (D-281), parts the shop
 * keeps out on purpose (#116), and mixed packs whose faces fall back (D-1903), with, from 1.9.0, wheels whose photos
 * give no face (D-2197).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `CheckScreen::render()`.
 */
final readonly class Findings {

	/**
	 * The name `lists()` and `listed()` give the list of what keeps a part out, or offers it by the wrong figure.
	 *
	 * @since 1.7.0
	 */
	public const string FIXES = 'fixes';

	/**
	 * The name `lists()` and `listed()` give the list of parts the picture draws with no layer image.
	 *
	 * @since 1.7.0
	 */
	public const string LAYERS = 'layers';

	/**
	 * The name `lists()` and `listed()` give the list of sizes only the 3D view assumes.
	 *
	 * @since 1.7.0
	 */
	public const string SCENES = 'scenes';

	/**
	 * The name `lists()` and `listed()` give the list of variations that share a card.
	 *
	 * @since 1.7.0
	 */
	public const string LOOKS = 'looks';

	/**
	 * The name `lists()` and `listed()` give the list of parts the shop keeps out of the builder.
	 *
	 * @since 1.7.0
	 */
	public const string OUT = 'out';

	/**
	 * The lists.
	 *
	 * @param list<CheckFinding> $fixes  What keeps a part out, or offers it by the wrong figure.
	 * @param list<CheckFinding> $layers Parts the picture draws with no layer image.
	 * @param list<CheckFinding> $scenes Sizes only the 3D view assumes, one finding a part in a kit's slot.
	 * @param list<CheckFinding> $looks  Variations that share a card.
	 * @param list<CheckFinding> $out    Parts the shop keeps out of the builder.
	 * @param list<CheckFinding> $packs  Mixed packs whose faces fall back, from 1.8.0, and from 1.9.0 wheels whose
	 *                                   photos give no face (D-2197).
	 */
	private function __construct(
		public array $fixes,
		public array $layers,
		public array $scenes,
		public array $looks,
		public array $out,
		public array $packs = array(),
	) {}

	/**
	 * A run's findings, sorted.
	 *
	 * @since 1.7.0
	 *
	 * @param list<CheckFinding> $found What the run found.
	 */
	public static function of( array $found ): self {
		return new self(
			ThingsToFix::among( $found ),
			self::coded( $found, CatalogueCheck::LAYER_MISSING ),
			self::grouped( array_filter( $found, static fn( CheckFinding $finding ): bool => SceneOnly::is( $finding ) ) ),
			self::coded( $found, CatalogueCheck::LOOK_SHARED ),
			self::coded( $found, CatalogueCheck::NOT_OFFERED ),
			// From 1.9.0, with the wheels whose photos give no face, after them: the 3D view's plain faces (D-2197).
			array_values( array_filter( $found, static fn( CheckFinding $finding ): bool => in_array( $finding->code, array( PackFaces::FALLS_BACK, WheelFaceFindings::REFUSED ), true ) ) ),
		);
	}

	/**
	 * The findings of one code, in their order.
	 *
	 * @param list<CheckFinding> $found The findings.
	 * @param string             $code  The code.
	 * @return list<CheckFinding>
	 */
	private static function coded( array $found, string $code ): array {
		return array_values( array_filter( $found, static fn( CheckFinding $finding ): bool => $code === $finding->code ) );
	}

	/**
	 * Every finding, in the lists' order, as the kit's one table lists them (D-633).
	 *
	 * @since 1.7.0
	 *
	 * @return list<CheckFinding>
	 */
	public function all(): array {
		return array_merge( ...array_values( $this->lists() ) );
	}

	/**
	 * Each list by its name, in the tab's order: which list a finding is in, said once (the cohesion review's C-59).
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, list<CheckFinding>>
	 */
	public function lists(): array {
		return array(
			self::FIXES    => $this->fixes,
			self::LAYERS   => $this->layers,
			self::SCENES   => $this->scenes,
			self::LOOKS    => $this->looks,
			self::OUT      => $this->out,
			PackList::NAME => $this->packs,
		);
	}

	/**
	 * Each list's rows as far as the page lists them, and how many more it holds.
	 *
	 * @since 1.7.0
	 *
	 * @template Row
	 * @param \Closure(list<CheckFinding>): list<Row> $rows Makes the rows of the findings listed.
	 * @param int                                     $most The most rows a list shows.
	 * @return array<string, array{rows: list<Row>, more: int}>
	 */
	public function listed( \Closure $rows, int $most ): array {
		return array_map(
			static fn( array $findings ): array => array(
				'rows' => $rows( array_slice( $findings, 0, $most ) ),
				'more' => max( 0, count( $findings ) - $most ),
			),
			$this->lists()
		);
	}

	/**
	 * How many findings are not things to fix: the rows the table's Kind filter leaves out as it opens (the
	 * walkthrough's #19).
	 *
	 * @since 1.7.0
	 */
	public function others(): int {
		return count( $this->layers ) + count( $this->scenes ) + count( $this->looks ) + count( $this->out ) + count( $this->packs );
	}

	/**
	 * How many parts have no layer image: the parts, not the kits' slots they are missing in.
	 *
	 * @since 1.7.0
	 */
	public function unlaid(): int {
		return FindingParts::count( $this->layers );
	}

	/**
	 * The sizes only the 3D view assumes, one finding for each part in each kit's slot, naming every size it leaves out
	 * (F52, D-633).
	 *
	 * @param array<CheckFinding> $found The findings, each one size, by any keys: only their order is read.
	 * @return list<CheckFinding>
	 */
	private static function grouped( array $found ): array {
		$groups = array();
		foreach ( $found as $finding ) {
			$at                       = implode( '|', array( $finding->part, $finding->kit, $finding->slot ) );
			$groups[ $at ]          ??= array(
				'finding' => $finding,
				'specs'   => array(),
			);
			$groups[ $at ]['specs'][] = $finding->spec;
		}
		return array_values(
			array_map(
				static fn( array $group ): CheckFinding => new CheckFinding(
					$group['finding']->code,
					$group['finding']->part,
					$group['finding']->kit,
					$group['finding']->slot,
					$group['finding']->spec,
					array_merge( $group['finding']->values, array( 'specs' => implode( ',', array_unique( $group['specs'] ) ) ) )
				),
				$groups
			)
		);
	}
}
