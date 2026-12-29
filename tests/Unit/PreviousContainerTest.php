<?php
/**
 * The previous release's container, asked for its services from this release's classes, with no site.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * D-208, D-880: in the request that replaces the plugin's files, the previous release's container builds its services
 * from this release's classes. `npm run upgrade` checks it on a site (`tools/upgrade/graph.php`); this asks the same of
 * that container's own code here, so a constructor that needs what it does not bind fails /verify, not the release's
 * CI run (D-710 and D-880 were both found there).
 *
 * The fixtures are the previous release's: `Container.php.txt` is its `src/Container.php` and `services.json` is what
 * graph.php's `services` pass wrote of it (`tmp/upgrade/services.json`): each service with the public methods that
 * release's own code reaches from outside the class (`tools/upgrade/calls.php`, D-1271), which `php
 * tools/upgrade/calls.php <its git archive> <the list>` also makes with no site. `npm run upgrade` fails while they are
 * not the release it updates from, and says how to refresh them. `constructions.json` is each class of that release's
 * own its code builds with `new` from outside the class, with the numbers of arguments it passes: the same command
 * writes it when given that file as a third argument (D-1450).
 */
final class PreviousContainerTest extends TestCase {

	private const FIXTURES = __DIR__ . '/../Fixtures/previous-release/';

	/**
	 * The classes that extend WooCommerce's and so cannot load without it. Their constructors are WooCommerce's or have
	 * not changed since 1.4.0, and `npm run upgrade` builds them on a site. From 1.10.0's list, the refusal's email,
	 * which extends `WC_Email` through `GraphicEmail` (D-3180). From 1.14.0's, WooCommerce Home's setup task, which
	 * extends WooCommerce's `Task` (D-4066).
	 */
	private const WOOCOMMERCE_BOUND = array(
		'CreativeBranding\\SkateboardBuilder\\Adapter\\KitProduct',
		'CreativeBranding\\SkateboardBuilder\\Admin\\Overview\\SetupTask',
		'CreativeBranding\\SkateboardBuilder\\Admin\\SettingsPage',
		'CreativeBranding\\SkateboardBuilder\\Cart\\LinesIntegration',
		'CreativeBranding\\SkateboardBuilder\\Order\\Email\\GraphicApprovedEmail',
		'CreativeBranding\\SkateboardBuilder\\Order\\Email\\GraphicRefusedEmail',
	);

	/**
	 * The previous release's container class, loaded once under another name in the plugin's namespace, so that its
	 * bindings, factories and additions resolve to this release's classes as they do in the update's request.
	 *
	 * @return class-string
	 */
	private static function previous(): string {
		$class = 'CreativeBranding\\SkateboardBuilder\\PreviousContainer';
		if ( ! class_exists( $class, false ) ) {
			foreach ( self::wiring() as $file ) {
				self::load( self::previousWiring( (string) file_get_contents( $file ) ) );
			}
			$code = (string) preg_replace( '/(?<![\\\\\w])Container(?![\w\\\\])/', 'PreviousContainer', (string) file_get_contents( self::FIXTURES . 'Container.php.txt' ) );
			self::load( (string) preg_replace( '/(?<![\\\\\w])Wiring\\\\/', 'PreviousWiring\\\\', $code ) );
		}
		/** @var class-string $class */
		return $class;
	}

	/**
	 * The previous release's `src/Wiring/` files, kept beside its container (D-1113, D-1950). From 1.7.0 its container
	 * reads its lists there, all at its first build, which a request that began on it made before any file was
	 * replaced: the update's request builds from that release's lists, not this one's.
	 *
	 * @return list<string>
	 */
	private static function wiring(): array {
		$files = glob( self::FIXTURES . 'Wiring/*.php.txt' );
		return false === $files ? array() : $files;
	}

	/**
	 * A previous `src/Wiring/` file in a namespace of its own, `PreviousWiring`, given the previous container where it
	 * names `Container`.
	 *
	 * @param string $code The file's code.
	 */
	private static function previousWiring( string $code ): string {
		$code = str_replace( 'namespace CreativeBranding\\SkateboardBuilder\\Wiring;', 'namespace CreativeBranding\\SkateboardBuilder\\PreviousWiring;', $code );
		$code = str_replace( 'CreativeBranding\\SkateboardBuilder\\Wiring\\', 'CreativeBranding\\SkateboardBuilder\\PreviousWiring\\', $code );
		return str_replace( 'use CreativeBranding\\SkateboardBuilder\\Container;', 'use CreativeBranding\\SkateboardBuilder\\PreviousContainer as Container;', $code );
	}

