<?php
/**
 * The previous release's services, narrowed to the methods its own code reaches across classes (C-57).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * `tools/upgrade/calls.php` keeps a service's public method in `services.json` only when the previous release's own
 * code can reach it from outside the class, so PreviousContainerTest and `npm run upgrade` pin what that release calls,
 * not every public method it had (D-1271). The release is a small one in a temporary folder.
 */
#[Group( 'tools' )]
final class PreviousCallsTest extends TestCase {

	private const TARGET = 'Plug\\Sub\\Target';
	private const OTHER  = 'Plug\\Other';
	private const LONELY = 'Plug\\Lonely';

	/**
	 * The release's methods on each service before the narrowing: every one listed as graph.php's reflection lists it.
	 */
	private const LISTED = array(
		self::TARGET => array( 'viaObject', 'viaNullsafe', 'viaAlias', 'viaCallback', 'viaArray', 'viaString', 'viaTemplate', 'viaVariableStatic', 'onThis', 'onThisNullsafe', 'onSelf', 'onStatic', 'onParent', 'selfNamed', 'viaVendor', 'neverCalled', '__invoke' ),
		self::OTHER  => array( 'viaAlias', 'nothing' ),
		self::LONELY => array( 'run', '__invoke' ),
	);

	/**
	 * The folder that holds the small release, removed after each test.
	 *
	 * @var string
	 */
	private string $release = '';

	protected function tearDown(): void {
		if ( '' !== $this->release ) {
			exec( 'rm -rf ' . escapeshellarg( $this->release ) );
		}
	}

	/**
	 * Writes the small release and its reflected list, runs the tool alone on them, and gives back what it wrote.
	 *
	 * @param array<string, string> $files Each file's path in the release and its code.
	 * @param string                $news  Where to write the constructions, under the release's folder; '' for none.
	 * @return array{0: int, 1: string, 2: string}
	 */
	private function narrow( array $files, string $news = '' ): array {
		if ( '' === $this->release ) {
			$this->release = sys_get_temp_dir() . '/cbuild-calls-' . bin2hex( random_bytes( 6 ) );
		}
		foreach ( $files as $path => $code ) {
			$file = $this->release . '/source/' . $path;
			if ( ! is_dir( dirname( $file ) ) ) {
				mkdir( dirname( $file ), 0777, true );
			}
			file_put_contents( $file, $code );
		}
		$listed = array();
		foreach ( self::LISTED as $class => $methods ) {
			foreach ( $methods as $method ) {
				$listed[ $class ][ $method ] = array(
					'needs' => 0,
					'takes' => array(),
				);
			}
		}
		$list = $this->release . '/services.json';
		file_put_contents( $list, (string) json_encode( $listed, JSON_PRETTY_PRINT ) );
		$command = 'php ' . escapeshellarg( dirname( __DIR__, 3 ) . '/tools/upgrade/calls.php' ) . ' ' . escapeshellarg( $this->release . '/source' ) . ' ' . escapeshellarg( $list ) . ( '' === $news ? '' : ' ' . escapeshellarg( $news ) ) . ' 2>&1';
		exec( $command, $lines, $code );
		return array( $code, implode( "\n", $lines ), (string) file_get_contents( $list ) );
	}

	/**
	 * The small release: a caller in src/, a template, a library in vendor/, and the service itself.
	 *
	 * @return array<string, string>
	 */
	private static function release(): array {
		return array(
			'creative-skateboard-builder.php' => "<?php\n",
			'src/Caller.php'                  => <<<'PHP'
				<?php
				namespace Plug;

				use Plug\Sub\Target as T;
				use function strlen;

				final class Caller {
					public function run( object $x, ?object $y, string $class ): void {
						$x->viaObject();
						$y?->viaNullsafe();
						T::viaAlias();
						$class::viaVariableStatic();
						$this->onThis();
						$this?->onThisNullsafe();
						self::onSelf();
						static::onStatic();
						parent::onParent();
						add_action( 'init', array( $x, 'viaCallback' ) );
						$hooks = array( 'first' => [ Other::class, 'viaArray' ] );
						$named = 'Plug\Sub\Target::viaString';
						$fn    = function () use ( $x ) {
							return strlen( 'never' );
						};
						$said  = $x->lonely ?? $x?->lonely ?? lonely( 1 );
					}

					public function lonely(): void {}
				}
				PHP,
			'src/Sub/Target.php'              => <<<'PHP'
				<?php
				namespace Plug\Sub;

				final class Target {
					public static function selfNamed(): void {
						Target::selfNamed();
					}
				}
				PHP,
			'src/Lonely.php'                  => "<?php\nnamespace Plug;\n\n// Named here, in Plug\\Lonely's own file, and in no other.\nfinal class Lonely {\n\tpublic function run(): void {\n\t\tLonely::class;\n\t}\n}\n",
			'templates/view.php'              => "<p><?php echo \$view->viaTemplate(); ?></p>\n",
			'vendor/lib/Library.php'          => "<?php\n\$x->viaVendor();\n\\Plug\\Sub\\Target::viaVendor();\n",
		);
	}

