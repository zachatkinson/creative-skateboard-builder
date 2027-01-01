<?php
/**
 * The previous release's calls, kept on the classes their receivers' types say (D-4281).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * `tools/upgrade/calls.php` kept a service's method while the previous release called any method of its name on any
 * object, so a delegate named `sent()` or `key()` stayed for every unrelated `->sent(` and no release could remove it.
 * It now reads, through `tools/upgrade/receivers.php`, the class each call's receiver holds where PHP holds it to a
 * type, keeps the method on that class and on those related to it, and keeps it by name on every class only where the
 * receiver's class is unknown, listing each such call. The release is a small one in a temporary folder.
 */
#[Group( 'tools' )]
final class PreviousReceiversTest extends TestCase {

	private const TARGET = 'Plug\\Target';
	private const OTHER  = 'Plug\\Other';
	private const WIDGET = 'Plug\\Widget';
	private const PORT   = 'Plug\\Port';

	/**
	 * Each call the small release makes, by the method's name: every service lists every one, as reflection would list
	 * a method of the name each class had.
	 */
	private const CALLS = array( 'viaParam', 'viaProperty', 'viaClosure', 'viaNew', 'viaLocal', 'viaInterface', 'viaOwnReturn', 'viaReturn', 'viaList', 'viaVariadic', 'viaArrow', 'viaCallbackTyped', 'viaUnknown', 'viaMixed', 'viaForeach', 'viaTemplate', 'viaClassString', 'viaExternal', 'viaOwnCallback', 'viaArgument', 'viaStaticCallback' );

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
	 * The small release: a caller whose receivers are typed in each way PHP holds, and some it does not.
	 *
	 * @return array<string, string>
	 */
	private static function release(): array {
		return array(
			'creative-skateboard-builder.php' => "<?php\n",
			'src/Port.php'                    => "<?php\nnamespace Plug;\n\ninterface Port {}\n",
			'src/Target.php'                  => "<?php\nnamespace Plug;\n\nfinal class Target implements Port {}\n",
			'src/Other.php'                   => "<?php\nnamespace Plug;\n\nfinal class Other {}\n",
			'src/Widget.php'                  => "<?php\nnamespace Plug;\n\nfinal class Widget extends \\WP_Widget {}\n",
			'src/Maker.php'                   => <<<'PHP'
				<?php
				namespace Plug;

				final class Maker {
					public function make(): Target {
						return new Target();
					}

					/**
					 * @return list<Target>
					 */
					public function all(): array {
						return array();
					}
				}
				PHP,
			'src/Caller.php'                  => <<<'PHP'
				<?php
				namespace Plug;

				use Closure;

				final class Caller {
					private Target $target;

					/**
					 * @param Closure(): Target $later Builds the target.
					 * @param Maker             $maker Makes targets.
					 */
					public function __construct( private Closure $later, private Maker $maker ) {}

					public function run( Target $param, Port $port, object $unknown, \WP_Widget $widget, string $name, array $list, Target ...$many ): void {
						$param->viaParam();
						$this->target->viaProperty();
						( $this->later )()->viaClosure();
						( new Target() )->viaNew();
						$local = new Target();
						$local->viaLocal();
						$port->viaInterface();
						$this->own()->viaOwnReturn();
						$this->maker->make()->viaReturn();
						foreach ( $this->maker->all() as $each ) {
							$each->viaList();
						}
						foreach ( $many as $one ) {
							$one->viaVariadic();
						}
						$arrow = fn() => $param->viaArrow();
						add_action( 'init', array( $this->target, 'viaCallbackTyped' ) );
						$unknown->viaUnknown();
						$mixed = new Target();
						$mixed = $list[0];
						$mixed->viaMixed();
						foreach ( $list as $item ) {
							$item->viaForeach();
						}
						$name::viaClassString();
						$widget->viaExternal();
						add_action( 'init', array( $this, 'viaOwnCallback' ) );
						add_action( 'init', array( self::class, 'viaOwnCallback' ) );
						add_action( 'init', array( Other::class, 'viaStaticCallback' ) );
						cbuild_text( $list, 'viaArgument' );
						$named = array( Widget::class, Other::class );
					}

					private function own(): Target {
						return new Target();
					}
				}
				PHP,
			'templates/view.php'              => "<p><?php echo \$view->viaTemplate(); ?></p>\n",
		);
	}

