<?php
/**
 * "Help me pick a width" under the deck step's width question.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightChart;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Suggested;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WidthSuggestion;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Look\Width;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Front\WidthHelp;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\HeightWords;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\RangeWords;
use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Help me pick a width" (#381, D-3885): inside "Not sure? Help me pick a width", a button of the step's GET form for
 * each shoe size of the kit's width guide, each height of the chart by height (D-3886), and "I don't know their size",
 * the kit's most common adult width (D-3887). Once one is pressed, the server's answer: one line why, and the width
 * suggested with its count, or, where none of it is in stock, the nearest widths that are, with theirs (D-3888). The
 * domain decides the width; this class words it.
 *
 * @since 1.13.0
 */
final class WidthHelpView {

	/**
	 * The help, as the view carries it.
	 *
	 * @since 1.13.0
	 *
	 * @param HelpAsked                  $asked   What the request asks of the help, and the kit's common width.
	 * @param int                        $kit     The kit product's ID.
	 * @param SizeGuide|null             $sizes   The kit's width guide.
	 * @param array<string, mixed>       $shelf   The answer's shelf.
	 * @param list<array<string, mixed>> $options The width question's buttons, by their `value`.
	 * @return array<string, mixed>
	 */
	public static function help( HelpAsked $asked, int $kit, ?SizeGuide $sizes, array $shelf, array $options ): array {
		$sizes ??= SizeGuide::plugins();
		$fit     = $asked->fit;
		$shoes   = array();
		foreach ( WidthGuide::structured( $kit, $sizes ) as $at => $row ) {
			$shoes[] = self::choice( WidthHelp::value( WidthHelp::SHOE, $at ), $row['shoe'], $fit );
		}
		$heights = array();
		foreach ( HeightChart::rows() as $at => $row ) {
			$heights[] = self::choice( WidthHelp::value( WidthHelp::HEIGHT, $at ), HeightWords::row( $row ), $fit );
		}
		$span = '' === $fit ? null : WidthHelp::span( $fit, $kit, $sizes, $asked->common );
		return array(
			'name'   => LinkKeys::field( WidthHelp::KEY ),
			'intro'  => __( 'Pick what you know, and the builder suggests a width.', 'creative-skateboard-builder' ),
			// The plugin's rows are US sizes; a shop's own say which sizes they are in their own words, as the table does.
			'charts' => array(
				array(
					'key'     => WidthHelp::SHOE,
					'legend'  => null === $sizes->rows ? __( 'By shoe size (US)', 'creative-skateboard-builder' ) : __( 'By shoe size', 'creative-skateboard-builder' ),
					'options' => $shoes,
				),
				array(
					'key'     => WidthHelp::HEIGHT,
					'legend'  => __( 'By height', 'creative-skateboard-builder' ),
					'options' => $heights,
				),
			),
			'common' => self::choice( WidthHelp::COMMON, WidthHelpWords::unknown(), $fit ),
			'said'   => null === $span ? self::unsaid() : self::said( $fit, $span, self::row( $fit, $kit, $sizes ), $shelf, $options ),
		);
	}

	/**
	 * What the builder's status region says: the suggestion where one was asked, or what it said already.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $step   The view's step.
	 * @param string               $status What the status region says of the build.
	 */
	public static function status( array $step, string $status ): string {
		$guide = Cast::map( Cast::map( Cast::map( $step['shelf'] ?? null )['width'] ?? null )['guide'] ?? null );
		$said  = Cast::str( Cast::map( Cast::map( $guide['help'] ?? null )['said'] ?? null )['status'] ?? null );
		return '' === $said ? $status : $said;
	}

	/**
	 * No help, where the kit hides its width guide: every key there, empty, so the state route's answer carries nothing
	 * of it.
	 *
	 * @since 1.13.0
	 *
	 * @return array<string, mixed>
	 */
	public static function none(): array {
		return array(
			'name'   => '',
			'intro'  => '',
			'charts' => array(),
			'common' => self::choice( '', '', 'none' ),
			'said'   => self::unsaid(),
		);
	}

	/**
	 * A button of the help.
	 *
	 * @param string $value Its value.
	 * @param string $text  Its words.
	 * @param string $fit   What the link asks.
	 * @return array{value: string, text: string, pressed: string}
	 */
	private static function choice( string $value, string $text, string $fit ): array {
		return array(
			'value'   => $value,
			'text'    => $text,
			'pressed' => $value === $fit ? 'true' : 'false',
		);
	}

	/**
	 * Nothing asked, nothing said: every key there, as the store merges answers.
	 *
	 * @return array{shown: false, text: string, nearest: string, status: string, widths: list<array<string, mixed>>}
	 */
	private static function unsaid(): array {
		return array(
			'shown'   => false,
			'text'    => '',
			'nearest' => '',
			'status'  => '',
			'widths'  => array(),
		);
	}

	/**
	 * The words of the row asked: a shoe size as the guide writes it, or a height's.
	 *
	 * @param string    $fit   What was asked.
	 * @param int       $kit   The kit product's ID.
	 * @param SizeGuide $sizes The kit's width guide.
	 */
	private static function row( string $fit, int $kit, SizeGuide $sizes ): string {
		[ $chart, $at ] = explode( '-', $fit . '-' );
		$at             = (int) $at;
		if ( WidthHelp::HEIGHT === $chart ) {
			$row = HeightChart::row( $at );
			return null === $row ? '' : HeightWords::row( $row );
		}
		return WidthGuide::structured( $kit, $sizes )[ $at ]['shoe'] ?? '';
	}

