<?php
/**
 * The previous release's code, held to the members of this release's classes it reaches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\MethodSignatures;
use CreativeBranding\SkateboardBuilder\Tests\Support\PreviousReaches;
use PHPUnit\Framework\TestCase;

/**
 * D-1610: the direction PreviousMembersTest leaves out. A request that began on the previous release keeps the classes
 * it has loaded and loads this release's for the rest once the files are replaced (D-208). The previous release's code
 * then reaches this release's classes by name: a constant, a static method, or an instance method on an object its
 * property or parameter is typed with. A member this release removed stops that request with "Undefined constant" or
 * "Call to undefined method": 1.6.0's StepShelf calls `Shelf::named()`, which 1.7.0's Shelf had lost.
 * PreviousContainerTest holds the services' methods (D-1271) and the constructors (D-1450); this holds every class.
 *
 * `reaches.json` is the previous release's reaches, read from its files by `tests/Support/PreviousReaches` (made again
 * with `php tests/Support/write-previous-reaches.php`, each release), so the check needs no tag. Where the tag is in
 * the checkout, a test makes the list again from `git archive` and holds the fixture to it.
 */
final class PreviousReachesTest extends TestCase {

	private const RULE = 'A release keeps every member the previous release\'s code reaches on its classes: a moved member stays as an @api delegate to its new home, a constant with its value, until no release a shop updates from reaches it (D-1610, D-208).';

	public function test_the_previous_releases_code_reaches_no_member_this_releases_class_lacks(): void {
		$fixture = self::fixture();
		self::assertGreaterThan( 1000, count( $fixture['members'] ), 'the previous release\'s reaches' );
		$previous = (array) json_decode( (string) file_get_contents( __DIR__ . '/../Fixtures/previous-release/members.json' ), true );
		self::assertSame( array(), PreviousReaches::unanswered( $fixture['members'], $previous ), self::RULE );
	}

	// D-3180: 1.10.0's `NameKeyHolds` calls `$files->adopt()` on a `Port\GraphicFiles` it has narrowed to
	// `GraphicStems`, which the scan reads as a reach on `GraphicFiles`. A reach the previous release's own copy of the
	// class could not answer was narrowed there, and is not held against this release's; one it could answer is.
	public function test_a_call_the_previous_releases_own_class_could_not_answer_is_not_held(): void {
		$files = 'CreativeBranding\\SkateboardBuilder\\Port\\GraphicFiles';
		$reach = array( 'Port\\GraphicFiles->adopt()' => array( 'Service\\NameKeyHolds' ) );
		self::assertSame( array(), PreviousReaches::unanswered( $reach, array( $files => array( 'methods' => array( 'found' ) ) ) ) );
		self::assertSame( array( 'Port\\GraphicFiles->adopt() (Service\\NameKeyHolds)' ), PreviousReaches::unanswered( $reach, array( $files => array( 'methods' => array( 'adopt' ) ) ) ), 'one its copy had is held' );
		self::assertSame( array( 'Port\\GraphicFiles->adopt() (Service\\NameKeyHolds)' ), PreviousReaches::unanswered( $reach ), 'with no members given, as before' );
	}

	public function test_a_method_both_releases_have_takes_the_same_arguments_in_both(): void {
		$fixture = self::fixture();
		self::assertGreaterThan( 1000, count( $fixture['signatures'] ), 'the previous release\'s public methods' );
		self::assertSame( array(), MethodSignatures::unfit( $fixture['signatures'], MethodSignatures::of( dirname( __DIR__, 2 ) ) ), 'Either release\'s code calls a method both have on either\'s copy of its class across an update, so it needs as many arguments in both, each of the same type; one that must change goes on a class of its own, and the old one stays as @api (D-208, D-1614).' );
	}

	public function test_the_fixture_is_what_the_previous_release_reaches(): void {
		$release = self::fixture()['release'];
		$root    = dirname( __DIR__, 2 );
		$tag     = 'v' . $release;
		exec( 'git -C ' . escapeshellarg( $root ) . ' rev-parse --verify --quiet ' . escapeshellarg( $tag . '^{commit}' ) . ' 2>/dev/null', $output, $status );
		if ( 0 !== $status ) {
			self::markTestSkipped( $tag . ' is not in this checkout; reaches.json stands for it' );
		}
		$folder = sys_get_temp_dir() . '/cbuild-reaches-' . getmypid();
		mkdir( $folder );
		try {
			exec( 'git -C ' . escapeshellarg( $root ) . ' archive ' . escapeshellarg( $tag ) . ' | tar -x -C ' . escapeshellarg( $folder ), $output, $status );
			self::assertSame( 0, $status, 'git archive ' . $tag );
			self::assertSame( PreviousReaches::fixture( $folder, $release ), self::fixture(), 'reaches.json is ' . $tag . '\'s: php tests/Support/write-previous-reaches.php <its folder> ' . $release );
		} finally {
			exec( 'rm -rf ' . escapeshellarg( $folder ) );
		}
	}

