<?php
/**
 * The build link's own keys, named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\AloneMode;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtworkState;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\FromCart;
use CreativeBranding\SkateboardBuilder\Front\GuideKeys;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\WidthHelp;
use CreativeBranding\SkateboardBuilder\Support\DeckAloneKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The 1.9.0 release audit's COH-B3-9 (D-2344): the link's own keys were spelt in `BuildLink` and again in each form
 * field the step's views write, so a key renamed on one side would have sent a field the link no longer reads.
 */
final class LinkKeysTest extends TestCase {

	public function test_each_key_is_a_field_of_the_link(): void {
		$keys = ( new ReflectionClass( LinkKeys::class ) )->getConstants();
		self::assertNotEmpty( $keys );
		foreach ( $keys as $key ) {
			self::assertIsString( $key );
			self::assertMatchesRegularExpression( '/\A_[a-z]+\z/', $key );
			self::assertSame( BuildLink::PARAM . '[' . $key . ']', LinkKeys::field( $key ) );
		}
		self::assertCount( count( $keys ), array_unique( $keys ) );
	}

	/**
	 * The code alone is read: a comment may name a key as the address shows it.
	 */
	public function test_no_view_or_the_link_spells_a_key_of_its_own(): void {
		$keys  = array_values( ( new ReflectionClass( LinkKeys::class ) )->getConstants() );
		$found = array();
		foreach ( SourceCode::files( 'src/Front' ) as $file ) {
			if ( 'LinkKeys.php' === basename( $file ) ) {
				continue;
			}
			$code = SourceCode::code( $file );
			foreach ( $keys as $key ) {
				if ( str_contains( $code, "'" . $key . "'" ) || str_contains( $code, '[' . $key . ']' ) ) {
					$found[] = basename( $file ) . ': ' . $key;
				}
			}
		}
		self::assertSame( array(), $found );
	}

	// The 1.13.0 whole read's F6-4: the keys 1.13.0 adds each live beside the code that reads it, in the front, as the
	// classes that shipped gain no constant (D-1351); each is a field of the link, none another's, and none the add's
	// own `alone` field, a different key from the link's `_alone`.
	public function test_the_keys_1_13_0_adds_are_front_link_fields_apart_from_each_other_and_the_adds(): void {
		$added = array( BoardFor::KEY, AloneMode::KEY, WidthHelp::KEY, ArtworkState::KEY, FromCart::KEY );
		$keys  = array_values( ( new ReflectionClass( LinkKeys::class ) )->getConstants() );
		foreach ( $added as $key ) {
			self::assertMatchesRegularExpression( '/\A_[a-z]+\z/', $key );
			self::assertNotContains( $key, $keys, 'not one of LinkKeys\' own' );
		}
		self::assertCount( count( $added ), array_unique( $added ) );
		self::assertNotContains( DeckAloneKeys::REQUEST, $added );
		self::assertSame( array(), SourceCode::holding( 'CartArts::MARK' ), 'no front key in a port' );
	}

	// The 1.13.0 whole read's F5-4: a field under the build's parameter is written by LinkKeys::field() alone, in the
	// code and the templates, so its shape has one home.
	public function test_only_link_keys_writes_a_field_under_the_builds_parameter(): void {
		self::assertSame( array( 'Front/LinkKeys.php' ), SourceCode::holding( "PARAM . '['" ) );
		$templates = array_values( array_filter( SourceCode::files( 'templates' ), static fn( string $file ): bool => str_contains( (string) file_get_contents( dirname( __DIR__, 3 ) . '/' . $file ), "PARAM . '['" ) ) );
		self::assertSame( array(), $templates );
	}

	/**
	 * The guide's answers' keys are named once, in `GuideKeys`, for the form's fields (`GuideView`) and the link's
	 * reading and writing (`GuideAnswers`), which each spelt `shoe`, `style`, `budget` and `asked` (the 1.14.0 audit's
	 * FRT-303, D-402). It covers the form's field names and the link's reads and writes; the view's and a row's own keys of the same
	 * names are not query keys.
	 */
	public function test_the_guide_s_keys_are_named_once(): void {
		self::assertSame( array( 'shoe', 'style', 'budget', 'asked' ), array( GuideKeys::SHOE, GuideKeys::STYLE, GuideKeys::BUDGET, GuideKeys::ASKED ) );
		foreach ( array( 'src/Front/BuilderView/GuideView.php', 'src/Front/GuideAnswers.php' ) as $file ) {
			self::assertDoesNotMatchRegularExpression( "/'\\[(shoe|style|budget|asked)\\]'|\\$(sent|query)\\[\\s*'(shoe|style|budget|asked)'/", SourceCode::code( $file ), $file );
		}
	}

	/**
	 * `BuildLink`'s docblock names every underscore key the link writes, LinkKeys' own and the ones 1.13.0 added beside
	 * the code that reads them (the 1.14.0 audit's FRT-108): it stopped at `_cart`, leaving out `_saved`, `_guide`,
	 * `_choose`, `_alone` and `_fit`. It reads the docblock, not what each key means.
	 */
	public function test_the_links_docblock_names_each_key_it_writes(): void {
		$keys = array_values( ( new ReflectionClass( LinkKeys::class ) )->getConstants() );
		$keys = array( ...$keys, AloneMode::KEY, WidthHelp::KEY, ArtworkState::KEY, FromCart::KEY );
		$doc  = (string) ( new ReflectionClass( BuildLink::class ) )->getDocComment();
		$left = array_values( array_filter( $keys, static fn( mixed $key ): bool => ! str_contains( $doc, '`' . (string) $key . '`' ) ) );
		self::assertSame( array(), $left );
	}
}
