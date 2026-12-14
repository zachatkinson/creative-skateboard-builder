<?php
/**
 * What the Build tab says under Your own graphic where no image editor of the site saves a type.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use CreativeBranding\SkateboardBuilder\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where no image editor of the site saves a type a shopper may upload, every upload of it is refused, so the Layout
 * card says so under Your own graphic: in the switch's note with no script, and in a read-only line of the admin
 * kit's card (Cowork's 1.9.0 review, #294, D-2731). A class of its own, as `Switches`, a 1.9.0 class, gains no static
 * method another class reaches (D-1351).
 *
 * @since 1.10.0
 */
final class EditorLine {

	/**
	 * The admin kit's line's id.
	 *
	 * @since 1.10.0
	 */
	public const string ID = 'graphic_editor_said';

	/**
	 * The line's id in the card, or none where each type is saved.
	 *
	 * @since 1.10.0
	 *
	 * @param list<GraphicType> $unsaved The types no editor saves.
	 * @return list<string>
	 */
	public static function ids( array $unsaved ): array {
		return array() === $unsaved ? array() : array( self::ID );
	}

	/**
	 * The admin kit's read-only line, or none where each type is saved.
	 *
	 * @since 1.10.0
	 *
	 * @param list<GraphicType> $unsaved The types no editor saves.
	 * @return list<Field>
	 */
	public static function fields( array $unsaved ): array {
		return array() === $unsaved ? array() : array( Field::says( self::ID, __( 'Image editor', 'creative-skateboard-builder' ), self::words( $unsaved ) ) );
	}

	/**
	 * A note with what is said after it, or the note alone where each type is saved.
	 *
	 * @since 1.10.0
	 *
	 * @param string            $note    The switch's note.
	 * @param list<GraphicType> $unsaved The types no editor saves.
	 */
	public static function noted( string $note, array $unsaved ): string {
		return array() === $unsaved ? $note : ListWords::sentences( $note, self::words( $unsaved ) );
	}

	/**
	 * What is said: the types no editor saves, and what to ask the host for.
	 *
	 * @param list<GraphicType> $unsaved The types, one at least.
	 */
	private static function words( array $unsaved ): string {
		return ListWords::sentences( EditorWords::says( $unsaved ), EditorWords::action() );
	}
}