	public function test_a_constant_or_static_method_new_on_a_class_the_previous_release_shipped_is_reached_from_another_class(): void {
		self::assertSame( array(), self::unjudged(), 'A release adds no constant and no static method to a class the previous release shipped (docs/STANDARDS.md, D-1351). PreviousMembersTest judges each one another class reaches; one only its own class reaches escapes it, so it is private, or on a class of its own (D-1612).' );
	}

	public function test_a_call_on_a_typed_property_or_parameter_is_read_with_its_class(): void {
		$calls = PreviousReaches::calls(
			<<<'PHP'
			<?php
			namespace CreativeBranding\SkateboardBuilder\A;
			use CreativeBranding\SkateboardBuilder\B\Shelf;
			use CreativeBranding\SkateboardBuilder\B\Card as Tile;
			use Outside\Thing;
			interface Port { public function of( Shelf $s ): void; }
			final class Step {
				private Shelf $shelf;
				private ?\CreativeBranding\SkateboardBuilder\B\Look $look = null;
				private Thing $thing;
				public function __construct( private readonly Tile $tile, private string $name, Tile $loose ) {
					$loose->drawn();
				}
				public function of( Shelf $other, int $n, Shelf|Tile $either ): void {
					$this->shelf->named();
					$this->tile?->label();
					$this->look->sized();
					$other->first();
					$either->never();
					$this->name->never();
					$this->thing->never();
					$fn = static fn( \CreativeBranding\SkateboardBuilder\B\Look $other ) => $other->facet();
					$other->second();
					$box = static function ( Tile $other ) { return $other->third(); };
					$other->fourth();
				}
			}
			PHP
		);
		$read  = array_map( static fn( array $call ): string => str_replace( 'creativebranding\\skateboardbuilder\\', '', $call['from'] . ': ' . $call['class'] . '->' . $call['method'] ), $calls );
		self::assertSame(
			array(
				'a\step: b\card->drawn',
				'a\step: b\shelf->named',
				'a\step: b\card->label',
				'a\step: b\look->sized',
				'a\step: b\shelf->first',
				'a\step: b\look->facet',
				'a\step: b\shelf->second',
				'a\step: b\card->third',
				'a\step: b\shelf->fourth',
			),
			$read,
			'a typed property, a promoted one, a parameter, and a closure\'s or an arrow function\'s own parameters for their bodies alone; a scalar, a class outside the plugin or a union of no one class is no call to hold'
		);
	}

	/**
	 * D-1900's note, the 1.13.0 release audit's ADM-12 (D-3899): 1.12.0's `RowsField` called `listed()`, `carries()`
	 * and `range()` on a local `Field::rows()` returned, which the reader did not follow, so the fixture missed them.
	 * A local assigned from a static call that returns its class is typed with it in its function.
	 */
	public function test_a_call_on_a_local_a_static_call_returned_is_read_with_its_class(): void {
		$calls = PreviousReaches::calls(
			<<<'PHP'
			<?php
			namespace CreativeBranding\SkateboardBuilder\A;
			use CreativeBranding\SkateboardBuilder\B\Field;
			final class Maker {
				public static function of(): Field {
					$field = Field::rows( 'a' );
					$field = $field->carries( 'b' );
					$other = Field::label( 'c' );
					$other->never();
					return $field->listed( array() );
				}
			}
			PHP,
			array( 'creativebranding\\skateboardbuilder\\b\\field' => array( 'rows', 'carries', 'listed' ) )
		);
		$read  = array_map( static fn( array $call ): string => str_replace( 'creativebranding\\skateboardbuilder\\', '', $call['class'] . '->' . $call['method'] ), $calls );
		self::assertSame( array( 'b\\field->carries', 'b\\field->listed' ), $read, 'the calls on the local; one a static call that returns no Field typed is no call to hold' );
	}

	public function test_a_member_gone_moved_or_made_private_is_unanswered(): void {
		$missing = PreviousReaches::unanswered(
			array(
				'Support\\Options::CACHE_GROUP'           => array( 'Front\\Kept' ),
				'Support\\Options::NO_SUCH'               => array( 'Front\\Kept' ),
				'Domain\\Measure\\SizeName::of()'         => array( 'Front\\Kept' ),
				'Domain\\Measure\\SizeName->of()'         => array( 'Front\\Kept' ),
				'Domain\\Measure\\SizeName::nothing()'    => array( 'Front\\Kept' ),
				'Gone\\Class::THING'                      => array( 'Front\\Kept' ),
				'Gone\\Class->thing()'                    => array( 'Front\\Kept' ),
			)
		);
		self::assertSame(
			array(
				'Support\\Options::NO_SUCH (Front\\Kept)',
				'Domain\\Measure\\SizeName::nothing() (Front\\Kept)',
				'Gone\\Class::THING: the class is gone (Front\\Kept)',
			),
			$missing,
			'a static call or a constant on a class this release lacks stops the request; an instance call on one can only be on the old release\'s own object'
		);
	}

