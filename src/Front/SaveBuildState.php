<?php
/**
 * Save build's part of the store's state (C-83, D-1285).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Port\UuidPattern;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save build's part of the store's state: who is signed in, where the form posts, its nonce, and the saved build the
 * page was opened from.
 *
 * @since 1.7.0
 */
final class SaveBuildState {

	/**
	 * Constructor.
	 *
	 * @param SavedBuilds|null $saved The customer's saved builds, or null in a container that predates them (D-208).
	 */
	public function __construct( private ?SavedBuilds $saved ) {}

	/**
	 * Save build's part of the store's state: whether a customer is signed in, where the form posts, its nonce, and
	 * the saved build the page was opened from where it is theirs. Nothing of a customer's for a visitor signed out,
	 * whose page a cache may keep.
	 *
	 * @since 1.7.0 From 0.8.0, inside BuilderPage.
	 *
	 * @return array{signedIn: bool, action: string, nonce: string, saved: string}
	 */
	public function of(): array {
		$user = get_current_user_id();
		if ( null === $this->saved || $user < 1 ) {
			return array(
				'signedIn' => false,
				'action'   => '',
				'nonce'    => '',
				'saved'    => '',
			);
		}
		// The page now holds this customer's nonce. WordPress sends them no-cache headers (wp-includes/class-wp.php:443);
		// a page cache that reads only this constant is told too (spec: Security).
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The page caches' own constant, which they read by this name.
		}
		$sent = isset( $_GET[ MyBuildsView::PARAM ] ) && is_string( $_GET[ MyBuildsView::PARAM ] ) ? sanitize_text_field( wp_unslash( $_GET[ MyBuildsView::PARAM ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read and checked against its owner, nothing changed.
		// Read as a UUID before it is looked up, as every other saved build's ID is read: anything else asks the
		// database nothing (SEC-8, D-2033).
		$sent = 1 === preg_match( UuidPattern::PATTERN, $sent ) ? $sent : '';
		return array(
			'signedIn' => true,
			'action'   => SavedBuildHooks::url(),
			'nonce'    => wp_create_nonce( SavedBuildNonce::action( SavedBuildHooks::SAVE, '' ) ),
			// Honoured only for its owner (spec: Security; D-217).
			'saved'    => null === $this->saved->find( $user, $sent ) ? '' : $sent,
		);
	}
}
