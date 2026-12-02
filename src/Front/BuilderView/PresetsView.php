<?php
/**
 * The ready builds at the builder's start, the guide's questions and the builds it recommends, and the rail's places
 * (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PartClasses;
use CreativeBranding\SkateboardBuilder\Front\GuideAnswers;
use CreativeBranding\SkateboardBuilder\Front\Shown;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The ready builds at the builder's start, the guide's questions and the builds it recommends, and the rail's places
 * (S14-1, D-1142).
 *
 * @since 1.7.0
 */
final class PresetsView {

	/**
	 * The preset tiles (spec: Presets): on a build not yet begun, one for each preset the answer offers, with its total,
	 * a line on who it is for, and any part that keeps it from the cart named. From 1.1.0 none where the kit's Show
	 * ready builds is off, and none with a part that's gone, sold out or no longer fits: the answer says `shown` (#104,
	 * D-336). Each is
	 * a GET form whose button starts the build at the review (spec: Search, "Picks, filters, Show more and presets are
	 * buttons in GET forms"), its fields the preset's part IDs as a build link writes them, each checked again when it
	 * arrives.
	 *
	 * @param array<string, mixed>    $answer The state's answer.
	 * @param BuildLink               $link   The address.
	 * @param State                   $state  The build's state.
	 * @param callable(string):string $label  A slot's label.
	 * @return array{shown: bool, heading: string, tiles: list<array<string, mixed>>}
	 */
	public static function presets( array $answer, BuildLink $link, State $state, callable $label ): array {
		$tiles = array();
		// At the start alone: on the first step, with nothing picked. A build begun is the shopper's own.
		if ( self::atStart( $state, $link ) ) {
			// The answer lists every preset in the kit's order, each saying whether a shopper is offered it (#104) and its
			// place among the kit's, which `cbuild[preset]` takes. One not shown has no tile (D-336).
			foreach ( Cast::items( $answer['presets'] ?? null ) as $preset ) {
				$preset = Cast::map( $preset );
				if ( false === ( $preset['shown'] ?? true ) ) {
					continue;
				}
				$at    = Cast::int( $preset['at'] ?? null );
				$picks = array();
				foreach ( Cast::items( $preset['picks'] ?? null ) as $pick ) {
					$pick                                        = Cast::map( $pick );
					$picks[ Cast::str( $pick['slot'] ?? null ) ] = Cast::int( $pick['part'] ?? null );
				}
				// One line a slot: a part refused comes first and leaves its slot empty, which says the same again. From
				// 1.1.0 the answer shows only presets with nothing keeping them from the cart (#104), so a tile has none.
				$notes = array();
				$whole = true;
				foreach ( Cast::items( $preset['problems'] ?? null ) as $problem ) {
					$problem = Cast::map( $problem );
					$code    = Problem::tryFrom( Cast::str( $problem['code'] ?? null ) );
					$slot    = Cast::str( $problem['slot'] ?? null );
					// A slot left without its part leaves the build short of it, and its total short with it.
					$whole = $whole && Problem::SlotEmpty !== $code && Problem::PartNotInSlot !== $code;
					if ( isset( $notes[ $slot ] ) ) {
						continue;
					}
					$notes[ $slot ] = array( 'text' => null === $code ? Cast::str( $problem['message'] ?? null ) : Words::named( $code, $label( $slot ), Cast::str( $problem['name'] ?? null ) ) );
				}
				$tiles[] = self::tile( $state, new BuildLink( $picks, null, State::REVIEW, null, $at ), $preset['image'] ?? null, Cast::str( $preset['name'] ?? null ), Cast::str( $preset['description'] ?? null ), $whole ? Cast::str( Cast::map( $preset['total'] ?? null )['text'] ?? null ) : '', array_values( $notes ), Cast::bool( $preset['drawn'] ?? null ) );
			}
		}
		return array(
			'shown'   => array() !== $tiles,
			'heading' => __( 'Start from a ready build', 'creative-skateboard-builder' ),
			'tiles'   => $tiles,
		);
	}