	/**
	 * Loads PHP code through a file of its own.
	 *
	 * @param string $code The code.
	 */
	private static function load( string $code ): void {
		$file = (string) tempnam( sys_get_temp_dir(), 'cbuild-previous-' );
		file_put_contents( $file, $code );
		require $file;
		unlink( $file );
	}

	/**
	 * A class's public methods as graph.php compares them: how many arguments each needs and the type of each.
	 *
	 * @param object $service The service.
	 * @return array<string, array{needs: int, takes: list<string>}>
	 */
	private static function methods( object $service ): array {
		$methods = array();
		foreach ( ( new \ReflectionObject( $service ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) as $method ) {
			if ( ! $method->isConstructor() ) {
				$methods[ $method->getName() ] = array(
					'needs' => $method->getNumberOfRequiredParameters(),
					'takes' => array_map( static fn( \ReflectionParameter $p ): string => (string) $p->getType(), $method->getParameters() ),
				);
			}
		}
		return $methods;
	}

	/**
	 * Whether each parameter both lists have takes what it took (D-1569).
	 *
	 * @param list<string> $is  The parameters' types now.
	 * @param list<string> $was Their types in the previous release.
	 */
	private static function takesAll( array $is, array $was ): bool {
		foreach ( array_slice( $was, 0, count( $is ) ) as $at => $type ) {
			if ( ! self::accepts( $is[ $at ], $type ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a parameter typed `$is` takes every value one typed `$was` took: no type takes all, `mixed` takes all,
	 * and a union takes what each of its members takes, so a widened type, or `?Foo` written `Foo|null`, still
	 * takes what the previous release's callers pass (D-1569).
	 *
	 * @param string $is  The parameter's type now, as reflection writes it.
	 * @param string $was Its type in the previous release.
	 */
	private static function accepts( string $is, string $was ): bool {
		$now = self::members( $is );
		if ( array() === $now || in_array( 'mixed', $now, true ) ) {
			return true;
		}
		$then = self::members( $was );
		return array() !== $then && array() === array_diff( $then, $now );
	}

	/**
	 * A type's members, lower case, without a leading backslash: `?Foo` is `foo` and `null`; none for no type.
	 *
	 * @param string $type The type, as reflection writes it.
	 * @return list<string>
	 */
	private static function members( string $type ): array {
		if ( '' === $type ) {
			return array();
		}
		$nullable = str_starts_with( $type, '?' );
		$members  = array_map( static fn( string $one ): string => strtolower( ltrim( trim( $one, '() ' ), '\\' ) ), explode( '|', ltrim( $type, '?' ) ) );
		if ( $nullable ) {
			$members[] = 'null';
		}
		return array_values( array_unique( $members ) );
	}

	// As graph.php's check: every service the previous release can be asked for (its list, and its bindings',
	// factories' and hookables' keys) is built by its container from these classes, and each public method its
	// callers use takes what they pass.
	public function test_the_previous_releases_container_builds_each_of_its_services_from_these_classes(): void {
		$previous = self::previous();
		$known    = (array) json_decode( (string) file_get_contents( self::FIXTURES . 'services.json' ), true );
		$ids      = array_keys( $known );
		foreach ( array( 'bindings', 'factories', 'hookableClasses' ) as $list ) {
			$ids = array_merge( $ids, array_keys( (array) ( new \ReflectionMethod( $previous, $list ) )->invoke( null ) ) );
		}
		$ids       = array_values( array_unique( $ids ) );
		$container = new $previous();
		$failed    = array();
		$unloaded  = array();
		foreach ( $ids as $id ) {
			try {
				$service = $container->get( $id );
			} catch ( \Error $e ) {
				if ( 1 === preg_match( '/^(Class|Interface) "(WC_|Automattic\\\\WooCommerce\\\\)/', $e->getMessage() ) ) {
					$unloaded[] = $id;
					continue;
				}
				$failed[] = sprintf( '%s is not built: %s', $id, $e->getMessage() );
				continue;
			} catch ( \Throwable $e ) {
				$failed[] = sprintf( '%s is not built: %s', $id, $e->getMessage() );
				continue;
			}
			$now = self::methods( $service );
			foreach ( (array) ( $known[ $id ] ?? array() ) as $name => $was ) {
				$is = $now[ $name ] ?? null;
				if ( null === $is ) {
					$failed[] = sprintf( '%s::%s() is gone', $id, $name );
				} elseif ( $is['needs'] > $was['needs'] || ! self::takesAll( $is['takes'], $was['takes'] ) ) {
					$failed[] = sprintf( '%s::%s() took (%s) and takes (%s), needing %d', $id, $name, implode( ', ', $was['takes'] ), implode( ', ', $is['takes'] ), $is['needs'] );
				}
			}
		}
		self::assertSame( array(), $failed, 'a class the previous release built keeps the constructor it can build; what this release adds comes through a with…() that Container::additions() calls (D-208)' );
		self::assertSame( self::WOOCOMMERCE_BOUND, $unloaded, 'the classes left to npm run upgrade, which need WooCommerce to load' );
		self::assertGreaterThan( 200, count( $ids ), 'the whole list asked' );
	}

	// D-1113's note, D-1950: each `Wiring\` class the previous container names is the previous release's own, from the
	// fixture, so its lists are the ones the update's request reads, not this release's.
	public function test_the_previous_container_reads_the_previous_releases_wiring(): void {
		self::previous();
		preg_match_all( '/(?<![\\\\\w])Wiring\\\\(\w+)/', (string) file_get_contents( self::FIXTURES . 'Container.php.txt' ), $named );
		$named = array_values( array_unique( $named[1] ) );
		self::assertNotSame( array(), $named, 'the previous container names its lists in src/Wiring/' );
		foreach ( $named as $class ) {
			self::assertFileExists( self::FIXTURES . 'Wiring/' . $class . '.php.txt', 'the fixture keeps the previous release\'s ' . $class );
			self::assertTrue( class_exists( 'CreativeBranding\\SkateboardBuilder\\PreviousWiring\\' . $class, false ), $class . ' is loaded as the previous release\'s' );
		}
	}

	public function test_a_widened_or_rewritten_type_still_takes_what_the_previous_releases_callers_pass(): void {
		$accepts = static fn( string $is, string $was ): bool => self::accepts( $is, $was );
		self::assertTrue( $accepts( 'int|string', 'int' ), 'a widened type takes what the narrower took (D-1569)' );
		self::assertTrue( $accepts( 'Foo|null', '?Foo' ), 'and `Foo|null` is `?Foo`' );
		self::assertTrue( $accepts( '?\\A\\Foo', 'A\\Foo' ), 'a nullable type takes its type' );
		self::assertTrue( $accepts( '', 'int' ), 'no type takes all' );
		self::assertTrue( $accepts( 'mixed', 'array' ), 'and so does mixed' );
		self::assertFalse( $accepts( 'int', 'int|string' ), 'a narrowed type does not' );
		self::assertFalse( $accepts( 'int', '' ), 'nor does a type where there was none' );
		self::assertFalse( $accepts( 'string', 'int' ), 'nor another type' );
	}

	// D-1450: the previous release's code also builds its own value classes with `new`, from this release's classes,
	// and no services' list holds them. `constructions.json` is each such class with every number of arguments that
	// code passes (`tools/upgrade/calls.php`); each must still load and take that many: no more required, and no fewer
	// declared, or an argument lands on the parameter after it.
	public function test_each_class_the_previous_release_builds_with_new_takes_the_arguments_it_passes(): void {
		$built  = (array) json_decode( (string) file_get_contents( self::FIXTURES . 'constructions.json' ), true );
		$failed = array();
		foreach ( $built as $class => $counts ) {
			$class = (string) $class;
			try {
				$exists = class_exists( $class ) || interface_exists( $class ) || enum_exists( $class );
			} catch ( \Error $e ) {
				if ( 1 === preg_match( '/^(Class|Interface) "(WC_|Automattic\\\\WooCommerce\\\\)/', $e->getMessage() ) ) {
					continue;
				}
				$failed[] = sprintf( '%s does not load: %s', $class, $e->getMessage() );
				continue;
			}
			if ( ! $exists ) {
				$failed[] = sprintf( '%s is gone', $class );
				continue;
			}
			$constructor = ( new \ReflectionClass( $class ) )->getConstructor();
			$needs       = null === $constructor ? 0 : $constructor->getNumberOfRequiredParameters();
			$takes       = null === $constructor ? 0 : ( $constructor->isVariadic() ? PHP_INT_MAX : $constructor->getNumberOfParameters() );
			foreach ( (array) $counts as $passed ) {
				if ( $passed < $needs || $passed > $takes ) {
					$failed[] = sprintf( '%s was built with %d arguments and its constructor takes %d to %d', $class, $passed, $needs, $takes );
				}
			}
		}
		self::assertSame( array(), $failed, 'a class the previous release builds keeps a constructor that takes what it passes (D-208, D-1450)' );
		self::assertGreaterThan( 100, count( $built ), 'the whole list read' );
	}
}
