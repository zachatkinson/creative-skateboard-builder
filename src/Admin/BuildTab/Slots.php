<?php
/**
 * The Build tab's Slots card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots as KitSlots;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SlotsDocument;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts a build is made of, a row each, in the order the builder asks for them, and an empty row for a new slot
 * while the kit has room. The admin kit shows the rows as the server draws them, since their fields are WooCommerce's
 * own searches (D-609).
 *
 * @since 1.6.0
 */
final class Slots {

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The slots' rows, and an empty one for a new slot while the kit has room.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed>                $document The slots document to show.
	 * @param list<mixed>                 $known    The keys the stored kit's slots have.
	 * @param array<string, list<string>> $named    The names of the presets that name each slot, by its key.
	 * @param array<string, string>       $asked    Each slot's question, by its key, from the settings (C1, D-652).
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, card: array{count: string}}>
	 */
	public function groups( array $document, array $known, array $named, array $asked ): array {
		$rows = Cards::rows( $document, 'slots' );
		if ( count( $rows ) < KitSlots::MAX ) {
			$rows[] = array( 'units' => 1 );
		}
		$groups = array();
		foreach ( $rows as $at => $row ) {
			$groups[] = $this->group( $at, $row, $known, $named, $asked );
		}
		return $groups;
	}

	/**
	 * One slot's row: its own fields, its sources, its picks and the presets that name it, and the attributes it
	 * reads under More.
	 *
	 * @param int                         $at    The row's place, from 0.
	 * @param array<mixed>                $row   The row.
	 * @param list<mixed>                 $known The keys the stored kit's slots have.
	 * @param array<string, list<string>> $named The names of the presets that name each slot, by its key.
	 * @param array<string, string>       $asked Each slot's question, by its key.
	 * @return array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>, card: array{count: string}}
	 */
	private function group( int $at, array $row, array $known, array $named, array $asked ): array {
		$id      = Cards::IDS . '-slots-' . $at;
		$name    = Cards::FIELD . '[slots][' . $at . ']';
		$key     = Cards::text( $row, 'key' );
		$label   = Cards::text( $row, 'label' );
		$sources = is_array( $row['sources'] ?? null ) ? $row['sources'] : array();
		$new     = '' === $key && '' === $label;
		$fields  = array(
			...$this->own( $id, $name, $row, ! in_array( $key, $known, true ), $asked[ $key ] ?? '' ),
			...$this->sources( $id, $name, $sources ),
			...$this->picks( $id, $name, $sources, $row ),
			...$this->kept( $id, $name, $named[ $key ] ?? array(), $new ),
		);
		$more    = $this->attributes( $id, $name, $sources );
		$units   = Cards::text( $row, 'units' );
		return array(
			'id'     => $id,
			// The empty row is the way to add a slot, so it says so, and stays last with no Move buttons (the walkthrough
			// of M15, finding 15; D-774).
			/* translators: %s: a slot's label, such as Trucks. */
			'legend' => $new ? __( 'Add a slot', 'creative-skateboard-builder' ) : sprintf( __( 'Slot: %s', 'creative-skateboard-builder' ), '' === $label ? $key : $label ),
			'moves'  => ! $new,
			// Each slot is a closed card headed by its label and how many a build takes (the admin styling research's
			// Should 5, D-1065).
			'fold'   => $new ? __( 'Add a slot', 'creative-skateboard-builder' ) : ( '' === $label ? $key : $label ),
			'open'   => Fields::wrong( array( ...$fields, ...$more ) ),
			'fields' => $fields,
			'more'   => $more,
			/* translators: %s: how many of a slot's part a build takes, such as 4. */
			'card'   => array( 'count' => $new || '' === $units ? '' : sprintf( __( '%s per build', 'creative-skateboard-builder' ), $units ) ),
		);
	}

	/**
	 * The Slots card's one field: the rows as the server drew them, with their searches (D-609).
	 *
	 * @since 1.6.0
	 *
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form(): array {
		return array(
			'fields' => array( Field::drawn( 'slots', self::title(), Cards::IDS . '-' . Codes::SLOTS ) ),
			'card'   => Card::of( 'slots_card', self::title(), array( 'slots' ) ),
		);
	}

	/**
	 * The slots a new kit's tab starts from, as `Fresh` gives them.
	 *
	 * @since 1.6.0
	 * @api The previous release's BuildTab calls it (PreviousContainerTest, D-208); `Fresh::slots()` is its home.
	 *
	 * @return array<string, mixed>
	 */
	public static function fresh(): array {
		return Fresh::slots();
	}

	/**
	 * A row's own fields: its key, the kind of part for a slot not saved yet, its label and question, its help, whether
	 * a build must have one, and how many a build takes.
	 *
	 * @param string       $id       The row's ID.
	 * @param string       $name     The name its fields are sent under.
	 * @param array<mixed> $row      The row.
	 * @param bool         $unsaved  Whether the stored kit has no slot with the row's key, so its kind may be chosen.
	 * @param string       $question The slot's question, from the settings (C1, D-652).
	 * @return list<array<string, mixed>>
	 */
	private function own( string $id, string $name, array $row, bool $unsaved, string $question ): array {
		$key    = Cards::text( $row, 'key' );
		$fields = array( $this->fields->field( $id . '-hidden-key', $name . '[key]', '', 'hidden', $key ) );
		if ( $unsaved ) {
			$fields[] = $this->fields->field(
				$id . '-key',
				$name . '[kind]',
				self::label( 'key' ),
				'select',
				in_array( $key, SlotsDocument::KINDS, true ) ? $key : '',
				array(
					'options' => array( '' => __( 'Something else', 'creative-skateboard-builder' ) ) + Cards::kinds(),
					'note'    => __( 'The rules check a deck, trucks, wheels and the rest by their kind. A kit takes one slot of each. It cannot be changed once the slot is saved.', 'creative-skateboard-builder' ),
				)
			);
		}
		$new      = '' === $key && '' === Cards::text( $row, 'label' );
		$fields[] = $this->fields->field(
			$id . '-label',
			$name . '[label]',
			self::label( 'label' ),
			'text',
			Cards::text( $row, 'label' ),
			array(
				'max'  => Slot::MAX_LABEL,
				'note' => $new ? __( 'Type a label to add a slot. Left empty, nothing is added.', 'creative-skateboard-builder' ) : '',
			)
		);
		// The step's own question, kept in the settings by the slot's key (the options audit's C1, D-652).
		$fields[] = $this->fields->field(
			$id . '-question',
			$name . '[question]',
			self::label( 'question' ),
			'text',
			$question,
			array(
				'max'  => KitSettings::MAX_QUESTION,
				/* translators: %d: the most characters a slot's question takes, 80. */
				'note' => sprintf( __( 'The heading of the slot\'s step, %d characters at most. Left empty, the builder asks in its own words, such as "Choose your deck".', 'creative-skateboard-builder' ), KitSettings::MAX_QUESTION ),
			)
		);
		$fields[] = $this->fields->field( $id . '-help', $name . '[help]', self::label( 'help' ), 'textarea', Cards::text( $row, 'help' ), array( 'max' => Slot::MAX_HELP ) );
		$fields[] = $this->fields->field( $id . '-required', $name . '[required]', self::label( 'required' ), 'checkbox', true === ( $row['required'] ?? false ) ? '1' : '' );
		$fields[] = $this->fields->field(
			$id . '-units',
			$name . '[units]',
			self::label( 'units' ),
			'text',
			Cards::text( $row, 'units' ),
			array( 'note' => __( 'How many a build takes: 2 trucks, 4 wheels, 8 bearings. The builder adds as many of the part as cover it.', 'creative-skateboard-builder' ) )
		);
		return $fields;
	}

	/**
	 * What may fill the slot: the categories, and the brands where the shop has them.
	 *
	 * @param string       $id      The row's ID.
	 * @param string       $name    The name its fields are sent under.
	 * @param array<mixed> $sources The row's sources.
	 * @return list<array<string, mixed>>
	 */
	private function sources( string $id, string $name, array $sources ): array {
		$fields = array(
			$this->fields->field(
				$id . '-sources-categories',
				$name . '[categories][]',
				self::label( 'sources.categories' ),
				'search',
				Cards::terms( $sources['categories'] ?? null ),
				array(
					'class'    => 'wc-category-search',
					'multiple' => true,
					'data'     => array(
						'return_id'   => 'id',
						'placeholder' => __( 'Search for a category', 'creative-skateboard-builder' ),
					),
				)
			),
		);
		if ( taxonomy_exists( 'product_brand' ) ) {
			$fields[] = $this->fields->field(
				$id . '-sources-brands',
				$name . '[brands][]',
				self::label( 'sources.brands' ),
				'search',
				Cards::terms( $sources['brands'] ?? null ),
				array(
					'class'    => 'wc-taxonomy-term-search',
					'multiple' => true,
					'data'     => array(
						'taxonomy'    => 'product_brand',
						'return_id'   => 'id',
						'placeholder' => __( 'Search for a brand', 'creative-skateboard-builder' ),
					),
				)
			);
		}
		return $fields;
	}

	/**
	 * The products named themselves, and the part the slot starts with.
	 *
	 * @param string       $id      The row's ID.
	 * @param string       $name    The name its fields are sent under.
	 * @param array<mixed> $sources The row's sources.
	 * @param array<mixed> $row     The row.
	 * @return list<array<string, mixed>>
	 */
	private function picks( string $id, string $name, array $sources, array $row ): array {
		return array(
			$this->fields->field(
				$id . '-sources-products',
				$name . '[products][]',
				self::label( 'sources.products' ),
				'search',
				Cards::products( $sources['products'] ?? null ),
				array(
					'class'    => 'wc-product-search',
					'multiple' => true,
					'data'     => array(
						'action'      => 'woocommerce_json_search_products_and_variations',
						'placeholder' => __( 'Search for a product', 'creative-skateboard-builder' ),
					),
				)
			),
			$this->fields->field(
				$id . '-default',
				$name . '[default]',
				self::label( 'default' ),
				'search',
				Cards::products( array( $row['default'] ?? null ) ),
				array(
					'class' => 'wc-product-search',
					'data'  => array(
						'action'      => 'woocommerce_json_search_products_and_variations',
						'allow_clear' => 'true',
						'placeholder' => __( 'None', 'creative-skateboard-builder' ),
					),
				)
			),
		);
	}

	/**
	 * Why a slot a preset names cannot be removed, or the box that removes one that is saved; nothing for the empty row.
	 *
	 * @param string       $id      The row's ID.
	 * @param string       $name    The name its fields are sent under.
	 * @param list<string> $presets The names of the presets that name the slot.
	 * @param bool         $adding  Whether the row is the empty one, for a new slot.
	 * @return list<array<string, mixed>>
	 */
	private function kept( string $id, string $name, array $presets, bool $adding ): array {
		if ( array() !== $presets ) {
			// A slot a preset names is not removed: the preset must let it go first, and the tab says which (D-609).
			return array(
				$this->fields->field(
					$id . '-kept',
					'',
					'',
					'static',
					sprintf(
						/* translators: %s: the names of the presets that name a slot, such as "Street" or "Street" and "Park". */
						_n(
							'The preset %s names this slot, so it cannot be removed. Take the slot out of that preset first.',
							'The presets %s name this slot, so it cannot be removed. Take the slot out of those presets first.',
							count( $presets ),
							'creative-skateboard-builder'
						),
						Words::joined(
							array_map(
								/* translators: %s: a preset's name, quoted. */
								static fn( string $name ): string => sprintf( __( '"%s"', 'creative-skateboard-builder' ), $name ),
								$presets
							)
						)
					)
				),
			);
		}
		if ( $adding ) {
			return array();
		}
		return array(
			$this->fields->field(
				$id . '-remove',
				$name . '[remove]',
				__( 'Remove this slot when the kit is saved', 'creative-skateboard-builder' ),
				'checkbox',
				'',
				array( 'note' => __( 'A preset that names the slot must let it go first.', 'creative-skateboard-builder' ) )
			),
		);
	}

	/**
	 * The attribute values a slot's parts must have, a search for each of the shop's attributes, under the row's
	 * card's fold.
	 *
	 * @param string       $id      The row's ID.
	 * @param string       $name    The name its fields are sent under.
	 * @param array<mixed> $sources The row's sources.
	 * @return list<array<string, mixed>>
	 */
	private function attributes( string $id, string $name, array $sources ): array {
		$chosen = array();
		foreach ( is_array( $sources['attributes'] ?? null ) ? $sources['attributes'] : array() as $attribute ) {
			if ( is_array( $attribute ) && is_string( $attribute['taxonomy'] ?? null ) ) {
				$chosen[ $attribute['taxonomy'] ] = $attribute['terms'] ?? null;
			}
		}
		$more = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			$more[]   = $this->fields->field(
				$id . '-sources-attributes-' . $taxonomy,
				$name . '[attributes][' . $taxonomy . '][]',
				/* translators: %s: a product attribute's name, such as Width. */
				sprintf( __( '%s values', 'creative-skateboard-builder' ), $attribute->attribute_label ),
				'search',
				Cards::terms( $chosen[ $taxonomy ] ?? null ),
				array(
					'class'    => 'wc-taxonomy-term-search',
					'multiple' => true,
					'data'     => array(
						'taxonomy'             => $taxonomy,
						'return_id'            => 'id',
						'minimum_input_length' => '1',
						'placeholder'          => __( 'Search for a value', 'creative-skateboard-builder' ),
					),
				)
			);
		}
		return $more;
	}

	/**
	 * A slot field's label, said once for the tab, the admin kit and a save's notices (the cohesion review's C-88, D-1226).
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The field's key, as its path in the card's document ends.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'key' => __( 'Kind of part', 'creative-skateboard-builder' ),
			'label' => __( 'Label', 'creative-skateboard-builder' ),
			'question' => __( 'Question', 'creative-skateboard-builder' ),
			'help' => __( 'Help text', 'creative-skateboard-builder' ),
			'required' => __( 'A build must have one', 'creative-skateboard-builder' ),
			'units' => __( 'Units per build', 'creative-skateboard-builder' ),
			'default' => __( 'Default part', 'creative-skateboard-builder' ),
			'sources.categories' => __( 'Categories', 'creative-skateboard-builder' ),
			'sources.brands' => __( 'Brands', 'creative-skateboard-builder' ),
			'sources.products' => __( 'Products', 'creative-skateboard-builder' ),
			default => __( 'Attribute values', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The card's title, said once for its section, its card and a save's notices (the cohesion review's C-88 and
	 * C-91, D-1226).
	 *
	 * @since 1.7.0
	 */
	public static function title(): string {
		return __( 'Slots', 'creative-skateboard-builder' );
	}
}