	/**
	 * The guided start (#134): "Help me choose", optional questions at the builder's start, as a GET form, and once
	 * it is sent the builds they recommend, each a tile that starts it at the review, with why in plain words. Skip
	 * goes to the builder's start with no answers, from the questions or the builds. With the kit's width guide hidden
	 * there is no shoe question. The answers travel in the link alone (D-402).
	 *
	 * @since 1.3.0
	 *
	 * @param State                     $state       The build's state.
	 * @param array<string, mixed>      $answer      The state's answer, for the shop's currency.
	 * @param BuildLink                 $link        The address.
	 * @param string                    $base        The address of the page the builder is on, with no build in it.
	 * @param array<string, mixed>|null $recommended What `GuidedStart` recommends from the answers, or null where
	 *                                               they were not asked for.
	 * @return array<string, mixed>
	 */
	public static function guide( State $state, array $answer, BuildLink $link, string $base, ?array $recommended ): array {
		$answers = $link->guide;
		$rows    = WidthGuide::structured( $state->id, $state->kit->settings->guide );
		$shoes   = array();
		foreach ( $rows as $at => $row ) {
			$shoes[] = array(
				'value'   => (string) $at,
				'label'   => $row['shoe'],
				'checked' => $at === $answers->shoe,
			);
		}
		$styles = array();
		foreach ( RidingStyle::cases() as $style ) {
			$styles[] = array(
				'value'   => $style->value,
				'label'   => Words::style( $style ),
				'checked' => $style === $answers->style,
			);
		}
		$none     = static fn( bool $checked ): array => array(
			'value'   => '',
			'label'   => __( 'Not sure', 'creative-skateboard-builder' ),
			'checked' => $checked,
		);
		$name     = BuildLink::PARAM . '[_guide]';
		$results  = null === $recommended ? array() : self::recommended( $state, $recommended, $answers, $base );
		$currency = Cast::str( Cast::map( $answer['currency'] ?? null )['symbol'] ?? null );
		// The kit's Help me choose, and a plugin's answer (D-409): off, the page draws none of it.
		$offered = Shown::guide( $state->id, $state->kit->settings );
		return array(
			'offered' => $offered,
			// At the start, until a width is pressed: that is the shopper's own answer, and the decks need the room.
			// Builds asked for stay with the width they bring (D-404).
			'shown'   => $offered && self::atStart( $state, $link ) && ( '' === $link->shelf->width || null !== $recommended ),
			'asked'   => $offered && null !== $recommended,
			'summary' => null === $recommended ? __( 'Help me choose', 'creative-skateboard-builder' ) : __( 'Change your answers', 'creative-skateboard-builder' ),
			'intro'   => __( 'Answer what you know and leave the rest. Each answer is optional.', 'creative-skateboard-builder' ),
			'shoe'    => array(
				'shown'   => array() !== $shoes,
				// The plugin's rows are US sizes; a shop's own say which sizes they are in their own words, as the width
				// guide's heading does.
				'legend'  => null === $state->kit->settings->guide->rows ? __( 'Your shoe size (US)', 'creative-skateboard-builder' ) : __( 'Your shoe size', 'creative-skateboard-builder' ),
				'name'    => $name . '[shoe]',
				'choices' => array( $none( null === $answers->shoe ), ...$shoes ),
			),
			'style'   => array(
				'legend'  => __( 'Where do you skate?', 'creative-skateboard-builder' ),
				'name'    => $name . '[style]',
				'choices' => array( $none( null === $answers->style ), ...$styles ),
			),
			'budget'  => array(
				/* translators: %s: the shop's currency symbol, such as $. */
				'label' => sprintf( __( 'Your budget (%s)', 'creative-skateboard-builder' ), $currency ),
				'hint'  => __( 'A whole amount. Leave it empty for any.', 'creative-skateboard-builder' ),
				'name'  => $name . '[budget]',
				'value' => null === $answers->budget ? '' : (string) $answers->budget,
			),
			'asks'    => array(
				'name'  => $name . '[asked]',
				'value' => '1',
			),
			'submit'  => __( 'Show builds', 'creative-skateboard-builder' ),
			'skip'    => array(
				'url'  => $base,
				'text' => __( 'Skip to the builder', 'creative-skateboard-builder' ),
			),
			'heading' => __( 'Builds for you', 'creative-skateboard-builder' ),
			'reasons' => $results['reasons'] ?? array(),
			'tiles'   => $results['tiles'] ?? array(),
			'hasNone' => null !== $recommended && array() === ( $results['tiles'] ?? array() ),
			'none'    => __( 'The shop cannot make a build from these answers right now. Leave one blank, or skip to the builder.', 'creative-skateboard-builder' ),
			'width'   => $results['width'] ?? array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
		);
	}

