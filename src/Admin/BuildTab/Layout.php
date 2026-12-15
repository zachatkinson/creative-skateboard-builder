<?php
/**
 * The Build tab's Layout card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Motion;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShelfSearch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\StageSide;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Layout section (D-255): the stage's side and the board's size on a desktop, the steps' search, from 1.1.0 the
 * motion, and from 1.2.0 where shoppers find the builder, kept in the settings document (D-354): the Builder page (#113,
 * D-348) and whether the kit's parts' pages show "Build a complete with this deck" (#115, D-349), then smart swaps and
 * what the builder shows (`Switches`). A kit saved before 1.2.0 has no settings, and shows the button.
 *
 * @since 1.6.0
 */
final class Layout {

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields            $fields Draws the fields.
	 * @param Page|null         $page   The Builder page; none in a copy an earlier release's container built (D-208).
	 * @param list<GraphicType> $unsaved The types of graphic no image editor of the site saves (#294, D-2731).
	 */
	public function __construct( private Fields $fields, private ?Page $page, private array $unsaved = array() ) {}

	/**
	 * The Layout section's groups: how it is laid out, where shoppers find it, what it shows, and from 1.8.0 the 3D
	 * view's controls, which the admin kit shows in a card of their own (D-1904).
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The layout document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @param int          $kit      The kit's ID.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document, array $settings, int $kit ): array {
		$id      = Cards::IDS . '-layout';
		$fields  = array();
		$choices = self::choices();
		foreach ( self::notes() as $key => $note ) {
			$fields[] = $this->fields->field(
				$id . '-' . str_replace( '_', '-', $key ),
				Cards::FIELD . '[layout][' . $key . ']',
				self::label( $key ),
				'select',
				self::chosen( $document, $key ),
				array( 'options' => $choices[ $key ] ) + ( '' === $note ? array() : array( 'note' => $note ) )
			);
		}
		$found = null === $this->page ? array() : array( $this->page->field( $settings, $kit ) );
		// From 1.10.0 each is the shop's default or the kit's own (D-2492), a list that always sends one.
		$found[] = $this->fields->field(
			Cards::at( 'settings.start_button' ),
			Cards::name( 'settings.start_button' ),
			self::label( 'start_button' ),
			'select',
			ShopChoice::value( $settings, 'start_button' ),
			array(
				'options' => ShopChoice::choices( 'start_button' ),
				'note'    => __( 'Puts "Build a complete with this deck" on the page of each part the kit\'s first slot offers. Where several kits offer a part, the one with the lowest menu order shows it, and the Products screen\'s Sorting sets that order. Off, the next of them shows it.', 'creative-skateboard-builder' ),
			)
		);
		// Smart swaps (#135, D-397): a form that sends nothing keeps the kit's.
		$found[] = $this->fields->field(
			Cards::at( 'settings.swaps' ),
			Cards::name( 'settings.swaps' ),
			self::label( 'swaps' ),
			'select',
			ShopChoice::value( $settings, 'swaps' ),
			array(
				'options' => ShopChoice::choices( 'swaps' ),
				'note'    => __( 'On the review and on the chosen card, offers the same board for less and a part for less or a better one in each slot, each checked to fit the build. Off, the builder offers none.', 'creative-skateboard-builder' ),
			)
		);
		return array(
			Cards::group( $id . '-fields', $fields ),
			// From 1.11.0 one box puts every feature on the shop's defaults (#347, D-3270).
			Cards::group( $id . '-shop', array( FollowShop::box( $this->fields, $settings ) ), __( 'Kit features', 'creative-skateboard-builder' ) ),
			Cards::group( $id . '-found', $found, __( 'Where shoppers find it', 'creative-skateboard-builder' ) ),
			Cards::group( $id . '-shown', ( new Switches( $this->fields, $this->unsaved ) )->groups( $settings ), __( 'Shown in the builder', 'creative-skateboard-builder' ) ),
			// From 1.8.0 the 3D view's controls, the admin kit's 3D view card (D-1904).
			( new ThreeCard( $this->fields ) )->group( $settings ),
		);
	}

	/**
	 * The Layout card: where shoppers find the builder, and what it shows.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The layout document to show.
	 * @param array<mixed> $settings The settings document to show.
	 * @param int          $kit      The kit's ID.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public function form( array $document, array $settings, int $kit ): array {
		$fields  = array();
		$choices = self::choices();
		foreach ( self::helps() as $key => $help ) {
			$field = Field::of( $key, Cards::name( 'layout.' . $key ), self::label( $key ), 'text' )
				->control( 'search' === $key || 'motion' === $key ? 'select' : 'radio' )
				->choices( $choices[ $key ] );
			if ( '' !== $help ) {
				$field = $field->help( $help );
			}
			$fields[] = $field->value( self::chosen( $document, $key ) )->at( Cards::IDS . '-layout-' . str_replace( '_', '-', $key ) );
		}
		$ids = array_keys( self::helps() );
		if ( null !== $this->page ) {
			$fields[] = $this->page->form( $settings, $kit );
			$ids[]    = 'builder_page';
		}
		// From 1.11.0 one box puts every feature on the shop's defaults (#347, D-3270).
		$fields[] = FollowShop::field( $settings );
		$fields[] = ShopChoice::field( 'start_button', self::label( 'start_button' ), $settings )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'On the page of each part the kit\'s first slot offers.', 'creative-skateboard-builder' ) );
		$fields[] = ShopChoice::field( 'swaps', self::label( 'swaps' ), $settings )
			->help( /* translators: A field's help, 140 characters at most. */ __( 'Offers the same board for less, and a part for less or a better one, each checked to fit the build.', 'creative-skateboard-builder' ) );
		$fields   = array( ...$fields, ...Switches::form( $settings, $this->unsaved ) );
		$fields[] = Field::says(
			'layout_said',
			CardTitles::of( Codes::LAYOUT ),
			match ( Switches::board( $settings ) ) {
				BoardView::Flat  => __( 'The 2D picture', 'creative-skateboard-builder' ),
				BoardView::Solid => __( 'Opens in 3D', 'creative-skateboard-builder' ),
				BoardView::Both  => __( 'The 2D picture and View in 3D', 'creative-skateboard-builder' ),
			}
		);
		return array(
			'fields' => $fields,
			'card'   => Card::of( 'layout_card', CardTitles::of( Codes::LAYOUT ), array( ...$ids, FollowShop::KEY, 'start_button', 'swaps', ...Switches::ids(), ...EditorLine::ids( $this->unsaved ) ) )->closed( 'layout_said' ),
		);
	}

	/**
	 * A layout field's label, or a settings field's the Layout card shows, the same with a script and without.
	 *
	 * @since 1.6.0
	 *
	 * @param string $key The field's key in its document.
	 */
	public static function label( string $key ): string {
		return match ( $key ) {
			'stage_side'   => __( 'Stage side on a desktop', 'creative-skateboard-builder' ),
			'board_size'   => __( 'Board size on a desktop', 'creative-skateboard-builder' ),
			'search'       => __( 'Search in the steps', 'creative-skateboard-builder' ),
			'motion'       => __( 'Motion', 'creative-skateboard-builder' ),
			'start_button' => __( 'Show "Build a complete with this deck" on its parts\' pages', 'creative-skateboard-builder' ),
			default        => __( 'Offer smart swaps', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * A layout field's value: the one the kit has, or the first of its choices.
	 *
	 * @param array<mixed> $document The layout document to show.
	 * @param string       $key      The field's key.
	 */
	private static function chosen( array $document, string $key ): string {
		$choices = match ( $key ) {
			'stage_side' => StageSide::values(),
			'board_size' => BoardSize::values(),
			'search'     => ShelfSearch::values(),
			default      => Motion::values(),
		};
		return is_string( $document[ $key ] ?? null ) ? $document[ $key ] : $choices[0];
	}

	/**
	 * Each layout field's choices, by its key.
	 *
	 * @return array<string, array<string, string>>
	 */
	private static function choices(): array {
		return array(
			'stage_side' => array(
				StageSide::Left->value  => __( 'Left', 'creative-skateboard-builder' ),
				StageSide::Right->value => __( 'Right', 'creative-skateboard-builder' ),
			),
			'board_size' => array(
				BoardSize::Large->value    => __( 'Large, 60% of the width', 'creative-skateboard-builder' ),
				BoardSize::Balanced->value => __( 'Balanced, 50% of the width', 'creative-skateboard-builder' ),
			),
			'search'     => array(
				ShelfSearch::CreativeSearch->value => __( 'Creative Search where it is active, the builder\'s own otherwise', 'creative-skateboard-builder' ),
				ShelfSearch::Own->value            => __( 'The builder\'s own always', 'creative-skateboard-builder' ),
			),
			'motion'     => array(
				Motion::Playful->value => __( 'Playful: parts move onto the board', 'creative-skateboard-builder' ),
				Motion::Subtle->value  => __( 'Subtle: parts fade in, for every shopper', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * What each layout field does, as the form with no script says it; none for the stage and the board.
	 *
	 * @return array<string, string>
	 */
	private static function notes(): array {
		return array(
			'stage_side' => '',
			'board_size' => '',
			'search'     => __( 'Creative Search corrects typing errors and ranks matches by how well they match. The builder\'s own search matches the words as typed.', 'creative-skateboard-builder' ),
			'motion'     => self::motion(),
		);
	}

	/**
	 * What each layout field does, as the admin kit's help says it, 140 characters at most.
	 *
	 * @return array<string, string>
	 */
	private static function helps(): array {
		return array(
			'stage_side' => '',
			'board_size' => '',
			'search'     => /* translators: A field's help, 140 characters at most. */ __( 'Creative Search corrects typing errors and ranks matches. The builder\'s own matches the words as typed.', 'creative-skateboard-builder' ),
			'motion'     => self::motion(),
		);
	}

	/**
	 * What the motion field does, the same as its note and its help, written once (the 1.11.0 release audit's D-11,
	 * D-3565).
	 */
	private static function motion(): string {
		/* translators: A field's help, 140 characters at most. */
		return __( 'A shopper whose device asks for less motion always sees fades.', 'creative-skateboard-builder' );
	}
}
