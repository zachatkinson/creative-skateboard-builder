<?php
/**
 * The release manifest over https.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Updates;

use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches the manifest with WordPress's HTTP API, at most once every 12 hours (once an hour after a failure), and
 * sends nothing about the site beyond what any https request carries: the user agent names only the plugin
 * (docs/PRIVACY.md). The one outbound request the plugin makes (CLAUDE.md; tools/gates.sh, gate 5). From 1.14.0 a read
 * that fails is one warning in the log, with why in a word or a status, so a shop that hears of no update can see why
 * (the rotation read's ROT-A-504); the hour it is cached for keeps it to one line an hour.
 */
final class HttpManifestSource implements ManifestSource, ManifestCache {

	private const int TTL     = 12 * HOUR_IN_SECONDS;
	private const int RETRY   = HOUR_IN_SECONDS;
	private const int TIMEOUT = 10;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @since 1.14.0 The log, `$logger`, a failed read's warning goes to; none writes nothing.
	 *
	 * @param string      $url    The manifest's https address.
	 * @param Logger|null $logger The log.
	 */
	public function __construct( private string $url, private ?Logger $logger = null ) {}

	/**
	 * The latest release, cached for the network.
	 *
	 * @since 0.1.0
	 */
	public function latest(): ?Manifest {
		$cached = get_site_transient( Options::UPDATE_MANIFEST );
		if ( is_array( $cached ) && array_key_exists( 'data', $cached ) ) {
			return Manifest::fromArray( $cached['data'] );
		}
		$data     = $this->fetch();
		$manifest = Manifest::fromArray( $data );
		if ( null === $manifest && null !== $data ) {
			$this->failed( 'unreadable' );
		}
		set_site_transient( Options::UPDATE_MANIFEST, array( 'data' => $data ), null !== $manifest ? self::TTL : self::RETRY );
		return $manifest;
	}

	/**
	 * The latest release read again now; the answer replaces the cached one.
	 *
	 * @since 0.1.0
	 */
	public function fresh(): ?Manifest {
		$this->forget();
		return $this->latest();
	}

	/**
	 * Forget the cached manifest (Dashboard > Updates > Check again).
	 *
	 * @since 1.7.0
	 */
	public function forget(): void {
		delete_site_transient( Options::UPDATE_MANIFEST );
	}

	/**
	 * The decoded manifest, or null.
	 */
	private function fetch(): mixed {
		// Only over https: a manifest read in the clear could be rewritten on the way to name another release.
		if ( 'https' !== wp_parse_url( $this->url, PHP_URL_SCHEME ) ) {
			$this->failed( 'not_https' );
			return null;
		}
		$response = wp_safe_remote_get(
			$this->url,
			array(
				'timeout'             => self::TIMEOUT,
				// The address answers itself. A redirect could lead off https, and a manifest is a few hundred bytes.
				'redirection'         => 0,
				'limit_response_size' => 65536,
				// WordPress's default user agent names the site; this one names only the plugin.
				'user-agent'          => ReleaseAgent::NAME,
				'headers'             => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			// WordPress's code for it, such as `http_request_failed`, never its message, which names the address.
			$this->failed( (string) $response->get_error_code() );
			return null;
		}
		$status = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status ) {
			$this->failed( 'status_' . (string) $status );
			return null;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( null === $data ) {
			$this->failed( 'unreadable' );
		}
		return $data;
	}

	/**
	 * Say in the log that the manifest could not be read, and why.
	 *
	 * @param string $reason Why, in a word: `not_https`, WordPress's error code, `status_` and the answer's status, or
	 *                       `unreadable` for an answer that is not a manifest.
	 */
	private function failed( string $reason ): void {
		$this->logger?->log( Logger::WARNING, 'The release manifest could not be read, so no update is offered until it is read again within the hour.', array( 'reason' => $reason ) );
	}
}
