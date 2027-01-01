<?php
/**
 * The members the dead-code detector cannot see used, each named where a person can check it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

/**
 * D-3743. ShipMonk's detector counts a member used where PHPStan sees a call, and the plugin has callers it cannot
 * read: a template, which the server includes from a method; WP-CLI, which reads a command's methods by name; the API
 * snapshot's tool; the docs' public API; the previous release's code, which a request that began on it runs
 * against this release's classes (D-208, D-1610); and the tests' seams, each with its decision (D-4282). Each is read
 * here, from the file that holds it, so a member stays because something names it, never because its docblock says
 * `@api` (that tag counts for nothing: `KeptApiRule` fails a tag no list below backs).
 *
 * The members are held by lower case class name, as the lists give them. A call in a template on a variable, where
 * the class is not known, is held by its method's name alone.
 */
final class KeptNames {

	public const string ROOT = 'CreativeBranding\\SkateboardBuilder\\';

	/**
	 * Methods by lower case class name, then lower case method name.
	 *
	 * @var array<string, array<string, string>>|null
	 */
	private ?array $methods = null;

	/**
	 * Constants by lower case class name, then name.
	 *
	 * @var array<string, array<string, string>>|null
	 */
	private ?array $constants = null;

	/**
	 * Lower case method names a template calls on a variable, each with the template.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $anywhere = null;

	/**
	 * The most arguments the previous release builds each class with, by lower case class name.
	 *
	 * @var array<string, int>|null
	 */
	private ?array $built = null;

	/**
	 * The class names by short name, from the files under `src/`.
	 *
	 * @var array<string, list<string>>|null
	 */
	private ?array $shorts = null;

	/**
	 * Constructor.
	 *
	 * @param string $root The plugin's folder.
	 */
	public function __construct( private readonly string $root ) {}

	/**
	 * The methods kept on a class, each with what names it.
	 *
	 * @param string $type The class.
	 * @return array<string, string> Lower case method name to the source.
	 */
	public function methodsOf( string $type ): array {
		$this->load();
		return $this->methods[ strtolower( $type ) ] ?? array();
	}

	/**
	 * The constants kept on a class, each with what names it.
	 *
	 * @param string $type The class.
	 * @return array<string, string> Constant name to the source.
	 */
	public function constantsOf( string $type ): array {
		$this->load();
		return $this->constants[ strtolower( $type ) ] ?? array();
	}

	/**
	 * The methods a template calls on a variable.
	 *
	 * @return array<string, string> Lower case method name to the template.
	 */
	public function anywhere(): array {
		$this->load();
		return $this->anywhere ?? array();
	}

	/**
	 * The most arguments the previous release builds a class with, 0 where it builds none.
	 *
	 * @param string $type The class.
	 */
	public function builtWith( string $type ): int {
		$this->load();
		return $this->built[ strtolower( $type ) ] ?? 0;
	}

	/**
	 * Whether any list names the class or one of its members.
	 *
	 * @param string $type The class.
	 */
	public function names( string $type ): bool {
		$this->load();
		$key = strtolower( $type );
		return isset( $this->methods[ $key ] ) || isset( $this->constants[ $key ] ) || isset( $this->built[ $key ] );
	}

	/**
	 * Reads every list, once.
	 */
	private function load(): void {
		if ( null !== $this->built ) {
			return;
		}
		$this->methods   = array();
		$this->constants = array();
		$this->anywhere  = array();
		$this->templates();
		$this->reaches();
		$this->services();
		$this->docs();
		$this->cli();
		$this->snapshot();
		$this->constructions();
		$this->seams();
	}

	/**
	 * Holds a method.
	 *
	 * @param string $type   The class.
	 * @param string $method The method.
	 * @param string $source What names it.
	 */
	private function addMethod( string $type, string $method, string $source ): void {
		$this->methods[ strtolower( $type ) ][ strtolower( $method ) ] ??= $source;
	}

