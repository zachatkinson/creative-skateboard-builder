<?php
/**
 * A second PHP process on the integration site through WP-CLI, for the tests that need one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * For an IntegrationTestCase that spawns WP-CLI (the lock, uninstall, boot without WooCommerce, the commands): only the
 * classes that do use it, so the base class holds none of it (the 1.11.0 release audit's D-18, D-3581). Each class
 * using it readies the second site once.
 */
trait RunsWpCli {

	/**
	 * Whether the second site is ready, once it has been checked.
	 *
	 * @var bool|null
	 */
	private static ?bool $secondSite = null;

	/**
	 * Whether a second PHP process can run against a real site: the tests that need one (the lock, uninstall without
	 * WooCommerce, boot without WooCommerce) spawn WP-CLI on the integration site, whose tables (`wp_`) are not this
	 * suite's (`wptests_`, set by tools/integration.sh; D-031). False only where there is no `wp` on the path. On a
	 * matrix leg's empty database server the site is installed first, so the race runs on that server too.
	 */
	protected static function hasWpCli(): bool {
		if ( null !== self::$secondSite ) {
			return self::$secondSite;
		}
		$found = shell_exec( 'command -v wp 2>/dev/null' ); // phpcs:ignore
		if ( ! is_string( $found ) || '' === trim( $found ) ) {
			// In wp-env and in CI there is always a `wp`: a missing one there means these tests would be skipped
			// without anyone seeing, so it is an error. Only a bare PHPUnit run outside wp-env may skip them.
			if ( false !== getenv( 'CI' ) || is_dir( '/var/www/html/wp-content' ) ) {
				throw new \RuntimeException( 'WP-CLI is not on the path, so the tests that need a second process cannot run.' );
			}
			self::$secondSite = false;
			return false;
		}
		self::readySecondSite();
		self::$secondSite = true;
		return true;
	}

	/**
	 * Bring the second site to a shop's settled state: installed, with WooCommerce and the plugin active.
	 */
	protected static function readySecondSite(): void {
		if ( 0 !== self::wp( 'core', 'is-installed' )['code'] ) {
			// The integration site's own address: tools/integration.sh passes its port in (8899 unless a lane sets it).
			$port    = getenv( 'CBUILD_TESTS_PORT' );
			$install = self::wp( 'core', 'install', '--url=http://localhost:' . ( is_string( $port ) && '' !== $port ? $port : '8899' ), '--title=Tests', '--admin_user=admin', '--admin_password=password', '--admin_email=shopper+1@example.com', '--skip-email' );
			if ( 0 !== $install['code'] ) {
				throw new \RuntimeException( 'The second site could not be installed: ' . $install['err'] );
			}
		}
		$active = self::wp( 'plugin', 'activate', 'woocommerce', 'creative-skateboard-builder' );
		if ( 0 !== $active['code'] ) {
			throw new \RuntimeException( 'The second site could not activate the plugins: ' . $active['err'] );
		}
		// WooCommerce's first install on a site arms a redirect to its setup wizard for 30 seconds. Armed, it sends the
		// next WP-CLI command that loads wp-admin (every `wp plugin` command) to the wizard, which exits 0 before the
		// command runs: on a matrix leg's empty server a deactivate left the plugin active (#249, D-2090). A shop's
		// redirect is spent the first time it opens wp-admin; the test's is spent here.
		$spent = self::wp( 'transient', 'delete', '_wc_activation_redirect' );
		if ( 0 !== $spent['code'] ) {
			throw new \RuntimeException( 'The second site kept WooCommerce\'s redirect to its wizard: ' . $spent['err'] );
		}
	}

	/**
	 * The table prefix of a throwaway site WP-CLI runs on in place of the second site, while onFreshSite() runs.
	 *
	 * @var string|null
	 */
	private static ?string $thirdSite = null;

	/**
	 * Run WP-CLI on an empty site of its own (tables under `$prefix`, in the second site's database), as a matrix
	 * leg's empty database server is, and drop its tables after.
	 *
	 * @param string   $prefix Table prefix, not the second site's or this suite's.
	 * @param callable $run    What to run there: every wp(), wpEval() and readySecondSite() call in it goes to that site.
	 */
	protected static function onFreshSite( string $prefix, callable $run ): void {
		self::$thirdSite = $prefix;
		try {
			self::dropSite();
			$run();
		} finally {
			self::dropSite();
			self::$thirdSite = null;
		}
	}

	/**
	 * Drop every table of the site WP-CLI runs on, when it is installed.
	 */
	private static function dropSite(): void {
		if ( null === self::$thirdSite ) {
			throw new \LogicException( 'Only a throwaway site is dropped, never the second site.' );
		}
		if ( 0 === self::wp( 'core', 'is-installed' )['code'] ) {
			self::wp( 'db', 'clean', '--yes' );
		}
	}

	/**
	 * Start a `wp` command without waiting for it.
	 *
	 * @param string[] $args Arguments after `wp`.
	 * @return array{0: resource, 1: array<int, resource>} The process and its pipes.
	 */
	protected static function startWp( array $args ): array {
		$command = 'wp ' . implode( ' ', array_map( 'escapeshellarg', $args ) );
		$pipes   = array();
		// The child reads wp-config.php's own prefix and is a single site, whatever this suite runs as.
		$env = getenv();
		unset( $env['WORDPRESS_TABLE_PREFIX'], $env['WP_MULTISITE'] );
		if ( null !== self::$thirdSite ) {
			$env['WORDPRESS_TABLE_PREFIX'] = self::$thirdSite;
		}
		$process = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, null, $env ); // phpcs:ignore
		if ( ! is_resource( $process ) ) {
			throw new \RuntimeException( 'Could not start ' . $command );
		}
		return array( $process, $pipes );
	}

	/**
	 * Wait for a started `wp` command.
	 *
	 * @param array{0: resource, 1: array<int, resource>} $started From startWp().
	 * @return array{code: int, out: string, err: string}
	 */
	protected static function finishWp( array $started ): array {
		[ $process, $pipes ] = $started;
		$out                 = (string) stream_get_contents( $pipes[1] );
		$err                 = (string) stream_get_contents( $pipes[2] );
		fclose( $pipes[1] );
		fclose( $pipes[2] );
		return array(
			'code' => proc_close( $process ),
			'out'  => trim( $out ),
			'err'  => trim( $err ),
		);
	}

	/**
	 * Run a `wp` command and wait.
	 *
	 * @param string ...$args Arguments after `wp`.
	 * @return array{code: int, out: string, err: string}
	 */
	protected static function wp( string ...$args ): array {
		return self::finishWp( self::startWp( $args ) );
	}

	/**
	 * Run PHP in a fresh WordPress process on the integration site, with the plugin loaded as an active plugin.
	 *
	 * @param string   $code  PHP, without the opening tag.
	 * @param string[] $flags Extra `wp` flags, such as --skip-plugins=woocommerce.
	 * @return array{code: int, out: string, err: string}
	 */
	protected static function wpEval( string $code, array $flags = array() ): array {
		$file = tempnam( sys_get_temp_dir(), 'cbuild-eval-' );
		file_put_contents( $file, "<?php\n" . $code ); // phpcs:ignore
		try {
			return self::wp( ...array_merge( array( 'eval-file', $file ), $flags ) );
		} finally {
			unlink( $file ); // phpcs:ignore
		}
	}
}