	/**
	 * The builds the guided start recommends, as tiles, with why: the deck width and the shoe size it is for, the wheel
	 * sizes and where they suit, the budget, and how many builds, each one translatable sentence (#134).
	 *
	 * @param State                $state       The build's state.
	 * @param array<string, mixed> $recommended What `GuidedStart` recommends.
	 * @param GuideAnswers         $answers     The answers.
	 * @param string               $base        The address of the page the builder is on, with no build in it.
	 * @return array{reasons: list<array{text: string}>, tiles: list<array<string, mixed>>, width: array{shown: bool, url: string, text: string}}
	 */
	public static function recommended( State $state, array $recommended, GuideAnswers $answers, string $base ): array {
		$reasons = array();
		$width   = $recommended['width'] ?? null;
		$shoe    = Cast::str( $recommended['shoe'] ?? null );
		if ( $width instanceof Measure ) {
			$reasons[] = '' === $shoe
				/* translators: %s: a deck width, such as 8.25″. */
				? sprintf( __( 'Deck width %s.', 'creative-skateboard-builder' ), Words::measure( $width ) )
				/* translators: 1: a deck width, such as 8.25″. 2: a shoe size from the kit's width guide, such as 8.5 to 9. */
				: sprintf( __( 'Deck width %1$s, for shoe size %2$s.', 'creative-skateboard-builder' ), Words::measure( $width ), $shoe );
		} elseif ( Cast::bool( $recommended['noDeck'] ?? null ) ) {
			/* translators: %s: a shoe size from the kit's width guide, such as 8.5 to 9. */
			$reasons[] = sprintf( __( 'No deck for shoe size %s is in stock right now, so the builds take any width.', 'creative-skateboard-builder' ), $shoe );
		}
		$wheels = $recommended['wheels'] ?? null;
		if ( $wheels instanceof Span ) {
			$reasons[] = null === $answers->style
				/* translators: %s: wheel sizes, such as 50 mm to 54 mm. */
				? sprintf( __( 'Wheels of %s.', 'creative-skateboard-builder' ), Words::span( $wheels ) )
				: Words::wheelsFor( $answers->style, $wheels );
		}
		if ( $answers->budgetLeftOut ) {
			// What was typed is no amount even forgiven (D-433): said, with the fix, so the builds are not taken for
			// builds within it.
			/* translators: %s: an example amount, such as 150. */
			$reasons[] = sprintf( __( 'Your budget was left out: type an amount, such as %s.', 'creative-skateboard-builder' ), number_format_i18n( 150 ) );
		}
		$builds = Cast::items( $recommended['builds'] ?? null );
		$budget = $recommended['budget'] ?? null;
		if ( is_int( $budget ) && array() !== $builds ) {
			$amount    = Cast::str( Cast::map( $builds[0] )['total'] ?? null );
			$reasons[] = Cast::bool( $recommended['over'] ?? null )
				/* translators: %s: the cheapest build's total, such as $184.00. */
				? sprintf( __( 'No build comes within your budget. The closest is %s.', 'creative-skateboard-builder' ), $amount )
				: __( 'Every build here is within your budget.', 'creative-skateboard-builder' );
		}
		if ( array() !== $builds ) {
			// Over the budget the closest is shown alone; the count is still of every build that fits (F40, #163).
			$fit = Cast::bool( $recommended['over'] ?? null ) ? max( count( $builds ), Cast::int( $recommended['fit'] ?? null ) ) : count( $builds );
			/* translators: %s: how many builds, such as 3. */
			$reasons[] = sprintf( _n( '%s build fits and is in stock.', '%s builds fit and are in stock.', $fit, 'creative-skateboard-builder' ), number_format_i18n( $fit ) );
		}
		$tiles = array();
		foreach ( $builds as $build ) {
			$build = Cast::map( $build );
			$tier  = $build['tier'] ?? null;
			if ( ! $tier instanceof Tier ) {
				continue;
			}
			$picks = array();
			foreach ( Cast::map( $build['picks'] ?? null ) as $slot => $part ) {
				$picks[ $slot ] = Cast::int( $part );
			}
			$over    = Cast::str( $build['over'] ?? null );
			$tiles[] = self::tile(
				$state,
				new BuildLink( $picks, null, State::REVIEW ),
				$build['image'] ?? null,
				Words::tier( $tier ),
				Words::tierLine( $tier ),
				Cast::str( $build['total'] ?? null ),
				/* translators: %s: an amount of money, such as $12.00. */
				'' === $over ? array() : array( array( 'text' => sprintf( __( 'Over your budget by %s.', 'creative-skateboard-builder' ), $over ) ) ),
				Cast::bool( $build['drawn'] ?? null )
			);
		}
		$start = null;
		if ( $width instanceof Measure ) {
			$start = array(
				'shown' => true,
				'url'   => ( new BuildLink() )->shelved( new ShelfQuery( Shelf::named( $width ) ) )->address( $base, $state->kit->slots ),
				/* translators: %s: a deck width, such as 8.25″. */
				'text'  => sprintf( __( 'Build your own at %s', 'creative-skateboard-builder' ), Words::measure( $width ) ),
			);
		}
		return array(
			'reasons' => array_map( static fn( string $text ): array => array( 'text' => $text ), $reasons ),
			'tiles'   => $tiles,
			'width'   => $start ?? array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
		);
	}

