<?php
/**
 * The admin kit's mount: the markup its script finds, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsField;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Admin\Form\TableMount;
use CreativeBranding\SkateboardBuilder\Admin\Form\Rows;
use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use DOMDocument;
use DOMXPath;
use WP_Locale_Switcher;

/**
 * M15's principle 1: the server's form stays the page, inside the mount, and the description rides beside it as JSON
 * the script reads (assets/src/admin/form). The JSON holds what any field's words hold, a closing script tag
 * included, without ending its script early.
 */
final class AdminFormMountTest extends IntegrationTestCase {

	public function test_the_mount_holds_the_description_and_the_server_form_as_it_was(): void {
		$form = Form::of(
			'cbuild-settings',
			array(
				Field::of( 'lead_days', 'cbuild[lead_days]', 'Assembly time', 'integer' )->value( '3' ),
				Field::of( 'note', 'cbuild[note]', 'Note', 'text' )->help( 'Say </script><b>it</b> & "more"' ),
			),
			array( Card::of( 'main', 'Builds', array( 'lead_days', 'note' ) ) )
		)->failed( Errors::none()->with( 'lead_days', 'Use a whole number.' ) );
		$server = '<input type="text" name="cbuild[lead_days]" value="3"><input type="text" name="cbuild[note]" value="">';
		$html   = Mount::open( $form ) . $server . Mount::close();

		$dom = new DOMDocument();
		self::assertTrue( $dom->loadHTML( '<!doctype html><html><body>' . $html . '</body></html>', LIBXML_NOERROR ) );
		$xpath = new DOMXPath( $dom );
		$mount = $xpath->query( '//div[@class="cbuild-form"][@data-cbuild-form="cbuild-settings"]' );
		self::assertNotFalse( $mount );
		self::assertSame( 1, $mount->length, 'one mount, named by its form' );
		$scripts = $xpath->query( '//div[@class="cbuild-form"]/script[@type="application/json"][@class="cbuild-form__description"]' );
		self::assertNotFalse( $scripts );
		self::assertSame( 1, $scripts->length, 'the description, as JSON, a child of the mount' );
		$json = json_decode( (string) $scripts->item( 0 )?->textContent, true );
		self::assertSame( $form->toArray(), $json, 'the whole description, the help\'s closing script tag kept as text' );
		$inputs = $xpath->query( '//div[@class="cbuild-form"]/div[@class="cbuild-form__server"]/input' );
		self::assertNotFalse( $inputs );
		self::assertSame( 2, $inputs->length, 'the server\'s controls inside the mount, as they were' );
		self::assertStringNotContainsString( '</script><b>', $html, 'the help cannot end the script early' );
	}

	// D-630: a table's mount holds its description beside the server's own table, as a form's does.
	public function test_a_tables_mount_holds_its_description_and_the_servers_table_as_it_was(): void {
		$table = Table::of( 'cbuild-changes', 'What would change', array( 'part' => 'Part' ) )
			->searched( array( 'part' ), 'Search by part' )
			->listed(
				array(
					array(
						'id'   => '1',
						'part' => 'Say </script><b>it</b> & "more"',
					),
				)
			);
		$server = '<table class="widefat"><tr><td>Katie</td></tr></table>';
		$html   = TableMount::open( $table ) . $server . Mount::close();

		$dom = new DOMDocument();
		self::assertTrue( $dom->loadHTML( '<!doctype html><html><body>' . $html . '</body></html>', LIBXML_NOERROR ) );
		$xpath   = new DOMXPath( $dom );
		$scripts = $xpath->query( '//div[@class="cbuild-table"][@data-cbuild-table="cbuild-changes"]/script[@type="application/json"][@class="cbuild-table__description"]' );
		self::assertNotFalse( $scripts );
		self::assertSame( 1, $scripts->length, 'the description, as JSON, a child of the mount named by its table' );
		self::assertSame( $table->toArray(), json_decode( (string) $scripts->item( 0 )?->textContent, true ), 'the whole description, a closing script tag kept as text' );
		$cells = $xpath->query( '//div[@class="cbuild-table"]/div[@class="cbuild-table__server"]/table//td' );
		self::assertNotFalse( $cells );
		self::assertSame( 1, $cells->length, 'the server\'s table inside the mount, as it was' );
		self::assertStringNotContainsString( '</script><b>', $html, 'no row can end the script early' );
	}