	/**
	 * Writes the small release and its reflected list, runs the tool alone on them with a fifth argument, and gives back
	 * the list kept and what the fifth file holds.
	 *
	 * @return array{0: array<string, array<string, mixed>>, 1: array{fallbacks: list<string>, relied: array<string, list<string>>}, 2: string}
	 */
	private function narrow(): array {
		$this->release = sys_get_temp_dir() . '/cbuild-receivers-' . bin2hex( random_bytes( 6 ) );
		foreach ( self::release() as $path => $code ) {
			$file = $this->release . '/source/' . $path;
			if ( ! is_dir( dirname( $file ) ) ) {
				mkdir( dirname( $file ), 0777, true );
			}
			file_put_contents( $file, $code );
		}
		$listed = array();
		foreach ( array( self::TARGET, self::OTHER, self::WIDGET, self::PORT ) as $class ) {
			foreach ( self::CALLS as $method ) {
				$listed[ $class ][ $method ] = array(
					'needs' => 0,
					'takes' => array(),
				);
			}
		}
		$list      = $this->release . '/services.json';
		$receivers = $this->release . '/receivers.json';
		file_put_contents( $list, (string) json_encode( $listed, JSON_PRETTY_PRINT ) );
		$command = 'php ' . escapeshellarg( dirname( __DIR__, 3 ) . '/tools/upgrade/calls.php' ) . ' ' . escapeshellarg( $this->release . '/source' ) . ' ' . escapeshellarg( $list ) . " '' '' " . escapeshellarg( $receivers ) . ' 2>&1';
		exec( $command, $lines, $code );
		self::assertSame( 0, $code, implode( "\n", $lines ) );
		$read = json_decode( is_file( $receivers ) ? (string) file_get_contents( $receivers ) : '[]', true );
		return array( (array) json_decode( (string) file_get_contents( $list ), true ), is_array( $read ) ? $read + array( 'fallbacks' => array(), 'relied' => array() ) : array(), implode( "\n", $lines ) );
	}

	/**
	 * A method called on a receiver PHP holds to a type is kept on that type's class and those related to it, and not
	 * on another class that only has a method of the name.
	 */
	public function test_a_call_on_a_typed_receiver_is_kept_on_its_class_and_not_on_another_with_the_name(): void {
		[ $kept ] = $this->narrow();
		$typed    = array( 'viaParam', 'viaProperty', 'viaClosure', 'viaNew', 'viaLocal', 'viaOwnReturn', 'viaReturn', 'viaList', 'viaVariadic', 'viaArrow', 'viaCallbackTyped' );
		foreach ( $typed as $method ) {
			self::assertArrayHasKey( $method, (array) $kept[ self::TARGET ], $method . ' on Target' );
			self::assertArrayNotHasKey( $method, (array) $kept[ self::OTHER ], $method . ' on Other, which only shares the name' );
		}
	}

	/**
	 * The case that must stay kept: a call through an interface reaches each class that implements it, and the
	 * interface itself; a call on a type outside the release reaches each service whose ancestors leave the release.
	 */
	public function test_a_call_through_an_interface_or_a_type_outside_the_release_stays_kept_on_what_may_be_it(): void {
		[ $kept ] = $this->narrow();
		self::assertArrayHasKey( 'viaInterface', (array) $kept[ self::TARGET ], 'Target implements Port' );
		self::assertArrayHasKey( 'viaInterface', (array) $kept[ self::PORT ], 'the interface itself' );
		self::assertArrayNotHasKey( 'viaInterface', (array) $kept[ self::OTHER ] );
		self::assertArrayHasKey( 'viaExternal', (array) $kept[ self::WIDGET ], 'Widget extends WP_Widget' );
		self::assertArrayNotHasKey( 'viaExternal', (array) $kept[ self::TARGET ], 'Target leaves the release nowhere' );
	}

