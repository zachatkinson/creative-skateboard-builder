<?php
/**
 * The check's lists, as the page draws them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The check's six lists, each with its heading, its intro, its rows, how many more it does not list, its last
 * column's heading, and whether its parts can be picked and offered again (D-633). The template held them as its own
 * data and decided the Pick column by a list's id (the 1.14.0 audit's FRT-509, m23's F7-5); they are said here.
 *
 * @since 1.14.0
 */
final class CheckLists {

	/**
	 * The lists, in the page's order.
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, array{rows: list<array{kit: string, about: string, link: string, says: string, part: int}>, more: int}> $lists  Each list by `Findings`' names.
	 * @param int                                                                                                                   $unlaid How many parts the picture draws have no layer image.
	 * @return list<array{id: string, heading: string, intro: string, rows: list<array{kit: string, about: string, link: string, says: string, part: int}>, more: int, column: string, pick: bool}>
	 */
	public static function of( array $lists, int $unlaid ): array {
		$fix  = __( 'What to fix', 'creative-skateboard-builder' );
		$says = __( 'What it says', 'creative-skateboard-builder' );
		$list = static fn( string $id, string $heading, string $intro, string $name, string $column, bool $pick = false ): array => array(
			'id'      => $id,
			'heading' => $heading,
			'intro'   => $intro,
			'rows'    => $lists[ $name ]['rows'] ?? array(),
			'more'    => $lists[ $name ]['more'] ?? 0,
			'column'  => $column,
			'pick'    => $pick,
		);
		return array(
			$list( 'cbuild-found', __( 'What it found', 'creative-skateboard-builder' ), '', 'fixes', $fix ),
			$list( 'cbuild-unlaid', __( 'Parts with no layer image', 'creative-skateboard-builder' ), CheckResultWords::unlaid( $unlaid ), 'layers', $fix ),
			$list( 'cbuild-scene', __( 'Sizes the 3D view assumes', 'creative-skateboard-builder' ), __( 'These parts leave out a size the 3D view draws, so it draws the usual one. Each is still offered, and needs no fix. Fill the size in on its Part specs to draw the part as it is.', 'creative-skateboard-builder' ), 'scenes', $says ),
			$list( 'cbuild-shared', __( 'Variations that share a card', 'creative-skateboard-builder' ), __( 'The builder shows a product\'s variations that share a photo and a layer image as one card, and asks for what tells them apart after the pick. Give a variation a photo of its own to give it a card of its own.', 'creative-skateboard-builder' ), 'looks', $says ),
			// Parts kept out on purpose can be picked and offered again, a box each (D-633).
			$list( 'cbuild-kept', __( 'Parts kept out of the builder', 'creative-skateboard-builder' ), __( 'Not offered in the builder is ticked on these parts, or on their product, so no kit offers them. They stay in the shop. Untick it on the part\'s Part specs to offer it again.', 'creative-skateboard-builder' ), 'out', $says, true ),
			$list( 'cbuild-packs', __( 'Plain wheel faces in 3D', 'creative-skateboard-builder' ), __( 'The 3D view draws these wheels with plain faces: the mixed packs, because nothing they hold gives it a face for each wheel, and the wheels, because their photos give none. Each is still offered.', 'creative-skateboard-builder' ), 'packs', $says ),
		);
	}
}