	// The research's recommendation 13 and finding 4.2: one notice names every refusal and links to each field. Printed
	// inside the form, it carries `inline`, so core's common.js leaves it where it is.
	public function test_the_refusals_are_summed_up_inside_the_mount_with_a_link_to_each_field(): void {
		$form = Form::of(
			'cbuild-settings',
			array(
				Field::of( 'unit', 'cbuild[unit]', 'Unit <i>', 'text' ),
				Field::of( 'lead_days', 'cbuild[lead_days]', 'Assembly time', 'integer' ),
				Field::of( 'note', 'cbuild[note]', 'Note', 'text' ),
			),
			array()
		)->failed( Errors::none()->with( 'note', 'Too long & "odd".' )->with( 'unit', 'Choose one.' ) );
		$xpath = self::read( Mount::open( $form ) . Mount::close() );

		$summary = $xpath->query( '//div[@class="cbuild-form"]/div[contains(@class, "notice-error")][contains(@class, "inline")][contains(@class, "cbuild-form__summary")][@tabindex="-1"]' );
		self::assertNotFalse( $summary );
		self::assertSame( 1, $summary->length, 'one inline error notice, first in the mount, which the script can focus' );
		$first = $xpath->query( '//div[@class="cbuild-form"]/*[1]' );
		self::assertNotFalse( $first );
		self::assertSame( $summary->item( 0 ), $first->item( 0 ), 'before the description and the controls' );
		self::assertStringContainsString( '2 fields need a change before the form can be saved.', (string) $summary->item( 0 )?->textContent );

		$links = $xpath->query( '//div[contains(@class, "cbuild-form__summary")]//li/a' );
		self::assertNotFalse( $links );
		$found = array();
		foreach ( $links as $link ) {
			self::assertInstanceOf( \DOMElement::class, $link );
			$found[] = array( $link->getAttribute( 'href' ), $link->getAttribute( 'data-cbuild-field' ), trim( $link->textContent ) );
		}
		self::assertSame(
			array(
				array( '#' . Mount::controlId( $form, 'unit' ), 'unit', 'Unit <i>: Choose one.' ),
				array( '#' . Mount::controlId( $form, 'note' ), 'note', 'Note: Too long & "odd".' ),
			),
			$found,
			'in the fields\' order, each the field\'s label and its message, as text'
		);
		self::assertSame( 'cbuild-form-cbuild-settings-note', Mount::controlId( $form, 'note' ), 'the server control\'s id, for a page with no script' );
	}

	public function test_one_refusal_is_said_in_the_singular_and_none_prints_no_summary(): void {
		$fields = array( Field::of( 'note', 'cbuild[note]', 'Note', 'text' ) );
		$one    = self::read( Mount::open( Form::of( 'f', $fields, array() )->failed( Errors::none()->with( 'note', 'No.' ) ) ) . Mount::close() );
		self::assertStringContainsString( '1 field needs a change before the form can be saved.', (string) $one->document->textContent );
		$none = self::read( Mount::open( Form::of( 'f', $fields, array() ) ) . Mount::close() );
		$summary = $none->query( '//*[contains(@class, "cbuild-form__summary")]' );
		self::assertNotFalse( $summary );
		self::assertSame( 0, $summary->length );
	}

