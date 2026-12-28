<?php
/**
 * The guided start, Help me choose: its questions, and the builds they recommend with why (#134; S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuildStart;
use CreativeBranding\SkateboardBuilder\Front\GuideAnswers;
use CreativeBranding\SkateboardBuilder\Front\GuideKeys;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\Shown;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\GuideWords;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The guided start, Help me choose: its questions, and the builds they recommend with why (#134).
 *
 * @since 1.7.0
 */
final class GuideView {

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
		$results = null === $recommended ? array() : self::recommended( $state, $recommended, $link->guide, $base );
		// The kit's Help me choose, and a plugin's answer (D-409): off, the page draws none of it.
		$offered = Shown::guide( $state->id, $state->kit->settings );
		return array(
			'offered' => $offered,
			// At the start, until a width is pressed: that is the shopper's own answer, and the decks need the room.
			// Builds asked for stay with the width they bring (D-404).
			'shown'   => $offered && BuildStart::is( $state, $link ) && ( '' === $link->shelf->width || null !== $recommended ),
			'asked'   => $offered && null !== $recommended,
			// Everyone's, drawn by who the board is for: a button for a first board or a gift, a text link for the rest
			// (#380, D-3965).
			'button'  => BoardFor::read( LinkAdded::boardFor( $link ) )?->helped() ?? false,
			'summary' => null === $recommended ? __( 'Help me choose', 'creative-skateboard-builder' ) : __( 'Change your answers', 'creative-skateboard-builder' ),
			'intro'   => __( 'Answer what you know and leave the rest. Each answer is optional.', 'creative-skateboard-builder' ),
		) + self::questions( $state, $answer, $link->guide, $base ) + array(
			'heading' => __( 'Builds for you', 'creative-skateboard-builder' ),
			'reasons' => $results['reasons'] ?? array(),
			'tiles'   => $results['tiles'] ?? array(),
			'hasNone' => null !== $recommended && array() === ( $results['tiles'] ?? array() ),
			'none'    => __( 'The shop cannot make a build from these answers right now. Leave one blank, or skip to the builder.', 'creative-skateboard-builder' ),
			'width'   => $results['width'] ?? self::own( null, $state, $base ),
		);
	}

	/**
	 * The questions: the shoe size, from the kit's width guide, where it shows; where the shopper skates; the budget.
	 * Each may be left as Not sure, and the form's Show builds and Skip follow.
	 *
	 * @param State                $state   The build's state.
	 * @param array<string, mixed> $answer  The state's answer, for the shop's currency.
	 * @param GuideAnswers         $answers The answers the link brings.
	 * @param string               $base    The address of the page the builder is on, with no build in it.
	 * @return array<string, mixed>
	 */
	private static function questions( State $state, array $answer, GuideAnswers $answers, string $base ): array {
		$name  = LinkKeys::field( LinkKeys::GUIDE );
		$shoes = array();
		foreach ( WidthGuide::structured( $state->id, $state->kit->settings->guide ) as $at => $row ) {
			$shoes[] = self::choice( (string) $at, $row['shoe'], $at === $answers->shoe );
		}
		$styles = array_map( static fn( RidingStyle $style ): array => self::choice( $style->value, GuideWords::style( $style ), $style === $answers->style ), RidingStyle::cases() );
		return array(
			'shoe'   => array(
				'shown'   => array() !== $shoes,
				// The plugin's rows are US sizes; a shop's own say which sizes they are in their own words, as the width
				// guide's heading does.
				'legend'  => UsSizes::of( $state->kit->settings->guide ) ? __( 'Your shoe size (US)', 'creative-skateboard-builder' ) : __( 'Your shoe size', 'creative-skateboard-builder' ),
				'name'    => $name . '[' . GuideKeys::SHOE . ']',
				'choices' => array( self::choice( '', __( 'Not sure', 'creative-skateboard-builder' ), null === $answers->shoe ), ...$shoes ),
			),
			'style'  => array(
				'legend'  => __( 'Where do you skate?', 'creative-skateboard-builder' ),
				'name'    => $name . '[' . GuideKeys::STYLE . ']',
				'choices' => array( self::choice( '', __( 'Not sure', 'creative-skateboard-builder' ), null === $answers->style ), ...$styles ),
			),
			'budget' => array(
				/* translators: %s: the shop's currency symbol, such as $. */
				'label' => sprintf( __( 'Your budget (%s)', 'creative-skateboard-builder' ), Cast::str( Cast::map( $answer['currency'] ?? null )['symbol'] ?? null ) ),
				'hint'  => __( 'A whole amount. Leave it empty for any.', 'creative-skateboard-builder' ),
				'name'  => $name . '[' . GuideKeys::BUDGET . ']',
				'value' => null === $answers->budget ? '' : (string) $answers->budget,
			),
			'asks'   => array(
				'name'  => $name . '[' . GuideKeys::ASKED . ']',
				'value' => '1',
			),
			'submit' => __( 'Show builds', 'creative-skateboard-builder' ),
			'skip'   => array(
				'url'  => $base,
				'text' => __( 'Skip to the builder', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * One answer to a question, as a radio.
	 *
	 * @param string $value   Its value.
	 * @param string $label   Its label.
	 * @param bool   $checked Whether the link brings it.
	 * @return array{value: string, label: string, checked: bool}
	 */
	private static function choice( string $value, string $label, bool $checked ): array {
		return array(
			'value'   => $value,
			'label'   => $label,
			'checked' => $checked,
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
	private static function recommended( State $state, array $recommended, GuideAnswers $answers, string $base ): array {
		$width  = $recommended['width'] ?? null;
		$builds = Cast::items( $recommended['builds'] ?? null );
		$tiles  = array();
		foreach ( $builds as $build ) {
			$build = Cast::map( $build );
			$tier  = $build['tier'] ?? null;
			if ( $tier instanceof Tier ) {
				$tiles[] = self::tile( $state, $build, $tier );
			}
		}
		return array(
			'reasons' => array_map( static fn( string $text ): array => array( 'text' => $text ), array_merge( self::sizes( $recommended, $answers ), self::counted( $recommended, $answers, $builds ) ) ),
			'tiles'   => $tiles,
			'width'   => self::own( $width instanceof Measure ? $width : null, $state, $base ),
		);
	}

	/**
	 * Why, of the sizes: the deck width and the shoe size it is for, or that no deck for the shoe is in stock; and the
	 * wheel sizes and where they suit.
	 *
	 * @param array<string, mixed> $recommended What `GuidedStart` recommends.
	 * @param GuideAnswers         $answers     The answers.
	 * @return list<string>
	 */
	private static function sizes( array $recommended, GuideAnswers $answers ): array {
		$reasons = array();
		$width   = $recommended['width'] ?? null;
		$shoe    = Cast::str( $recommended['shoe'] ?? null );
		if ( $width instanceof Measure ) {
			$reasons[] = '' === $shoe
				? sprintf( /* translators: %s: a deck width, such as 8.25″. */ __( 'Deck width %s.', 'creative-skateboard-builder' ), MeasureWords::measure( $width ) )
				: sprintf( /* translators: 1: a deck width, such as 8.25″. 2: a shoe size from the kit's width guide, such as 8.5 to 9. */ __( 'Deck width %1$s, for shoe size %2$s.', 'creative-skateboard-builder' ), MeasureWords::measure( $width ), $shoe );
		} elseif ( Cast::bool( $recommended['noDeck'] ?? null ) ) {
			/* translators: %s: a shoe size from the kit's width guide, such as 8.5 to 9. */
			$reasons[] = sprintf( __( 'No deck for shoe size %s is in stock right now, so the builds take any width.', 'creative-skateboard-builder' ), $shoe );
		}
		$wheels = $recommended['wheels'] ?? null;
		if ( $wheels instanceof Span ) {
			$reasons[] = null === $answers->style
				? sprintf( /* translators: %s: wheel sizes, such as 50 mm to 54 mm. */ __( 'Wheels of %s.', 'creative-skateboard-builder' ), MeasureWords::span( $wheels ) )
				: GuideWords::wheelsFor( $answers->style, $wheels );
		}
		return $reasons;
	}

	/**
	 * Why, of the money and the count: a budget left out, the builds against the budget, and how many builds.
	 *
	 * @param array<string, mixed> $recommended What `GuidedStart` recommends.
	 * @param GuideAnswers         $answers     The answers.
	 * @param list<mixed>          $builds      The builds recommended.
	 * @return list<string>
	 */
	private static function counted( array $recommended, GuideAnswers $answers, array $builds ): array {
		$reasons = array();
		if ( $answers->budgetLeftOut ) {
			// What was typed is no amount even forgiven (D-433): said, with the fix, so the builds are not taken for
			// builds within it.
			/* translators: %s: an example amount, such as 150. */
			$reasons[] = sprintf( __( 'Your budget was left out: type an amount, such as %s.', 'creative-skateboard-builder' ), PlainNumber::of( 150 ) );
		}
		return array() === $builds ? $reasons : array( ...$reasons, ...self::fits( $recommended, $builds ) );
	}

	/**
	 * Why, of builds there are: against the budget where one was given, and how many.
	 *
	 * @param array<string, mixed>  $recommended What `GuidedStart` recommends.
	 * @param non-empty-list<mixed> $builds      The builds recommended.
	 * @return non-empty-list<string>
	 */
	private static function fits( array $recommended, array $builds ): array {
		$reasons = array();
		$over    = Cast::bool( $recommended['over'] ?? null );
		if ( is_int( $recommended['budget'] ?? null ) ) {
			$reasons[] = $over
				? sprintf( /* translators: %s: the cheapest build's total, such as $184.00. */ __( 'No build comes within your budget. The closest is %s.', 'creative-skateboard-builder' ), Cast::str( Cast::map( $builds[0] )['total'] ?? null ) )
				: __( 'Every build here is within your budget.', 'creative-skateboard-builder' );
		}
		// Over the budget the closest is shown alone; the count is still of every build that fits (F40, #163).
		$fit = $over ? max( count( $builds ), Cast::int( $recommended['fit'] ?? null ) ) : count( $builds );
		/* translators: %s: how many builds, such as 3. */
		$reasons[] = sprintf( _n( '%s build fits and is in stock.', '%s builds fit and are in stock.', $fit, 'creative-skateboard-builder' ), PlainNumber::of( $fit ) );
		return $reasons;
	}

	/**
	 * A recommended build's tile, named by its tier, that starts it at the review.
	 *
	 * @param State                $state The build's state.
	 * @param array<string, mixed> $build The build, as `GuidedStart` recommends it.
	 * @param Tier                 $tier  Its tier.
	 * @return array<string, mixed>
	 */
	private static function tile( State $state, array $build, Tier $tier ): array {
		$picks = array();
		foreach ( Cast::map( $build['picks'] ?? null ) as $slot => $part ) {
			$picks[ $slot ] = Cast::int( $part );
		}
		$over = Cast::str( $build['over'] ?? null );
		return PresetsView::tile(
			$state,
			new BuildLink( $picks, null, State::REVIEW ),
			$build['image'] ?? null,
			GuideWords::tier( $tier ),
			GuideWords::tierLine( $tier ),
			Cast::str( $build['total'] ?? null ),
			/* translators: %s: an amount of money, such as $12.00. */
			'' === $over ? array() : array( array( 'text' => sprintf( __( 'Over your budget by %s.', 'creative-skateboard-builder' ), $over ) ) ),
			Cast::bool( $build['drawn'] ?? null )
		);
	}

	/**
	 * Build your own at the width recommended: the deck step's shelf at it, or nothing where no width was.
	 *
	 * @param Measure|null $width The width recommended, or null.
	 * @param State        $state The build's state.
	 * @param string       $base  The address of the page the builder is on, with no build in it.
	 * @return array{shown: bool, url: string, text: string}
	 */
	private static function own( ?Measure $width, State $state, string $base ): array {
		if ( null === $width ) {
			return array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			);
		}
		return array(
			'shown' => true,
			'url'   => ( new BuildLink() )->shelved( new ShelfQuery( SizeName::of( $width ) ) )->address( $base, $state->kit->slots ),
			/* translators: %s: a deck width, such as 8.25″. */
			'text'  => sprintf( __( 'Build your own at %s', 'creative-skateboard-builder' ), MeasureWords::measure( $width ) ),
		);
	}
}
