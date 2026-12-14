<?php
/**
 * WordPress's slug and address functions, as the unit suite's shims run them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * What `sanitize_title()`, `esc_url()`, `add_query_arg()` and `wp_validate_redirect()` do in WordPress 7.1.5
 * (wp-includes/formatting.php: `sanitize_title_with_dashes` 2282, `remove_accents` 1611, `esc_url` 4551;
 * functions.php: `add_query_arg` 1144, `_http_build_query` 1069; pluggable.php: `wp_validate_redirect`), with no
 * WordPress loaded. `tests/Support/wp-shims.php` answers through it, and `TextShimsTest` in the integration suite
 * holds each to WordPress's own answer (the 1.9.0 audit's ALL-H4-8, D-2440): the shim made "Mes créations"
 * `mes-cr-ations`, kept `javascript:` and dropped an address's fragment.
 *
 * Differences left, none in a string the plugin passes: accents go by Unicode decomposition, not WordPress's table
 * (`ß`, `æ` and `ø` stay, encoded); a title is not cut at 200 octets; the `clean_url` and `allowed_redirect_hosts`
 * filters are not run.
 */
final class WordPressAddress {

	/** The shop's host under the unit suite (`home_url()`'s shim). */
	public const HOST = 'shop.test';

	/** The shop's home under the unit suite, every shim's address built from it (ALL-K2-21). */
	public const HOME = 'https://' . self::HOST;

	/** `wp_allowed_protocols()`. */
	private const PROTOCOLS = array( 'http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn' );

	/** What a title loses in the save context (`sanitize_title_with_dashes()`), its marks and invisible characters. */
	private const DROPPED = array( '%c2%ad', '%c2%a1', '%c2%bf', '%c2%ab', '%c2%bb', '%e2%80%b9', '%e2%80%ba', '%e2%80%98', '%e2%80%99', '%e2%80%9c', '%e2%80%9d', '%e2%80%9a', '%e2%80%9b', '%e2%80%9e', '%e2%80%9f', '%e2%80%a2', '%c2%a9', '%c2%ae', '%c2%b0', '%e2%80%a6', '%e2%84%a2', '%c2%b4', '%cb%8a', '%cc%81', '%cd%81', '%cc%80', '%cc%84', '%cc%8c', '%e2%80%8b', '%e2%80%8c', '%e2%80%8d', '%e2%80%8e', '%e2%80%8f', '%e2%80%aa', '%e2%80%ab', '%e2%80%ac', '%e2%80%ad', '%e2%80%ae', '%ef%bb%bf', '%ef%bf%bc' );

	/**
	 * A title as a slug: `sanitize_title()` in its save context.
	 *
	 * @param string $title The title.
	 */
	public static function titled( string $title ): string {
		$title = strip_tags( $title );
		if ( 1 === preg_match( '//u', $title ) ) {
			$title = (string) preg_replace( '/\p{Mn}+/u', '', (string) \Normalizer::normalize( $title, \Normalizer::FORM_D ) );
		}
		$title = (string) preg_replace( '|%([a-fA-F0-9][a-fA-F0-9])|', '---$1---', $title );
		$title = str_replace( '%', '', $title );
		$title = (string) preg_replace( '|---([a-fA-F0-9][a-fA-F0-9])---|', '%$1', $title );
		if ( 1 === preg_match( '//u', $title ) ) {
			$title = (string) preg_replace_callback( '/[\x80-\xff]/', static fn( array $octet ): string => '%' . bin2hex( $octet[0] ), mb_strtolower( $title, 'UTF-8' ) );
		}
		$title = strtolower( $title );
		$title = str_replace( array( '%c2%a0', '%e2%80%91', '%e2%80%93', '%e2%80%94', '&nbsp;', '&#8209;', '&#160;', '&ndash;', '&#8211;', '&mdash;', '&#8212;', '/' ), '-', $title );
		$title = str_replace( self::DROPPED, '', $title );
		$title = str_replace( array( '%e2%80%80', '%e2%80%81', '%e2%80%82', '%e2%80%83', '%e2%80%84', '%e2%80%85', '%e2%80%86', '%e2%80%87', '%e2%80%88', '%e2%80%89', '%e2%80%8a', '%e2%80%a8', '%e2%80%a9', '%e2%80%af' ), '-', $title );
		$title = str_replace( '%c3%97', 'x', $title );
		$title = (string) preg_replace( '/&.+?;/', '', $title );
		$title = str_replace( '.', '-', $title );
		$title = (string) preg_replace( '/[^%a-z0-9 _-]/', '', $title );
		$title = (string) preg_replace( '/\s+/', '-', $title );
		$title = (string) preg_replace( '|-+|', '-', $title );
		return trim( $title, '-' );
	}

