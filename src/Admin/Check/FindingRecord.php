<?php
/**
 * A finding of the Catalogue check as a record, for the command line and the ability.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Service\CheckFinding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A finding's fields as `wp cbuild check` lists them and the catalogue check ability answers them: its code, part, kit,
 * slot and spec, and the sentence that says it. Each built the row itself, so a field added reached one of them (the
 * 1.11.0 audit's ALL-F-12, D-3421); the ability adds the finding's values.
 *
 * @since 1.11.0
 */
final class FindingRecord {

	/**
	 * The fields' names, in the order `of()` gives them, which the command line shows as its columns.
	 *
	 * @since 1.11.0
	 */
	public const array FIELDS = array( 'code', 'part', 'kit', 'slot', 'spec', 'message' );

	/**
	 * The fields, in the order the command line's columns show them.
	 *
	 * @since 1.11.0
	 *
	 * @param CheckFinding $finding The finding.
	 * @return array{code: string, part: int, kit: int, slot: string, spec: string, message: string}
	 */
	public static function of( CheckFinding $finding ): array {
		return array(
			'code'    => $finding->code,
			'part'    => $finding->part,
			'kit'     => $finding->kit,
			'slot'    => $finding->slot,
			'spec'    => $finding->spec,
			'message' => FindingSentence::of( $finding ),
		);
	}
}