	/**
	 * Where the receiver's class is unknown, the method stays on every class by its name, and the call is listed: an
	 * `object` parameter, a variable one of whose values is unknown, a `foreach` over an untyped list, a template's
	 * variable, and a static call on a string, which may name any class.
	 */
	public function test_a_call_on_a_receiver_of_unknown_class_keeps_the_name_on_every_class_and_is_listed(): void {
		[ $kept, $receivers ] = $this->narrow();
		foreach ( array( 'viaUnknown', 'viaMixed', 'viaForeach', 'viaTemplate', 'viaClassString' ) as $method ) {
			foreach ( array( self::TARGET, self::OTHER, self::WIDGET ) as $class ) {
				self::assertArrayHasKey( $method, (array) $kept[ $class ], $method . ' on ' . $class );
			}
		}
		self::assertSame(
			array( 'src/Caller.php:33 viaUnknown', 'src/Caller.php:36 viaMixed', 'src/Caller.php:38 viaForeach', 'src/Caller.php:40 viaClassString', 'templates/view.php:1 viaTemplate' ),
			$receivers['fallbacks']
		);
	}

	/**
	 * `array( $this, 'm' )` and `array( self::class, 'm' )` call the class's own code, as `$this->m()` does; a name
	 * passed to a function calls nothing; `array( Other::class, 'm' )` calls `Other::m()` alone.
	 */
	public function test_an_own_callback_and_a_name_passed_to_a_function_are_not_kept(): void {
		[ $kept ] = $this->narrow();
		foreach ( array( self::TARGET, self::OTHER, self::WIDGET ) as $class ) {
			self::assertArrayNotHasKey( 'viaOwnCallback', (array) $kept[ $class ], $class );
			self::assertArrayNotHasKey( 'viaArgument', (array) $kept[ $class ], $class );
		}
		self::assertArrayHasKey( 'viaStaticCallback', (array) $kept[ self::OTHER ] );
		self::assertArrayNotHasKey( 'viaStaticCallback', (array) $kept[ self::TARGET ] );
	}

	/**
	 * A receiver read from another class's method relies on what that method returns, which this release's class of
	 * the name may run in the update's request: each is written beside the fallbacks for `PreviousReturnsTest`.
	 */
	public function test_each_return_type_a_receiver_was_read_from_is_written_down(): void {
		[ , $receivers, $said ] = $this->narrow();
		self::assertSame(
			array(
				'plug\\maker::all[]' => array( 'plug\\target' ),
				'plug\\maker::make'  => array( 'plug\\target' ),
			),
			$receivers['relied']
		);
		self::assertStringContainsString( "5 calls' receivers are of a class the release's types do not say", $said );
	}

	/**
	 * This release holds what was relied on while its method returns the same class or one below it; one that returns
	 * another class, or no longer declares what it returns, is named.
	 */
	public function test_a_relied_return_type_holds_while_this_release_returns_the_same_or_narrower(): void {
		require_once dirname( __DIR__, 3 ) . '/tools/upgrade/calls.php';
		$relied = array(
			'plug\\maker::make'  => array( 'plug\\port' ),
			'plug\\maker::all[]' => array( 'plug\\port' ),
		);
		$same   = self::index( "<?php\nnamespace Plug;\ninterface Port {}\nfinal class Target implements Port {}\nfinal class Maker {\n\tpublic function make(): Target { return new Target(); }\n\t/**\n\t * @return list<Port>\n\t */\n\tpublic function all(): array { return array(); }\n}\n" );
		self::assertSame( array(), cbuild_receivers_unheld( $relied, $same ), 'the same class, or one below it' );
		$other = self::index( "<?php\nnamespace Plug;\ninterface Port {}\nfinal class Other {}\nfinal class Maker {\n\tpublic function make(): Other { return new Other(); }\n\tpublic function all(): array { return array(); }\n}\n" );
		self::assertSame(
			array(
				'plug\\maker::make returns plug\\other, which is not plug\\port nor below it.',
				'plug\\maker::all[]: this release declares no class it returns, as the previous release declared plug\\port.',
			),
			cbuild_receivers_unheld( $relied, $other )
		);
	}

	/**
	 * The classes of one file, as `cbuild_receivers_index()` reads a release.
	 *
	 * @param string $code The file's code.
	 * @return array<string, array<string, mixed>>
	 */
	private static function index( string $code ): array {
		$file = tempnam( sys_get_temp_dir(), 'cbuild-index-' );
		file_put_contents( $file, $code );
		$index = cbuild_receivers_index( array( $file ) );
		unlink( $file );
		return $index;
	}
}