	/**
	 * Each public constant and public static method this release declares on a class the previous release shipped, that
	 * class's own and not the previous release's, which no other class in `src/` or `templates/` reaches by name.
	 *
	 * @return list<string>
	 */
	private static function unjudged(): array {
		require_once dirname( __DIR__, 2 ) . '/tools/upgrade/calls.php';
		$root    = dirname( __DIR__, 2 );
		$members = (array) json_decode( (string) file_get_contents( __DIR__ . '/../Fixtures/previous-release/members.json' ), true );
		$reached = array();
		foreach ( cbuild_calls_files( $root ) as $file ) {
			foreach ( cbuild_calls_members_in( (string) file_get_contents( $file ) )['reached'] as $reach ) {
				if ( $reach['from'] !== $reach['class'] ) {
					$reached[ $reach['class'] . '::' . ( $reach['method'] ? strtolower( $reach['member'] ) . '()' : $reach['member'] ) ] = true;
				}
			}
		}
		$unjudged = array();
		foreach ( $members as $class => $was ) {
			$was = (array) $was;
			foreach ( self::added( (string) $class, (array) $was['constants'], (array) $was['methods'] ) as $member ) {
				if ( ! isset( $reached[ strtolower( (string) $class ) . '::' . $member ] ) ) {
					$unjudged[] = str_replace( 'CreativeBranding\\SkateboardBuilder\\', '', (string) $class ) . '::' . $member;
				}
			}
		}
		sort( $unjudged );
		return $unjudged;
	}

	/**
	 * The public constants and public static methods a class declares itself that the previous release's did not:
	 * `NAME`, or `name()` lower case. A class whose parent is WordPress's or WooCommerce's is read from its file.
	 *
	 * @param string       $class     The class, in full.
	 * @param list<string> $constants The previous release's constants on it.
	 * @param list<string> $methods   The previous release's methods on it, lower case.
	 * @return list<string>
	 */
	private static function added( string $class, array $constants, array $methods ): array {
		$found = array();
		try {
			$reflected = new \ReflectionClass( $class );
			foreach ( $reflected->getReflectionConstants( \ReflectionClassConstant::IS_PUBLIC ) as $constant ) {
				if ( $constant->getDeclaringClass()->getName() === $class ) {
					$found[] = $constant->getName();
				}
			}
			foreach ( $reflected->getMethods( \ReflectionMethod::IS_STATIC ) as $method ) {
				if ( $method->isPublic() && $method->getDeclaringClass()->getName() === $class ) {
					$found[] = strtolower( $method->getName() ) . '()';
				}
			}
		} catch ( \ReflectionException ) {
			return array();
		} catch ( \Error ) {
			$file = dirname( __DIR__, 2 ) . '/src/' . str_replace( array( 'CreativeBranding\\SkateboardBuilder\\', '\\' ), array( '', '/' ), $class ) . '.php';
			preg_match_all( '/^\s*(?:final\s+)?public\s+(?:const\s+(?:\w+\s+)?(\w+)\s*=|static\s+function\s+(\w+))/m', (string) file_get_contents( $file ), $declared, PREG_SET_ORDER );
			foreach ( $declared as $match ) {
				$found[] = '' !== ( $match[2] ?? '' ) ? strtolower( $match[2] ) . '()' : $match[1];
			}
		}
		return array_values( array_filter( $found, static fn( string $member ): bool => str_ends_with( $member, '()' ) ? ! in_array( substr( $member, 0, -2 ), $methods, true ) : ! in_array( $member, $constants, true ) ) );
	}

	/**
	 * The fixture.
	 *
	 * @return array{release: string, members: array<string, list<string>>, templates: list<array{template: string, from: string, variables: list<string>}>, signatures: array<string, string>}
	 */
	private static function fixture(): array {
		$fixture = json_decode( (string) file_get_contents( PreviousReaches::FIXTURE ), true );
		self::assertIsArray( $fixture );
		/** @var array{release: string, members: array<string, list<string>>, templates: list<array{template: string, from: string, variables: list<string>}>, signatures: array<string, string>, types: array<string, array<string, string>>} $fixture */
		return $fixture;
	}
}