	/**
	 * The markup, read.
	 *
	 * @param string $html Some markup.
	 */
	private static function read( string $html ): DOMXPath {
		$dom = new DOMDocument();
		self::assertTrue( $dom->loadHTML( '<!doctype html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NOERROR ) );
		return new DOMXPath( $dom );
	}

	// The research's recommendation 9 (D-582): DataViews, bundled, asks for its words in WordPress's `default` domain,
	// and core's translations of them are in the file for `wp-media-utils`. They are given to the screen's script first.
	public function test_a_screens_script_gets_cores_translations_of_the_bundled_tables_words_first(): void {
		$french = static fn( mixed $translations, string $file, string $handle, string $domain ): mixed => 'wp-media-utils' === $handle && 'default' === $domain
			? (string) wp_json_encode( array( 'locale_data' => array( 'messages' => array( '' => array( 'lang' => 'fr_CA' ), 'Move left' => array( 'Déplacer à gauche' ) ) ) ) )
			: $translations;
		add_filter( 'pre_load_script_translations', $french, 10, 4 );
		try {
			self::assertTrue( KitAssets::enqueue( 'settings', CBUILD_PATH, CBUILD_URL ) );
		} finally {
			remove_filter( 'pre_load_script_translations', $french );
		}
		$before = wp_scripts()->get_data( 'cbuild-admin-settings', 'before' );
		self::assertIsArray( $before );
		$script = implode( "\n", array_filter( $before, 'is_string' ) );
		self::assertStringContainsString( 'wp.i18n.setLocaleData', $script );
		self::assertStringContainsString( '"default"', $script, 'into WordPress\'s own domain, where DataViews asks' );
		self::assertStringContainsString( 'D\u00e9placer \u00e0 gauche', $script, 'core\'s words, as the file has them' );

		wp_deregister_script( 'cbuild-admin-settings' );
		self::assertTrue( KitAssets::enqueue( 'settings', CBUILD_PATH, CBUILD_URL ) );
		self::assertFalse( wp_scripts()->get_data( 'cbuild-admin-settings', 'before' ), 'nothing where the site has no translation' );
	}

	public function test_a_form_with_a_list_carries_the_kits_own_words_for_it_translated(): void {
		$columns = array( Field::of( 'size', '[size]', 'Shoe size', 'text' ) );
		$listed  = Form::of( 'f', array( RowsField::of( Rows::of( 'guide', $columns, 3 ), 'cbuild[guide]', 'Width guide' ) ), array() );
		$json    = json_decode( (string) self::read( Mount::open( $listed ) . Mount::close() )->query( '//script' )?->item( 0 )?->textContent, true );
		self::assertIsArray( $json );
		self::assertSame(
			array( 'actions', 'edit', 'remove', 'moveUp', 'moveDown', 'moveUpNamed', 'moveDownNamed', 'removed', 'undo', 'cancel', 'done' ),
			array_keys( $json['kit'] ),
			'the words of a list\'s actions, its snackbar and its modal'
		);
		self::assertSame( 'Actions for %s', $json['kit']['actions'], "each row's menu, named by its row (D-801)" );
		self::assertSame( 'Remove', $json['kit']['remove'] );
		self::assertSame( 'Move up %s', $json['kit']['moveUpNamed'], "a fixed set's arrow, named by its row (S9-7)" );
		self::assertSame( 'Row removed.', $json['kit']['removed'] );
		self::assertSame( $listed->toArray(), array_diff_key( $json, array( 'kit' => true ) ), 'the description as it was, beside them' );

		$plain = json_decode( (string) self::read( Mount::open( Form::of( 'f', $columns, array() ) ) . Mount::close() )->query( '//script' )?->item( 0 )?->textContent, true );
		self::assertIsArray( $plain );
		self::assertArrayNotHasKey( 'kit', $plain, 'none for a form with no list' );

		// As ListWordsTest switches: the test site has no fr_CA of its own, so the plugin's file is loaded by hand.
		add_filter( 'get_available_languages', static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) ) );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
		self::assertTrue( switch_to_locale( 'fr_CA' ) );
		self::assertTrue( load_textdomain( 'creative-skateboard-builder', CBUILD_PATH . 'languages/creative-skateboard-builder-fr_CA.mo', 'fr_CA' ) );
		try {
			$french = json_decode( (string) self::read( Mount::open( $listed ) . Mount::close() )->query( '//script' )?->item( 0 )?->textContent, true );
		} finally {
			unload_textdomain( 'creative-skateboard-builder' );
			restore_previous_locale();
		}
		self::assertIsArray( $french );
		self::assertSame( 'Retirer', $french['kit']['remove'] );
		// Core's French names the menu "Actions"; the plugin's reads on from it around the row's words (D-801).
		self::assertSame( 'Actions pour %s', $french['kit']['actions'] );
	}

	public function test_a_screen_loads_its_script_as_the_build_wrote_it_and_the_kits_styles(): void {
		self::assertTrue( KitAssets::enqueue( 'settings', CBUILD_PATH, CBUILD_URL ) );
		$script = wp_scripts()->registered['cbuild-admin-settings'] ?? null;
		self::assertNotNull( $script );
		self::assertSame( CBUILD_URL . 'build/admin/settings.js', $script->src );
		self::assertContains( 'wp-components', $script->deps, 'the dependencies the build wrote' );
		self::assertContains( 'wp-preferences', $script->deps, 'core\'s preferences, with the persistence core gives them, which keep a table\'s view (D-580)' );
		self::assertSame( array_values( array_unique( $script->deps ) ), $script->deps, 'each once' );
		$built = require CBUILD_PATH . 'build/admin/settings.asset.php';
		self::assertSame( $built['version'], $script->ver );
		// D-681: the code every screen holds is one script they share, registered once, before the screen's own.
		$kit = require CBUILD_PATH . 'build/admin/kit.asset.php';
		self::assertSame( KitAssets::SCRIPT, $script->deps[0] ?? null, 'the script the screens share first' );
		$shared = wp_scripts()->registered[ KitAssets::SCRIPT ] ?? null;
		self::assertNotNull( $shared );
		self::assertSame( CBUILD_URL . 'build/admin/kit.js', $shared->src );
		self::assertSame( $kit['dependencies'], $shared->deps, 'the dependencies the build wrote for it' );
		self::assertSame( $kit['version'], $shared->ver );
		self::assertMatchesRegularExpression( '/^[0-9a-f]{20}$/', $shared->ver, 'its own version, from the build' );
		self::assertNotSame( $built['version'], $shared->ver );
		self::assertSame( 1, $shared->extra['group'] ?? null, 'in the footer, as the screen\'s' );
		$style = wp_styles()->registered[ KitAssets::STYLE ] ?? null;
		self::assertNotNull( $style );
		self::assertSame( CBUILD_URL . 'build/admin/kit.css', $style->src );
		self::assertSame( array( 'wp-components' ), $style->deps, 'after the components\' own styles' );
		self::assertSame( 'replace', $style->extra['rtl'] ?? null, 'with its right-to-left copy' );
		self::assertSame( $kit['version'], $style->ver, 'the version of the chunk it is built in' );
	}

