<?php
/**
 * The Build tab's Presets card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Preset;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Up to six builds a shopper can start from, and the switch that shows them, which is kept in the layout document
 * (1.1.0, #104), so turning it off keeps the presets as they are. The admin kit shows them as the server draws them,
 * since their parts are WooCommerce's own searches (D-609).
 *
 * @since 1.6.0
 */
final class Presets {

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * Show ready builds, then six presets, the empty ones after those the kit has.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The presets document to show.
	 * @param array<mixed> $slots    The slots document shown beside it.
	 * @param array<mixed> $layout   The layout document shown with them. A kit saved before 1.1.0 has no switch in it,
	 *                               and shows its ready builds.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document, array $slots, array $layout ): array {
		$rows   = Cards::rows( $document, 'presets' );
		$groups = array(
			Cards::group(
				Cards::IDS . '-presets-shown',
				array(
					$this->fields->field(
						Cards::IDS . '-layout-show-presets',
						Cards::FIELD . '[layout][show_presets]',
						self::label( 'show_presets' ),
						'checkbox',
						Switches::on( $layout, 'show_presets' ),
						array( 'note' => __( 'The presets a shopper can start from, under "Start from a ready build". A preset with a part that is gone, sold out or no longer fits is left out, and the Catalogue check lists it. Off, the presets are kept as they are.', 'creative-skateboard-builder' ) )
					),
				)
			),
		);
		$shown  = max( Kit::MAX_PRESETS, count( $rows ) );
		for ( $at = 0; $at < $shown; ++$at ) {
			$row = $rows[ $at ] ?? array();
			/* translators: %d: a preset's number, 1 to 6. */
			$legend   = sprintf( __( 'Preset %d', 'creative-skateboard-builder' ), $at + 1 );
			$fields   = array( ...$this->own( $at, $row, $legend ), ...$this->picks( $at, $row, $slots ) );
			$groups[] = array(
				'id'     => Cards::IDS . '-presets-' . $at,
				'legend' => $legend,
				'moves'  => false,
				'fold'   => __( 'Name and parts', 'creative-skateboard-builder' ),
				'open'   => array() !== $row || Fields::wrong( $fields ),
				'fields' => $fields,
				'more'   => array(),
			);
		}
		return $groups;
	}

	/**
	 * The Presets card: the presets as the server drew them, and how many the kit has.
	 *
	 * @since 1.6.0
	 *
	 * @param mixed $document The presets document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( mixed $document ): array {
		$presets = count( array_filter( Cards::rows( $document, 'presets' ), static fn( array $row ): bool => '' !== Cards::text( $row, 'name' ) ) );
		return array(
			'fields' => array(
				Field::drawn( 'presets', self::title(), Cards::IDS . '-' . Codes::PRESETS ),
				Field::says(
					'presets_said',
					self::title(),
					0 === $presets
						? __( 'None yet', 'creative-skateboard-builder' )
						/* translators: %d: how many presets the kit has, 1 to 6. */
						: sprintf( _n( '%d preset', '%d presets', $presets, 'creative-skateboard-builder' ), $presets )
				),
			),
			'card'   => Card::of( 'presets_card', self::title(), array( 'presets' ) )->closed( 'presets_said' ),
		);
	}

	/**
	 * The names of the presets that name each slot, by the slot's key (D-609).
	 *
	 * @since 1.6.0
	 *
	 * @param mixed $document The presets document to show.
	 * @return array<string, list<string>>
	 */
	public static function naming( mixed $document ): array {
		$named = array();
		foreach ( Cards::rows( $document, 'presets' ) as $at => $preset ) {
			$picks = is_array( $preset['picks'] ?? null ) ? $preset['picks'] : array();
			/* translators: %d: a preset's number, 1 to 6. */
			$name = '' === Cards::text( $preset, 'name' ) ? sprintf( __( 'Preset %d', 'creative-skateboard-builder' ), $at + 1 ) : Cards::text( $preset, 'name' );
			foreach ( $picks as $slot => $part ) {
				if ( is_string( $slot ) && self::picked( $part ) ) {
					$named[ $slot ][] = $name;
				}
			}
		}
		return $named;
	}

	/**
	 * Whether a preset's pick names a part: an ID above 0, or any other value but none or empty.
	 *
	 * @param mixed $part The pick, as the document holds it.
	 */
	private static function picked( mixed $part ): bool {
		return is_int( $part ) ? $part > 0 : '' !== $part && null !== $part;
	}

	/**
	 * A preset's name, description and photo.
	 *
	 * @param int          $at     The preset's place.
	 * @param array<mixed> $row    The preset.
	 * @param string       $legend Its number, as its group's legend says it.
	 * @return list<array<string, mixed>>
	 */
	private function own( int $at, array $row, string $legend ): array {
		$id   = Cards::IDS . '-presets-' . $at;
		$name = Cards::FIELD . '[presets][' . $at . ']';
		return array(
			$this->fields->field( $id . '-name', $name . '[name]', self::label( 'name' ), 'text', Cards::text( $row, 'name' ), array( 'max' => Preset::MAX_NAME ) ),
			$this->fields->field( $id . '-description', $name . '[description]', self::label( 'description' ), 'text', Cards::text( $row, 'description' ), array( 'max' => Preset::MAX_DESCRIPTION ) ),
			$this->fields->field(
				$id . '-image',
				$name . '[image]',
				self::label( 'photo' ),
				'text',
				Cards::text( $row, 'image' ),
				array(
					'note'   => __( 'A rider photo for its tile, by its ID in the media library. Without one, the tile shows the build’s picture.', 'creative-skateboard-builder' ),
					'choose' => array(
						'title'   => __( 'Choose a photo', 'creative-skateboard-builder' ),
						'label'   => sprintf(
							/* translators: %s: a preset's name, or "Preset 2" for one with none. */
							__( 'Choose a photo for %s', 'creative-skateboard-builder' ),
							'' !== Cards::text( $row, 'name' ) ? Cards::text( $row, 'name' ) : $legend
						),
						'preview' => (string) wp_get_attachment_image_url( (int) Cards::text( $row, 'image' ), 'thumbnail' ),
					),
				)
			),
		);
	}

	/**
	 * A preset's part for each slot with a key.
	 *
	 * @param int          $at    The preset's place.
	 * @param array<mixed> $row   The preset.
	 * @param array<mixed> $slots The slots document shown beside it.
	 * @return list<array<string, mixed>>
	 */
	private function picks( int $at, array $row, array $slots ): array {
		$picks  = is_array( $row['picks'] ?? null ) ? $row['picks'] : array();
		$fields = array();
		foreach ( Cards::rows( $slots, 'slots' ) as $slot ) {
			$key = Cards::text( $slot, 'key' );
			if ( '' === $key ) {
				continue;
			}
			$label    = Cards::text( $slot, 'label' );
			$fields[] = $this->fields->field(
				Cards::IDS . '-presets-' . $at . '-picks-' . $key,
				Cards::FIELD . '[presets][' . $at . '][picks][' . $key . ']',
				'' === $label ? $key : $label,
				'search',
				Cards::products( array( $picks[ $key ] ?? null ) ),
				array(
					'class' => 'wc-product-search',
					'data'  => array(
						'action'      => 'woocommerce_json_search_products_and_variations',
						'allow_clear' => 'true',
						'placeholder' => __( 'None', 'creative-skateboard-builder' ),
					),
				)
			);
		}
		return $fields;
	}

	/**
	 * A preset field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'name' => __( 'Name', 'creative-skateboard-builder' ),
			'description' => __( 'Description', 'creative-skateboard-builder' ),
			'photo' => __( 'Photo', 'creative-skateboard-builder' ),
			default => __( 'Show ready builds', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The card's title, said once for its section, its card and a save's notices (the cohesion review's C-88 and
	 * C-91, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function title(): string {
		return __( 'Presets', 'creative-skateboard-builder' );
	}
}