	public function test_what_the_release_reaches_from_outside_the_class_is_kept_and_nothing_else(): void {
		[ $code, $said, $written ] = $this->narrow( self::release() );
		self::assertSame( 0, $code, $said );
		$kept = json_decode( $written, true );
		self::assertIsArray( $kept );
		self::assertSame(
			array( 'viaObject', 'viaNullsafe', 'viaAlias', 'viaCallback', 'viaString', 'viaTemplate', 'viaVariableStatic', '__invoke' ),
			array_keys( (array) $kept[ self::TARGET ] ),
			'a call on another object, a nullsafe call, a template\'s call, a static call through use ... as, a static call on a variable class, callback names and magic methods; `[ Other::class, \'viaArray\' ]` calls Other::viaArray() alone (D-4281)'
		);
		self::assertSame( array(), $kept[ self::OTHER ], 'a static call through an alias keeps the method on that class alone' );
	}

	/**
	 * A class the release names in no file but its own is no service its callbacks can ask for, so the list leaves it
	 * off, and a later release may remove it: 1.13.0's list kept `GraphicRoom`, empty since D-3743, which its container
	 * builds and nothing names, so every release's list would have kept it (the 1.14.0 audit's DOM-8, D-4119). It covers
	 * names in code and in a string; a name only in a comment is no name, nor is a property's, a method's or a
	 * function's of the same words (`->lonely`, `function lonely()`, `lonely(`), which kept 1.15.0's `Front\Words` and
	 * `Support\NotOffered` (D-4281).
	 */
	public function test_a_class_named_in_no_file_but_its_own_is_left_off_the_list(): void {
		[ $code, $said, $written ] = $this->narrow( self::release() );
		self::assertSame( 0, $code, $said );
		$kept = (array) json_decode( $written, true );
		self::assertArrayNotHasKey( self::LONELY, $kept );
		self::assertArrayHasKey( self::TARGET, $kept, 'named through an alias' );
		self::assertArrayHasKey( self::OTHER, $kept, 'named as Other::class' );
	}

	public function test_a_call_on_this_through_self_static_or_parent_by_the_class_itself_or_in_vendor_is_not_kept(): void {
		[ , , $written ] = $this->narrow( self::release() );
		$kept            = (array) json_decode( $written, true );
		foreach ( array( 'onThis', 'onThisNullsafe', 'onSelf', 'onStatic', 'onParent', 'selfNamed', 'viaVendor', 'neverCalled' ) as $method ) {
			self::assertArrayNotHasKey( $method, (array) $kept[ self::TARGET ], $method );
		}
	}

	public function test_it_writes_the_list_as_graph_php_does_so_upgrade_sh_compares_it_byte_for_byte(): void {
		[ , , $written ] = $this->narrow( self::release() );
		self::assertSame( (string) json_encode( json_decode( $written, true ), JSON_PRETTY_PRINT ), $written );
		self::assertStringEndsNotWith( "\n", $written );
	}