	/**
	 * Whether the builder is at its start: on the first step, with nothing picked and no preset. The ready builds and
	 * the guided start show there alone; a build begun is the shopper's own.
	 *
	 * @since 1.3.0
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 */
	public static function atStart( State $state, BuildLink $link ): bool {
		return array() === $link->picks && null === $link->preset && ( $state->kit->slots->keys()[0] ?? '' ) === $state->step;
	}

	/**
	 * A ready build's tile (spec: Presets; #134): its picture, name, a line on what it is, its total and its notes, and
	 * the GET form's fields that start it at the review, its part IDs as a build link writes them, each checked again
	 * when it arrives. The tile shows the build, so it takes each part's classes from another plugin, merged: a flagged
	 * deck blurs it as it blurs the deck's card (Cowork's review of 1.0.0, F19; D-309). A picture that is the deck's
	 * layer image, as a build Help me choose recommends may show, is marked drawn, as the card's is (D-408).
	 *
	 * @param State                     $state       The build's state.
	 * @param BuildLink                 $start       The link the tile starts.
	 * @param mixed                     $image       Its picture, as a card holds one, or null.
	 * @param string                    $name        Its name.
	 * @param string                    $description Its line, or empty.
	 * @param string                    $total       Its total, or empty for none shown.
	 * @param list<array{text: string}> $notes       Its notes.
	 * @param bool                      $drawn       Whether its picture is the deck's layer image, not a photo.
	 * @return array<string, mixed>
	 */
	public static function tile( State $state, BuildLink $start, mixed $image, string $name, string $description, string $total, array $notes, bool $drawn ): array {
		$photo = $drawn ? array( ThemeClasses::CLASS_PRESET_PHOTO, ThemeClasses::CLASS_PRESET_DRAWN ) : array( ThemeClasses::CLASS_PRESET_PHOTO );
		foreach ( $start->picks as $slot => $part ) {
			$photo = array_merge( $photo, explode( ' ', PartClasses::flagged( array(), $state->id, $slot, $part ) ) );
		}
		$fields = array();
		foreach ( $start->query( $state->kit->slots ) as $key => $value ) {
			$fields[] = array(
				'name'  => BuildLink::PARAM . '[' . $key . ']',
				'value' => Cast::str( $value ),
			);
		}
		return BoardPicture::image( $image ) + array(
			'name'           => $name,
			'description'    => $description,
			'hasDescription' => '' !== $description,
			'total'          => $total,
			'hasTotal'       => '' !== $total,
			'notes'          => $notes,
			'fields'         => $fields,
			'photoClasses'   => implode( ' ', array_unique( array_filter( $photo, static fn( string $name ): bool => '' !== $name ) ) ),
			/* translators: %s: a preset's name, such as Street. */
			'button'         => sprintf( __( 'Start from %s', 'creative-skateboard-builder' ), $name ),
		);
	}

	/**
	 * Where a step stands against the one shown, as its class and as a reader hears it.
	 *
	 * @param int    $number The step's place.
	 * @param int    $at     The place of the step shown.
	 * @param string $label  The step's label.
	 * @param string $pick   The part picked in a step done, or empty.
	 */
	public static function place( int $number, int $at, string $label, string $pick ): string {
		if ( $number < $at ) {
			return '' === $pick
				/* translators: %s: a step's label, such as Risers, done with nothing picked. */
				? sprintf( __( '%s, done', 'creative-skateboard-builder' ), $label )
				/* translators: 1: a step's label, such as Deck. 2: the part picked in it. */
				: sprintf( __( '%1$s, done: %2$s', 'creative-skateboard-builder' ), $label, $pick );
		}
		return $number === $at
			/* translators: %s: a step's label, such as Trucks. */
			? sprintf( __( '%s, current step', 'creative-skateboard-builder' ), $label )
			/* translators: %s: a step's label, such as Wheels. */
			: sprintf( __( '%s, to come', 'creative-skateboard-builder' ), $label );
	}
}