	/**
	 * The answer to what was pressed: why, and the widths to press.
	 *
	 * @param string                     $fit     What was asked.
	 * @param Span                       $span    The deck widths it comes to.
	 * @param string                     $row     The row's words.
	 * @param array<string, mixed>       $shelf   The answer's shelf.
	 * @param list<array<string, mixed>> $options The width question's buttons.
	 * @return array{shown: true, text: string, nearest: string, status: string, widths: list<array<string, mixed>>}
	 */
	private static function said( string $fit, Span $span, string $row, array $shelf, array $options ): array {
		$suggested = WidthSuggestion::of( $span, self::widths( $shelf ) );
		$text      = self::why( $fit, $span, $row, $suggested->width );
		$nearest   = match ( $suggested->code ) {
			Suggested::InStock => '',
			Suggested::Nearest => __( 'The nearest widths in stock:', 'creative-skateboard-builder' ),
			Suggested::None    => __( 'No deck is in stock in any width right now.', 'creative-skateboard-builder' ),
		};
		$buttons = array();
		foreach ( null === $suggested->width ? $suggested->nearest : array( $suggested->width ) as $width ) {
			foreach ( $options as $option ) {
				if ( SizeName::of( $width->width ) === ( $option['value'] ?? null ) ) {
					$buttons[] = $option;
				}
			}
		}
		return array(
			'shown'   => true,
			'text'    => $text,
			'nearest' => $nearest,
			// Heard once in the builder's status region, as the answer comes (#381).
			'status'  => '' === $nearest ? $text : ListWords::sentences( $text, $nearest ),
			'widths'  => $buttons,
		);
	}

	/**
	 * The widths the kit's decks come in, with how many of each are in stock, from the answer's shelf.
	 *
	 * @param array<string, mixed> $shelf The answer's shelf.
	 * @return list<Width>
	 */
	private static function widths( array $shelf ): array {
		$widths = array();
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width = Cast::map( $width );
			$size  = SizeName::read( Cast::str( $width['value'] ?? null ) );
			if ( null !== $size ) {
				$widths[] = new Width( $size, Cast::int( $width['in_stock'] ?? null ) );
			}
		}
		return $widths;
	}

	/**
	 * Why, in one line: the width to try and what it comes from, or that none of it is in stock.
	 *
	 * @param string     $fit       What was asked.
	 * @param Span       $span      The deck widths it comes to.
	 * @param string     $row       The row's words.
	 * @param Width|null $suggested The width suggested, or null where none of the row's is in stock.
	 */
	private static function why( string $fit, Span $span, string $row, ?Width $suggested ): string {
		$widths = self::span( $span );
		if ( null === $suggested ) {
			return match ( true ) {
				/* translators: %s: a deck width, such as 8.25″. */
				WidthHelp::COMMON === $fit => sprintf( __( 'The shop\'s most common width for adults is %s, and none is in stock right now.', 'creative-skateboard-builder' ), $widths ),
				/* translators: 1: a range of heights, such as 5′3″ to 5′8″ (160 cm to 173 cm). 2: deck widths, such as 7.75″ to 8″. */
				str_starts_with( $fit, WidthHelp::HEIGHT ) => sprintf( __( 'Riders of %1$s usually ride %2$s, and none is in stock right now.', 'creative-skateboard-builder' ), $row, $widths ),
				/* translators: 1: a shoe size from the kit's width guide, such as 8.5 to 9. 2: deck widths, such as 8″ to 8.25″. */
				default => sprintf( __( 'Riders with shoe size %1$s usually ride %2$s, and none is in stock right now.', 'creative-skateboard-builder' ), $row, $widths ),
			};
		}
		$width = MeasureWords::measure( $suggested->width );
		return match ( true ) {
			/* translators: %s: a deck width, such as 8.25″. */
			WidthHelp::COMMON === $fit => sprintf( __( 'Try %s: the shop\'s most common width for adults.', 'creative-skateboard-builder' ), $width ),
			/* translators: 1: a deck width, such as 8″. 2: a range of heights, such as 5′3″ to 5′8″ (160 cm to 173 cm). 3: deck widths, such as 7.75″ to 8″. */
			str_starts_with( $fit, WidthHelp::HEIGHT ) => sprintf( __( 'Try %1$s: riders of %2$s usually ride %3$s.', 'creative-skateboard-builder' ), $width, $row, $widths ),
			/* translators: 1: a deck width, such as 8″. 2: a shoe size from the kit's width guide, such as 8.5 to 9. 3: deck widths, such as 8″ to 8.25″. */
			default => sprintf( __( 'Try %1$s: riders with shoe size %2$s usually ride %3$s.', 'creative-skateboard-builder' ), $width, $row, $widths ),
		};
	}

	/**
	 * A row's deck widths, as the guide's table says them: "8″ to 8.25″", "8.25″ and wider", or one alone.
	 *
	 * @param Span $span The widths.
	 */
	private static function span( Span $span ): string {
		if ( null === $span->to ) {
			/* translators: %s: a deck width, such as 8.25″. */
			return sprintf( __( '%s and wider', 'creative-skateboard-builder' ), MeasureWords::measure( $span->from ) );
		}
		return $span->from->equals( $span->to ) ? MeasureWords::measure( $span->from ) : RangeWords::of( MeasureWords::measure( $span->from ), MeasureWords::measure( $span->to ) );
	}
}