	/**
	 * `npm run upgrade` holds the committed fixture to the list graph.php makes from the previous release's zip. The
	 * fixture is kept as that release's publication made it, so it may still hold a class the narrowing now leaves off
	 * (D-4119): the comparison narrows the fixture the same way first, and a fixture missing a service or a method, or
	 * with a method's arguments changed, still fails it (D-4166). It does not cover upgrade.sh's call of the script.
	 */
	public function test_the_fixture_is_held_to_the_list_made_once_narrowed_the_same_way(): void {
		[ $code, $said, $made ] = $this->narrow( self::release() );
		self::assertSame( 0, $code, $said );
		$full = array();
		foreach ( self::LISTED as $class => $methods ) {
			foreach ( $methods as $method ) {
				$full[ $class ][ $method ] = array(
					'needs' => 0,
					'takes' => array(),
				);
			}
		}
		self::assertSame( array( 0, '' ), $this->same( $full, $made ), 'the release\'s own list, Plug\\Lonely still in it' );
		self::assertSame( array( 0, '' ), $this->same( (array) json_decode( $made, true ), $made ), 'the narrowed list itself' );

		$missing = $full;
		unset( $missing[ self::OTHER ] );
		self::assertSame( array( 1, self::OTHER . ' is in the list made and not in the fixture.' ), $this->same( $missing, $made ) );
		$fewer = $full;
		unset( $fewer[ self::TARGET ]['viaObject'] );
		self::assertSame( array( 1, self::TARGET . '\'s methods differ.' ), $this->same( $fewer, $made ) );
		$changed                                     = $full;
		$changed[ self::TARGET ]['viaString']['needs'] = 1;
		self::assertSame( array( 1, self::TARGET . '\'s methods differ.' ), $this->same( $changed, $made ) );
	}

	/**
	 * Runs `tools/upgrade/same-services.php` on the small release with this fixture and the list made.
	 *
	 * @param array<mixed> $fixture The fixture's services.
	 * @param string       $made    The list made, as the tool wrote it.
	 * @return array{0: int, 1: string} The exit code, and the first line it said when it failed.
	 */
	private function same( array $fixture, string $made ): array {
		file_put_contents( $this->release . '/fixture.json', (string) json_encode( $fixture, JSON_PRETTY_PRINT ) );
		file_put_contents( $this->release . '/made.json', $made );
		$command = 'php ' . escapeshellarg( dirname( __DIR__, 3 ) . '/tools/upgrade/same-services.php' ) . ' ' . escapeshellarg( $this->release . '/source' ) . ' ' . escapeshellarg( $this->release . '/fixture.json' ) . ' ' . escapeshellarg( $this->release . '/made.json' ) . ' 2>&1';
		exec( $command, $lines, $code );
		return array( $code, 0 === $code ? '' : (string) ( $lines[0] ?? '' ) );
	}

	// D-1450: with a third argument it also writes each class of the release's own that its code builds with `new`
	// from outside the class, with every number of arguments passed. A class building itself, a call that unpacks its
	// arguments, and a class the release does not declare are left out.
	public function test_it_writes_the_classes_the_release_builds_with_new_and_how_many_arguments_each_is_given(): void {
		$this->release               = sys_get_temp_dir() . '/cbuild-calls-' . bin2hex( random_bytes( 6 ) );
		$files                       = self::release();
		$files['src/Sub/Target.php'] = <<<'PHP'
			<?php
			namespace Plug\Sub;

			final class Target {
				public static function selfNamed(): void {
					Target::selfNamed();
				}
				public static function make(): self {
					new self( 1 );
					new static( 1, 2 );
					return new Target( 1, 2, 3, 4, 5 );
				}
			}
			PHP;
		$files['src/Builder.php']    = <<<'PHP'
			<?php
			namespace Plug;

			use Plug\Sub\Target as T;

			final class Builder {
				public function build( array $list ): void {
					new T( 'a', array( 1, 2 ), f( 3, 4 ), );
					new \Plug\Sub\Target( $list[0], [ 5, 6 ] );
					new Sub\Target();
					new Other( ...$list );
					new Other( 1 );
					new \Vendor\Thing( 1, 2 );
					$x = new class( 1 ) {
						public function __construct( int $a ) {}
					};
				}
			}
			PHP;
		$files['src/Other.php']      = "<?php\nnamespace Plug;\n\nfinal class Other {}\n";
		$news                        = $this->release . '/constructions.json';
		[ $code, $said ]             = $this->narrow( $files, $news );
		self::assertSame( 0, $code, $said );
		self::assertSame(
			array(
				self::OTHER  => array( 1 ),
				self::TARGET => array( 0, 2, 3 ),
			),
			json_decode( (string) file_get_contents( $news ), true ),
			'a trailing comma and nested brackets count as written; new self, new static, the class naming itself, an unpacked call and a class the release does not declare are left out'
		);
		self::assertStringContainsString( "2 of the release's own classes are built with new from outside themselves", $said );
	}