	/**
	 * An address for HTML: `esc_url()` in its display context.
	 *
	 * @param string            $url       The address.
	 * @param list<string>|null $protocols The schemes it may have, or null for WordPress's own.
	 */
	public static function url( string $url, ?array $protocols = null ): string {
		if ( '' === $url ) {
			return '';
		}
		$url = str_replace( ' ', '%20', ltrim( $url ) );
		$url = (string) preg_replace( '|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\x80-\xff]|i', '', $url );
		if ( '' === $url ) {
			return '';
		}
		if ( 0 !== stripos( $url, 'mailto:' ) ) {
			do {
				$before = $url;
				$url    = str_ireplace( array( '%0d', '%0a' ), '', $url );
			} while ( $before !== $url );
		}
		$url = str_replace( ';//', '://', $url );
		if ( ! str_contains( $url, ':' ) && ! in_array( $url[0], array( '/', '#', '?' ), true ) && 1 !== preg_match( '/^[a-z0-9-]+?\.php/i', $url ) ) {
			$url = 'http://' . $url;
		}
		$url = (string) preg_replace( '/&(?![a-z][a-z0-9]*;|#[0-9]+;|#x[0-9a-f]+;)/i', '&amp;', $url );
		$url = str_replace( array( '&amp;', "'" ), array( '&#038;', '&#039;' ), $url );
		if ( str_contains( $url, '[' ) || str_contains( $url, ']' ) ) {
			$url = self::bracketed( $url );
		}
		if ( '/' === $url[0] ) {
			return $url;
		}
		$colon = strpos( $url, ':' );
		$slash = strcspn( $url, '/?#' );
		if ( false !== $colon && $colon < $slash && ! in_array( strtolower( substr( $url, 0, $colon ) ), $protocols ?? self::PROTOCOLS, true ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * An address with its brackets after the host encoded, as `esc_url()` writes them.
	 *
	 * @param string $url The address.
	 */
	private static function bracketed( string $url ): string {
		$parsed = parse_url( $url );
		$parsed = is_array( $parsed ) ? $parsed : array();
		$front  = isset( $parsed['scheme'] ) ? $parsed['scheme'] . '://' : ( '/' === $url[0] ? '//' : '' );
		$front .= ( $parsed['user'] ?? '' ) . ( isset( $parsed['pass'] ) ? ':' . $parsed['pass'] : '' );
		$front .= isset( $parsed['user'] ) || isset( $parsed['pass'] ) ? '@' : '';
		$front .= ( $parsed['host'] ?? '' ) . ( isset( $parsed['port'] ) ? ':' . $parsed['port'] : '' );
		$dirty  = str_replace( $front, '', $url );
		return str_replace( $dirty, str_replace( array( '[', ']' ), array( '%5B', '%5D' ), $dirty ), $url );
	}

	/**
	 * An address with arguments set: `add_query_arg()`, either form, its values not encoded.
	 *
	 * @param array<array-key, mixed>|string $args    The arguments, or one key.
	 * @param mixed                          $url     The address, or the key's value.
	 * @param mixed                          $address The address, where one key is set.
	 */
	public static function queried( array|string $args, mixed $url, mixed $address = null ): string {
		$uri  = is_array( $args ) ? (string) $url : (string) $address;
		$set  = is_array( $args ) ? $args : array( $args => $url );
		$frag = (string) strstr( $uri, '#' );
		$uri  = substr( $uri, 0, strlen( $uri ) - strlen( $frag ) );
		$protocol = '';
		foreach ( array( 'http://', 'https://' ) as $scheme ) {
			if ( 0 === stripos( $uri, $scheme ) ) {
				$protocol = $scheme;
				$uri      = substr( $uri, strlen( $scheme ) );
			}
		}
		if ( str_contains( $uri, '?' ) ) {
			[ $base, $query ] = explode( '?', $uri, 2 );
			$base            .= '?';
		} elseif ( '' !== $protocol || ! str_contains( $uri, '=' ) ) {
			$base  = $uri . '?';
			$query = '';
		} else {
			$base  = '';
			$query = $uri;
		}
		parse_str( $query, $qs );
		$encode = static function ( mixed $value ) use ( &$encode ): mixed {
			return is_array( $value ) ? array_map( $encode, $value ) : urlencode( (string) $value );
		};
		$qs = array_map( $encode, $qs );
		foreach ( $set as $key => $value ) {
			$qs[ $key ] = $value;
		}
		$qs  = array_filter( $qs, static fn( mixed $value ): bool => false !== $value );
		$ret = trim( self::built( $qs, '' ), '?' );
		$ret = (string) preg_replace( '#=(&|$)#', '$1', $ret );
		$ret = rtrim( $protocol . $base . $ret . $frag, '?' );
		return str_replace( '?#', '#', $ret );
	}

	/**
	 * Where to send a shopper, or the fallback where it leaves the shop: `wp_validate_redirect()`.
	 *
	 * @param string $location The address asked for.
	 * @param string $fallback Where to send the shopper instead.
	 * @param string $host     The shop's host: the unit suite's, or the integration site's where it is held to WordPress.
	 */
	public static function redirect( string $location, string $fallback = '', string $host = self::HOST ): string {
		$location = str_replace( ' ', '%20', trim( $location, " \t\n\r\0\x08\x0B" ) );
		$location = (string) preg_replace_callback( '/[\x80-\xff]+/', static fn( array $octets ): string => urlencode( $octets[0] ), $location );
		$location = (string) preg_replace( '|[^a-z0-9-~+_.?#=&;,/:%!*\[\]()@]|i', '', $location );
		do {
			$before   = $location;
			$location = str_ireplace( array( '%0d', '%0a' ), '', $location );
		} while ( $before !== $location );
		if ( str_starts_with( $location, '//' ) ) {
			$location = 'http:' . $location;
		}
		$cut  = strpos( $location, '?' );
		$test = $cut ? substr( $location, 0, $cut ) : $location;
		$lp   = parse_url( $test );
		if ( false === $lp ) {
			return $fallback;
		}
		if ( isset( $lp['scheme'] ) && 'http' !== $lp['scheme'] && 'https' !== $lp['scheme'] ) {
			return $fallback;
		}
		if ( ! isset( $lp['host'] ) && ( isset( $lp['scheme'] ) || isset( $lp['user'] ) || isset( $lp['pass'] ) || isset( $lp['port'] ) ) ) {
			return $fallback;
		}
		foreach ( array( 'user', 'pass', 'host' ) as $part ) {
			if ( isset( $lp[ $part ] ) && false !== strpbrk( $lp[ $part ], ':/?#@' ) ) {
				return $fallback;
			}
		}
		if ( ! isset( $lp['host'] ) && isset( $lp['path'] ) && '' !== $lp['path'] && '/' !== $lp['path'][0] ) {
			// A relative path is under the request's folder, as WordPress puts it.
			$uri      = (string) ( $_SERVER['REQUEST_URI'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read as WordPress reads it.
			$folder   = '' === $uri ? '' : (string) preg_replace( '|(?<=.)/+|', '/', str_replace( '\\', '/', dirname( (string) parse_url( 'http://placeholder' . $uri, PHP_URL_PATH ) . '?' ) ) );
			$location = '/' . ltrim( $folder . '/', '/' ) . $location;
		}
		return isset( $lp['host'] ) && $host !== $lp['host'] ? $fallback : $location;
	}

	/**
	 * `_http_build_query()` with no encoding, as `build_query()` calls it.
	 *
	 * @param array<array-key, mixed> $data The arguments.
	 * @param string                  $key  The parent key, for a list.
	 */
	private static function built( array $data, string $key ): string {
		$ret = array();
		foreach ( $data as $k => $v ) {
			$k = '' === $key ? (string) $k : $key . '%5B' . $k . '%5D';
			if ( null === $v ) {
				continue;
			}
			$v     = false === $v ? '0' : $v;
			$ret[] = is_array( $v ) ? self::built( $v, $k ) : $k . '=' . ( is_scalar( $v ) ? (string) $v : '' );
		}
		return implode( '&', $ret );
	}
}
