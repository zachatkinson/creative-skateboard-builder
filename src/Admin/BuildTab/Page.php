<?php
/**
 * The Build tab's Builder page field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Builder page (#113, D-348): the kit's own page, then each published page that holds the kit's Builder block. A
 * page the kit has that is no longer one of them is listed too, said to be not in use, so that saving the tab keeps it
 * and nothing changes while the owner is not looking.
 *
 * @since 1.6.0
 */
final class Page {

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields       $fields Draws the fields.
	 * @param BuilderPlace $place  Which pages hold a kit's builder.
	 */
	public function __construct( private Fields $fields, private BuilderPlace $place ) {}

	/**
	 * The Builder page's field, with no script.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @param int          $kit      The kit's ID.
	 * @return array<string, mixed>
	 */
	public function field( array $document, int $kit ): array {
		$chosen = $document['builder_page'] ?? '';
		return $this->fields->field(
			Cards::IDS . '-settings-builder_page',
			Cards::FIELD . '[settings][builder_page]',
			self::label(),
			'select',
			is_int( $chosen ) || is_string( $chosen ) ? (string) $chosen : '',
			array(
				'options' => $this->options( $document, $kit ),
				'note'    => __( 'The page shoppers build on. The kit\'s own page, "Build a complete with this deck" and the cart\'s Edit build send them there. The list holds the published pages that hold this kit\'s Builder block. A page that is taken down or loses the block is not used, and shoppers go to the kit\'s own page.', 'creative-skateboard-builder' ),
			)
		);
	}

	/**
	 * The Builder page in the admin kit's form.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @param int          $kit      The kit's ID.
	 */
	public function form( array $document, int $kit ): Field {
		$chosen  = $document['builder_page'] ?? '';
		$choices = array();
		foreach ( $this->options( $document, $kit ) as $value => $title ) {
			$choices[ (string) $value ] = $title;
		}
		return Field::of( 'builder_page', Cards::name( 'settings.builder_page' ), self::label(), 'text' )
			->control( 'select' )
			->choices( $choices )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'The page shoppers build on. It lists the published pages that hold this kit\'s Builder block.', 'creative-skateboard-builder' ) )
			->value( is_int( $chosen ) || is_string( $chosen ) ? (string) $chosen : '' )
			->at( Cards::IDS . '-settings-builder_page' );
	}

	/**
	 * The pages to choose from, by ID: the kit's own page first, as an empty value.
	 *
	 * @param array<mixed> $document The settings document to show.
	 * @param int          $kit      The kit's ID.
	 * @return array<int|string, string>
	 */
	private function options( array $document, int $kit ): array {
		$options = array( '' => __( 'The kit\'s own page', 'creative-skateboard-builder' ) );
		foreach ( $this->place->pages( $kit ) as $page ) {
			$options[ $page ] = self::title( $page );
		}
		$chosen = $document['builder_page'] ?? '';
		if ( is_int( $chosen ) && ! isset( $options[ $chosen ] ) ) {
			/* translators: %s: a page's title. */
			$options[ $chosen ] = sprintf( __( '%s (not in use now)', 'creative-skateboard-builder' ), self::title( $chosen ) );
		}
		return $options;
	}

	/**
	 * A page's title as a list shows it, or its number where it has none or is gone.
	 *
	 * @param int $page The page's ID.
	 */
	private static function title( int $page ): string {
		$title = get_post( $page ) instanceof WP_Post ? trim( wp_strip_all_tags( get_the_title( $page ) ) ) : '';
		/* translators: %d: a page's ID. */
		return '' === $title ? sprintf( __( 'Page %d', 'creative-skateboard-builder' ), $page ) : $title;
	}

	/**
	 * The field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function label(): string {
		return __( 'Builder page', 'creative-skateboard-builder' );
	}
}