	/**
	 * Holds a constant.
	 *
	 * @param string $type     The class.
	 * @param string $constant The constant.
	 * @param string $source   What names it.
	 */
	private function addConstant( string $type, string $constant, string $source ): void {
		$this->constants[ strtolower( $type ) ][ $constant ] ??= $source;
	}

	/**
	 * A file under the root, or ''.
	 *
	 * @param string $path The path from the root.
	 */
	private function read( string $path ): string {
		$text = is_file( $this->root . '/' . $path ) ? file_get_contents( $this->root . '/' . $path ) : false; // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- A local file the analysis reads once.
		return false === $text ? '' : $text;
	}

	/**
	 * Decoded JSON, or an empty array.
	 *
	 * @param string $path The path from the root.
	 * @return array<mixed>
	 */
	private function json( string $path ): array {
		$data = json_decode( $this->read( $path ), true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * What a template calls: `Name::method(`, `Name::CONST` and `$var->method(`.
	 */
	private function templates(): void {
		$parser    = ( new ParserFactory() )->createForNewestSupportedVersion();
		$directory = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $this->root . '/templates', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $directory as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			$tree = $parser->parse( (string) file_get_contents( $file->getPathname() ) ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- A local file the analysis reads once.
			if ( null === $tree ) {
				continue;
			}
			$source    = 'templates/' . ltrim( substr( $file->getPathname(), strlen( $this->root . '/templates' ) ), '/' );
			$found     = new class() extends NodeVisitorAbstract {

				/**
				 * Each call or fetch: the kind, the class or '', the member.
				 *
				 * @var list<array{string, string, string}>
				 */
				public array $calls = array();

				/**
				 * Notes a call or a fetch.
				 *
				 * @param Node $node The node.
				 * @return null
				 */
				public function enterNode( Node $node ) {
					if ( $node instanceof StaticCall && $node->class instanceof Name && $node->name instanceof Identifier ) {
						$this->calls[] = array( 'm', $node->class->toString(), $node->name->toString() );
					} elseif ( $node instanceof ClassConstFetch && $node->class instanceof Name && $node->name instanceof Identifier ) {
						$this->calls[] = array( 'c', $node->class->toString(), $node->name->toString() );
					} elseif ( ( $node instanceof MethodCall || $node instanceof NullsafeMethodCall ) && $node->name instanceof Identifier ) {
						$this->calls[] = array( 'm', '', $node->name->toString() );
					}
					return null;
				}
			};
			$traverser = new NodeTraverser( new NameResolver(), $found );
			$traverser->traverse( $tree );
			foreach ( $found->calls as list( $kind, $type, $member ) ) {
				if ( '' === $type ) {
					$this->anywhere[ strtolower( $member ) ] ??= $source;
				} elseif ( 'm' === $kind ) {
					$this->addMethod( $type, $member, $source );
				} else {
					$this->addConstant( $type, $member, $source );
				}
			}
		}
	}

	/**
	 * What the previous release's code reaches (`Name->m()`, `Name::m()`, `Name::CONST`).
	 */
	private function reaches(): void {
		$source = 'tests/Fixtures/previous-release/reaches.json';
		foreach ( array_keys( (array) ( $this->json( $source )['members'] ?? array() ) ) as $key ) {
			if ( 1 === preg_match( '/^(.+?)(?:->|::)([A-Za-z_0-9]+)\(\)$/', (string) $key, $m ) ) {
				$this->addMethod( self::ROOT . $m[1], $m[2], $source );
			} elseif ( 1 === preg_match( '/^(.+?)::([A-Za-z_0-9]+)$/', (string) $key, $m ) ) {
				$this->addConstant( self::ROOT . $m[1], $m[2], $source );
			}
		}
	}

	/**
	 * The tests' seams: the public methods only the tests call, each with its decision (D-4282).
	 */
	private function seams(): void {
		$source = 'tools/test-seams-allowed.txt';
		foreach ( explode( "\n", $this->read( $source ) ) as $line ) {
			if ( 1 === preg_match( '/^([A-Za-z_0-9\\\\]+)::([A-Za-z_0-9]+) D-\d+ \S/', $line, $m ) ) {
				$this->addMethod( self::ROOT . $m[1], $m[2], $source );
			}
		}
	}

	/**
	 * The public methods the previous release's own code reaches on each service.
	 */
	private function services(): void {
		$source = 'tests/Fixtures/previous-release/services.json';
		foreach ( $this->json( $source ) as $type => $methods ) {
			foreach ( array_keys( (array) $methods ) as $method ) {
				$this->addMethod( (string) $type, (string) $method, $source );
			}
		}
	}

	/**
	 * Every `Class::method()` the public API's documentation names.
	 */
	private function docs(): void {
		$source = 'docs/HOOKS.md';
		preg_match_all( '/`?\\\\?((?:[A-Z][A-Za-z0-9]*\\\\)*[A-Z][A-Za-z0-9]*)::([a-zA-Z_][A-Za-z0-9_]*)\(\)/', $this->read( $source ), $found, PREG_SET_ORDER );
		foreach ( $found as $match ) {
			foreach ( $this->classes( $match[1] ) as $type ) {
				$this->addMethod( $type, $match[2], $source );
			}
		}
	}

	/**
	 * The commands' subcommands, which WP-CLI calls by name.
	 */
	private function cli(): void {
		$source = 'tests/Fixtures/api-surface.json';
		foreach ( array_keys( (array) ( $this->json( $source )['cli_synopses'] ?? array() ) ) as $key ) {
			$parts = explode( '::', (string) $key );
			foreach ( $this->classes( $parts[0] ) as $type ) {
				$this->addMethod( $type, $parts[1] ?? '', $source );
			}
		}
	}

	/**
	 * What the snapshot's tool reads by name: `cbuild_api_list( $var, 'method' )`, with `$var` a class it found.
	 */
	private function snapshot(): void {
		$source = 'tools/api-surface.php';
		$text   = $this->read( $source );
		$vars   = array();
		if ( false !== preg_match_all( '/\$(\w+)\s*=\s*cbuild_api_class\(\s*\$\w+,\s*\'([^\']+)\'/', $text, $assigned, PREG_SET_ORDER ) ) {
			foreach ( $assigned as $match ) {
				$vars[ $match[1] ] = str_replace( '\\\\', '\\', $match[2] );
			}
		}
		preg_match_all( '/cbuild_api_list\(\s*(?:\$(\w+)|cbuild_api_class\(\s*\$\w+,\s*\'([^\']+)\'\s*\)),\s*\'(\w+)\'/', $text, $uses, PREG_SET_ORDER );
		foreach ( $uses as $match ) {
			$type = '' !== $match[1] ? ( $vars[ $match[1] ] ?? '' ) : str_replace( '\\\\', '\\', $match[2] );
			if ( '' !== $type ) {
				$this->addMethod( $type, $match[3], $source );
			}
		}
	}

	/**
	 * Classes the previous release builds with `new`: each keeps its constructor, so its properties are written.
	 */
	private function constructions(): void {
		$source      = 'tests/Fixtures/previous-release/constructions.json';
		$this->built = array();
		foreach ( $this->json( $source ) as $type => $counts ) {
			$this->addMethod( (string) $type, '__construct', $source );
			$this->built[ strtolower( (string) $type ) ] = max( array_merge( array( 0 ), array_map( 'intval', (array) $counts ) ) );
		}
	}

	/**
	 * The classes a name in the docs can be: a qualified name from the plugin's root, or each class of that short name.
	 *
	 * @param string $name The name as written.
	 * @return list<string>
	 */
	private function classes( string $name ): array {
		if ( null === $this->shorts ) {
			$this->shorts = array();
			$base         = $this->root . '/src';
			$directory    = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $directory as $file ) {
				if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() ) {
					$relative                                       = substr( $file->getPathname(), strlen( $base ) + 1, -4 );
					$this->shorts[ $file->getBasename( '.php' ) ][] = self::ROOT . str_replace( '/', '\\', $relative );
				}
			}
		}
		if ( str_contains( $name, '\\' ) ) {
			return array( self::ROOT . $name );
		}
		return $this->shorts[ $name ] ?? array();
	}
}
