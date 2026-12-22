<?php
/**
 * WooCommerce > Settings > Builder, drawn and sent as a person would.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;

/**
 * For an integration test of the settings tab: its page, its form sent, and a field of what the admin kit draws. One
 * home where the settings tests each wrote their own (the 1.13.0 audit's T4-5).
 */
trait SendsSettings {

	use AdminPosts;

	/**
	 * WooCommerce's settings classes, which it loads on its settings screen alone.
	 */
	private static function settingsClasses(): void {
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		require_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-page.php';
	}

	/**
	 * A tab of its own, as WooCommerce would be handed.
	 */
	private function page(): SettingsPage {
		return new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) );
	}

	/**
	 * Send the form as this role and save it, slashed as PHP's superglobals are in WordPress. The terms, where a test
	 * sends them, are set in `$_POST['cbuild_terms']` first.
	 *
	 * @param string            $role  The user's role.
	 * @param array<mixed>|null $lines The mapping's lines, or null to send no mapping.
	 * @param array<mixed>      $order The order, as either form posts it.
	 * @param bool              $nonce Whether the form's nonce is sent.
	 */
	private function send( string $role, ?array $lines, array $order = array( 'table', 'field', 'attribute' ), bool $nonce = true ): SettingsPage {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		$fields = array( 'cbuild_order' => $order );
		if ( null !== $lines ) {
			$fields['cbuild_mapping'] = $lines;
		}
		self::posted( array( 'cbuild_mapping', 'cbuild_order' ), $fields, $nonce ? 'woocommerce-settings' : '' );
		$page = $this->page();
		$page->save();
		return $page;
	}

	/**
	 * A field of the form, as the admin kit's script reads it.
	 *
	 * @param SettingsPage $page The tab.
	 * @param string       $id   The field's id.
	 * @return array<string, mixed>
	 */
	private static function field( SettingsPage $page, string $id ): array {
		foreach ( $page->form()->toArray()['fields'] as $field ) {
			if ( $id === $field['id'] ) {
				return $field;
			}
		}
		self::fail( "No field {$id}." );
	}

	/**
	 * A field's help in the admin kit.
	 *
	 * @param SettingsPage $page The tab.
	 * @param string       $id   The field.
	 */
	private static function help( SettingsPage $page, string $id ): ?string {
		return self::field( $page, $id )['description'] ?? null;
	}
}