	// A name that only aliases a class (D-2581) is that class: graph.php's services pass would build it and list it under
	// its own name, so the list kept the alias, and with it the alias's file, alive into the next release (D-2608).
	public function test_a_file_that_only_aliases_a_class_is_told_from_one_that_declares_one(): void {
		require_once dirname( __DIR__, 3 ) . '/tools/upgrade/calls.php';
		self::assertTrue( function_exists( 'cbuild_calls_alias_only' ), 'calls.php tells an alias\'s file' );
		$alias = "<?php\nnamespace Plug\\Old;\n\nuse Plug\\New\\Words as Moved;\n\n// A class, once.\nclass_alias( Moved::class, __NAMESPACE__ . '\\\\Words' );\n";
		self::assertTrue( cbuild_calls_alias_only( $alias ) );
		self::assertTrue( cbuild_calls_alias_only( str_replace( 'class_alias(', '\\class_alias (', $alias ) ), 'written with its namespace and a space' );
		self::assertFalse( cbuild_calls_alias_only( "<?php\nnamespace Plug;\nfinal class Words {}\n" ), 'a class' );
		foreach ( array( 'interface', 'trait', 'enum' ) as $kind ) {
			self::assertFalse( cbuild_calls_alias_only( "<?php\nnamespace Plug;\n{$kind} Words {}\n" ), "an {$kind}" );
		}
		self::assertFalse( cbuild_calls_alias_only( "<?php\nnamespace Plug;\nfinal class Words {}\nclass_alias( Words::class, 'Plug\\\\Old' );\n" ), 'a class that also aliases itself is listed as itself' );
		self::assertFalse( cbuild_calls_alias_only( "<?php\nnamespace Plug;\n\$x = Words::class;\n" ), 'no alias, no class: nothing to skip on that count' );
	}

	public function test_graph_php_leaves_an_alias_off_the_services_list(): void {
		$graph = (string) file_get_contents( dirname( __DIR__, 3 ) . '/tools/upgrade/graph.php' );
		$loop  = (string) strstr( (string) strstr( $graph, "if ( 'services' === \$cbuild_mode )" ), 'cbuild_calls_narrow', true );
		self::assertStringContainsString( 'cbuild_calls_alias_only(', $loop, 'the services pass skips a file that only aliases a class' );
	}

	public function test_a_missing_source_or_list_is_refused(): void {
		$command = 'php ' . escapeshellarg( dirname( __DIR__, 3 ) . '/tools/upgrade/calls.php' ) . ' ' . escapeshellarg( sys_get_temp_dir() . '/cbuild-no-such-release' ) . ' 2>&1';
		exec( $command, $lines, $code );
		self::assertSame( 1, $code );
		self::assertStringContainsString( 'Usage:', implode( "\n", $lines ) );
	}

	// The committed fixture is the previous release's list as calls.php narrows it (`php tools/upgrade/calls.php <the
	// release's folder> tests/Fixtures/previous-release/services.json`, D-1950), 1.15.0's since 1.15.0 was published. Its BuildTab\Save
	// calls KitEditor::draft, its StateAnswer calls reopened() on the writer it holds, a StateAnswer, and its cart hooks
	// call BuildCart::consider; KitEditor::fieldOf, the delegate 1.7.0's split left for 1.6.0, is reached by none of its
	// code, which calls KitEditor\Codes::fieldOf. BuilderView has a reopened() too, which none of its code calls on a
	// BuilderView: by its name alone it was kept until 1.16.0 (D-4281).
	public function test_the_committed_fixture_keeps_what_1_15_0_calls_and_drops_what_it_never_reaches(): void {
		$known  = (array) json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/Fixtures/previous-release/services.json' ), true );
		$editor = (array) $known['CreativeBranding\\SkateboardBuilder\\Service\\KitEditor'];
		self::assertArrayHasKey( 'draft', $editor );
		self::assertArrayHasKey( 'reopened', (array) $known['CreativeBranding\\SkateboardBuilder\\Front\\StateAnswer'] );
		self::assertArrayNotHasKey( 'reopened', (array) $known['CreativeBranding\\SkateboardBuilder\\Front\\BuilderView'] );
		self::assertArrayHasKey( 'consider', (array) $known['CreativeBranding\\SkateboardBuilder\\Service\\BuildCart'] );
		self::assertArrayNotHasKey( 'fieldOf', $editor );
	}
}