	// D-681: each of the six screens' scripts takes the one script they share, so a browser keeps it from one to the next.
	public function test_every_screens_script_takes_the_one_script_the_screens_share(): void {
		$kit = require CBUILD_PATH . 'build/admin/kit.asset.php';
		foreach ( array( 'settings', 'import', 'check', 'spec-tables', 'build-tab', 'part-specs-form' ) as $screen ) {
			wp_deregister_script( 'cbuild-admin-' . $screen );
			self::assertTrue( KitAssets::enqueue( $screen, CBUILD_PATH, CBUILD_URL ), $screen );
			$script = wp_scripts()->registered[ 'cbuild-admin-' . $screen ];
			self::assertContains( KitAssets::SCRIPT, $script->deps, $screen );
			self::assertSame( CBUILD_URL . 'build/admin/' . $screen . '.js', $script->src, $screen );
			self::assertSame( $kit['version'], wp_scripts()->registered[ KitAssets::SCRIPT ]->ver, $screen . ': the same script, once' );
			wp_dequeue_script( 'cbuild-admin-' . $screen );
			wp_deregister_script( 'cbuild-admin-' . $screen );
		}
		// A page that loads one screen prints the shared script once, before it.
		self::assertTrue( KitAssets::enqueue( 'settings', CBUILD_PATH, CBUILD_URL ) );
		$page             = new \WP_Scripts();
		$page->registered = wp_scripts()->registered;
		$page->all_deps( array( 'cbuild-admin-settings' ) );
		self::assertLessThan( array_search( 'cbuild-admin-settings', $page->to_do, true ), array_search( KitAssets::SCRIPT, $page->to_do, true ), 'before the screen\'s own' );
		self::assertSame( 1, count( array_keys( $page->to_do, KitAssets::SCRIPT, true ) ), 'printed once' );
	}

	public function test_a_screen_whose_shared_script_was_not_built_loads_nothing(): void {
		wp_deregister_style( KitAssets::STYLE );
		wp_deregister_script( KitAssets::SCRIPT );
		wp_deregister_script( 'cbuild-admin-settings' );
		$dir = get_temp_dir() . 'cbuild-no-kit-' . wp_generate_password( 6, false ) . '/';
		wp_mkdir_p( $dir . 'build/admin' );
		copy( CBUILD_PATH . 'build/admin/settings.asset.php', $dir . 'build/admin/settings.asset.php' );
		try {
			self::assertFalse( KitAssets::enqueue( 'settings', $dir, CBUILD_URL ), 'the screen\'s script runs nothing without it' );
			self::assertArrayNotHasKey( 'cbuild-admin-settings', wp_scripts()->registered );
			self::assertArrayNotHasKey( KitAssets::SCRIPT, wp_scripts()->registered );
			self::assertSame( array(), KitAssets::addresses( 'settings', $dir, CBUILD_URL ) );
			wp_register_script( 'cbuild-loader', 'https://example.com/loader.js', array(), '1', true );
			self::assertFalse( KitAssets::later( 'settings', $dir, CBUILD_URL, 'cbuild-loader' ) );
			self::assertSame( array(), wp_scripts()->registered['cbuild-loader']->deps );
		} finally {
			wp_deregister_script( 'cbuild-loader' );
			unlink( $dir . 'build/admin/settings.asset.php' );
			rmdir( $dir . 'build/admin' );
			rmdir( $dir . 'build' );
			rmdir( $dir );
		}
	}

