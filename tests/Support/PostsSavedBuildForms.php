<?php
/**
 * What the saved builds' tests share: two customers, the forms they post and the page they read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Tables;

/**
 * For a CartTestCase: Ana and Ben, two customers with no saved build, My builds' hooks registered, and the forms of
 * the plugin's posted and answered as the signed-in customer (D-217).
 */
trait PostsSavedBuildForms {

	private int $ana;

	private int $ben;

	public function set_up(): void {
		parent::set_up();
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::builds() ) );
		$this->ana = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+1@example.com' ) );
		$this->ben = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+2@example.com' ) );
		$this->service( SavedBuildHooks::class )->register();
	}

	public function tear_down(): void {
		$_POST = array();
		$_GET  = array();
		unset( $_SERVER['REQUEST_METHOD'] );
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Post a form of the plugin's, as the signed-in customer, and answer it.
	 *
	 * @param array<string, mixed> $fields The form's fields.
	 */
	private function post( array $fields ): ?string {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = $fields;
		wc_clear_notices();
		return $this->service( SavedBuildHooks::class )->answer();
	}

	/**
	 * The review's Save build fields for the usual build.
	 *
	 * @return array<string, mixed>
	 */
	private function saveFields( string $nonce, string $name = '', string $uuid = '' ): array {
		return array(
			SavedBuildHooks::FIELD => SavedBuildHooks::SAVE,
			SavedBuildHooks::NONCE => $nonce,
			SavedBuildHooks::NAME  => $name,
			SavedBuildHooks::UUID  => $uuid,
			SavedBuildHooks::KIT   => (string) $this->kit,
			BuildLink::PARAM       => array(
				'picks'    => array_map( 'strval', $this->picks() ),
				'assembly' => '1',
			),
		);
	}

	/**
	 * The notices of a type, as text.
	 *
	 * @return list<string>
	 */
	private static function notices( string $type = 'success' ): array {
		return array_map( static fn( array $notice ): string => wp_strip_all_tags( (string) $notice['notice'] ), wc_get_notices( $type ) );
	}

	/**
	 * A renderer of its own, as a request has: the container's draws once.
	 */
	private function builder(): BuilderPage {
		return new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) );
	}

	/**
	 * The page's markup, for the signed-in customer.
	 */
	private function page(): string {
		ob_start();
		$this->service( SavedBuildHooks::class )->page();
		return (string) ob_get_clean();
	}

	/**
	 * A fragment as a document.
	 */
	private static function html( string $html ): \DOMDocument {
		$document = new \DOMDocument();
		// LIBXML_NOERROR, as RendersTheBuilder reads a page: the process's own setting is left as it was (TINT-39).
		$document->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NOERROR );
		return $document;
	}
}
