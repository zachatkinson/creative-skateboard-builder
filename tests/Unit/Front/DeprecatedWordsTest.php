<?php
/**
 * The delegates `Front\Words` keeps say what their moved classes say.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use PHPUnit\Framework\TestCase;

/**
 * SPEC-12 (D-2001): the delegates `Front\Words` keeps stay (the 1.7.0 names that aliased moved classes went in 1.12.0,
 * D-3686), each asking its moved class; each is called here with no WordPress, so Infection mutates them (TEST-1, D-2140): a
 * delegate that stops asking its moved class fails.
 */
final class DeprecatedWordsTest extends TestCase {

	/**
	 * A finding of R3's on the wheels, with its values.
	 *
	 * @param MessageCode $code The finding's code.
	 */
	private static function wheels( MessageCode $code ): Finding {
		$values = array(
			'wheel_diameter' => Measure::millimetres( 580000 ),
			'limit'          => Measure::millimetres( 560000 ),
			'over'           => Measure::millimetres( 20000 ),
			'riser'          => Measure::inches( 2500 ),
		);
		return new Finding( RuleId::R3, Severity::Block, $code, Source::Maker, array( 'wheels' ), array_intersect_key( $values, array_flip( $code->values() ) ) );
	}

	public function test_the_delegates_words_keeps_say_what_their_moved_classes_say(): void {
		$riser  = self::wheels( MessageCode::WheelNeedsRiser );
		$length = Measure::inches( 12500 );
		$span   = new Span( Measure::millimetres( 500000 ), Measure::millimetres( 540000 ) );
		$tier   = Tier::cases()[0];
		$said   = array(
			'measure'    => array( \CreativeBranding\SkateboardBuilder\Words\MeasureWords::measure( $length, true ), Words::measure( $length, true ) ),
			'measure, whole' => array( \CreativeBranding\SkateboardBuilder\Words\MeasureWords::measure( $length ), Words::measure( $length ) ),
			'span'       => array( \CreativeBranding\SkateboardBuilder\Words\MeasureWords::span( $span ), Words::span( $span ) ),
			'short'      => array( \CreativeBranding\SkateboardBuilder\Words\FindingWords::short( $riser ), Words::short( $riser ) ),
			'hidden'     => array( \CreativeBranding\SkateboardBuilder\Words\FindingWords::hidden( MessageCode::BoltsTooShort, 3 ), Words::hidden( MessageCode::BoltsTooShort, 3 ) ),
			'refusal'    => array( \CreativeBranding\SkateboardBuilder\Words\RefusalWords::refusal( CartRefusal::cases()[0] ), Words::refusal( CartRefusal::cases()[0] ) ),
			'named'      => array( \CreativeBranding\SkateboardBuilder\Words\RefusalWords::named( Problem::cases()[0], 'Wheels', 'Red wheels' ), Words::named( Problem::cases()[0], 'Wheels', 'Red wheels' ) ),
			'only'       => array( \CreativeBranding\SkateboardBuilder\Words\CardWords::only( '8.5″' ), Words::only( '8.5″' ) ),
			'either'     => array( \CreativeBranding\SkateboardBuilder\Words\ListWords::either( array( '8″', '8.25″' ) ), Words::either( array( '8″', '8.25″' ) ) ),
			'style'      => array( \CreativeBranding\SkateboardBuilder\Words\GuideWords::style( RidingStyle::Street ), Words::style( RidingStyle::Street ) ),
		);
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->name, ( new \ReflectionClass( Words::class ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) );
		sort( $methods );
		$called = array_values( array_unique( array_map( static fn( string $name ): string => explode( ',', $name )[0], array_keys( $said ) ) ) );
		sort( $called );
		self::assertSame( $methods, $called, 'every delegate is called' );
		foreach ( $said as $method => [ $moved, $kept ] ) {
			self::assertNotSame( '', $moved, $method . '() says something' );
			self::assertSame( $moved, $kept, $method . '()' );
		}
		self::assertNotSame( Words::measure( $length ), Words::measure( $length, true ), 'a fraction is passed on' );
	}
}