	public function test_a_screen_with_no_build_or_no_slug_loads_nothing(): void {
		// WordPress's registries outlive a test: start from none of the kit's.
		wp_deregister_style( KitAssets::STYLE );
		wp_deregister_script( 'cbuild-admin-settings' );
		self::assertFalse( KitAssets::enqueue( 'no-such-screen', CBUILD_PATH, CBUILD_URL ) );
		self::assertFalse( KitAssets::enqueue( '../settings', CBUILD_PATH, CBUILD_URL ) );
		self::assertArrayNotHasKey( 'cbuild-admin-no-such-screen', wp_scripts()->registered );
		self::assertArrayNotHasKey( KitAssets::STYLE, wp_styles()->registered );
	}

	// D-621: Part specs' kit is loaded by the product screen's script once its panel is opened, not with the page.
	public function test_a_screen_loaded_later_registers_its_needs_before_the_script_that_loads_it_and_gives_its_address(): void {
		wp_deregister_style( KitAssets::STYLE );
		self::assertFalse( KitAssets::later( 'part-specs-form', CBUILD_PATH, CBUILD_URL, 'cbuild-no-such-loader' ), 'no script to load it' );
		self::assertArrayNotHasKey( KitAssets::STYLE, wp_styles()->registered );

		wp_register_script( 'cbuild-loader', 'https://example.com/loader.js', array( 'jquery' ), '1', true );
		try {
			self::assertFalse( KitAssets::later( 'no-such-screen', CBUILD_PATH, CBUILD_URL, 'cbuild-loader' ) );
			self::assertTrue( KitAssets::later( 'part-specs-form', CBUILD_PATH, CBUILD_URL, 'cbuild-loader' ) );
			$built = require CBUILD_PATH . 'build/admin/part-specs-form.asset.php';
			$kit   = require CBUILD_PATH . 'build/admin/kit.asset.php';
			// S3-31: the loader is left as its page registered it; what the screen needs is a handle of its own,
			// registered with them and enqueued before the loader is.
			self::assertSame( array( 'jquery' ), wp_scripts()->registered['cbuild-loader']->deps, 'the loader as its page registered it' );
			$needs = wp_scripts()->registered['cbuild-admin-part-specs-form-needs'] ?? null;
			self::assertNotNull( $needs, 'a handle of what the screen needs' );
			self::assertFalse( $needs->src, 'with no file' );
			self::assertTrue( wp_script_is( 'cbuild-admin-part-specs-form-needs', 'enqueued' ) );
			$deps = $needs->deps;
			foreach ( array_merge( $kit['dependencies'], $built['dependencies'], array( 'wp-i18n' ) ) as $handle ) {
				self::assertContains( $handle, $deps, 'before the loader, so they are there when it loads the screen: ' . $handle );
			}
			self::assertSame( array_values( array_unique( $deps ) ), $deps, 'each once' );
			wp_enqueue_script( 'cbuild-loader' );
			$order = wp_scripts();
			$order->all_deps( $order->queue );
			self::assertLessThan( array_search( 'cbuild-loader', $order->to_do, true ), array_search( 'wp-i18n', $order->to_do, true ), 'core\'s words need wp-i18n before the loader' );
			$order->to_do = array();
			wp_dequeue_script( 'cbuild-loader' );
			wp_dequeue_script( 'cbuild-admin-part-specs-form-needs' );
			self::assertArrayNotHasKey( 'cbuild-admin-part-specs-form', wp_scripts()->registered, 'the screen\'s own script is not on the page' );
			// D-681: nor the script the screens share, which the loader fetches with it once the panel is opened.
			self::assertNotContains( KitAssets::SCRIPT, $deps );
			self::assertFalse( wp_script_is( KitAssets::SCRIPT, 'enqueued' ), 'none of DataForm until the panel is opened' );
			self::assertSame( CBUILD_URL . 'build/admin/kit.css', wp_styles()->registered[ KitAssets::STYLE ]->src );

			self::assertSame(
				array(
					CBUILD_URL . 'build/admin/kit.js?ver=' . $kit['version'],
					CBUILD_URL . 'build/admin/part-specs-form.js?ver=' . $built['version'],
				),
				KitAssets::addresses( 'part-specs-form', CBUILD_PATH, CBUILD_URL ),
				'the script the screens share, then the screen\'s own, in the order they run'
			);
			self::assertSame( array(), KitAssets::addresses( 'no-such-screen', CBUILD_PATH, CBUILD_URL ) );
		} finally {
			wp_deregister_script( 'cbuild-loader' );
			wp_deregister_script( 'cbuild-admin-part-specs-form-needs' );
		}
	}
}
