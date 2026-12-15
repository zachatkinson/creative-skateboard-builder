<?php
/**
 * What the Part specs panel's Layer image field asks to be done, from what was sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From the Layer image field's text: clear it, keep it, put the image, or say why not (D-287, D-307).
 *
 * @since 1.9.0 Until 1.8.0, LayerSave::store() decided it from the product (TEST-1, D-2141).
 */
final class LayerPick {

	/**
	 * What to write and what to say. `write` is null to leave the part's layer image as it is, '' to clear it, or the
	 * image's ID; `refused` is a sentence for each problem, and none when the image passes.
	 *
	 * @since 1.9.0
	 *
	 * @param string                                                $text     The field, trimmed and sanitised.
	 * @param int                                                   $held     The part's layer image now, 0 for none.
	 * @param Closure(int): list<array{code: string, text: string}> $problems The check of an image, by its ID.
	 * @return array{write: ?string, refused: list<string>}
	 */
	public static function of( string $text, int $held, Closure $problems ): array {
		if ( '' === $text ) {
			return array(
				'write'   => '',
				'refused' => array(),
			);
		}
		$id = PostId::of( $text );
		// The image the part already has is no change, so it is not checked again: one set under 1.0.x's sizes, as a
		// grip's swatch, keeps the product saving as it did (the auditor's 1.1.0 should-fix 1, D-307). The CSV does the
		// same (LayerColumn::asked()).
		if ( $id > 0 && $held === $id ) {
			return array(
				'write'   => null,
				'refused' => array(),
			);
		}
		$refused = array();
		foreach ( 0 === $id ? array(
			array(
				'code' => LayerCheck::NOT_IMAGE,
				'text' => $text,
			),
		) : $problems( $id ) as $problem ) {
			// A code with no sentence of its own is still said, never as an empty notice (the 1.11.0 release audit's ALL-K3-7).
			$refused[] = Sentences::layer( $problem['code'], LayerCheck::NOT_IMAGE === $problem['code'] ? $text : $problem['text'] )
				?? __( 'Layer image was not saved. Choose the image again.', 'creative-skateboard-builder' );
		}
		return array(
			'write'   => array() === $refused ? (string) $id : null,
			'refused' => $refused,
		);
	}
}
