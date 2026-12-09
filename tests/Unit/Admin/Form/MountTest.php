<?php
/**
 * Where the admin's script mounts a form or a table: the description it reads, and the summary of what the server
 * refused, which the page shows before the script runs.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitWords;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Admin\Form\MountShell;
use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Admin\Form\TableExtras;
use CreativeBranding\SkateboardBuilder\Admin\Form\TableMount;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140). AdminFormMountTest reads the same markup in wp-env, with WordPress's own notice.
 */
#[CoversClass( Mount::class )]
#[CoversClass( MountShell::class )]
#[CoversClass( TableMount::class )]
#[CoversClass( TableExtras::class )]
#[CoversClass( Form::class )]
final class MountTest extends TestCase {

	public function test_a_form_with_nothing_refused_is_its_description_and_the_servers_markup_after(): void {
		$form = Form::of( 'cbuild-terms', array( Field::of( 'a', 'a', 'A <b> & c/d', 'text' ) ), array() );
		self::assertSame(
			'<div class="cbuild-form" data-cbuild-form="cbuild-terms"><script type="application/json" class="cbuild-form__description">'
				. json_encode( $form->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES )
				. '</script><div class="cbuild-form__server">',
			Mount::open( $form )
		);
		self::assertStringContainsString( '"label":"A \\u003Cb\\u003E \\u0026 c/d"', Mount::open( $form ), 'nothing in it closes the script, and an address keeps its slashes' );
		self::assertStringNotContainsString( '"kit":', Mount::open( $form ), 'no list, so none of the lists\' words' );
		self::assertSame( '</div></div>', Mount::close() );
	}

	public function test_a_form_with_a_list_carries_the_lists_words(): void {
		$form = Form::of( 'cbuild-guide', array( Field::rows( 'guide', 'g', 'Guide', array( Field::of( 'size', '[size]', 'Size', 'text' ) ), 3 ) ), array() );
		self::assertTrue( $form->hasList() );
		self::assertStringContainsString( '"kit":' . json_encode( KitWords::list(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ), Mount::open( $form ) );
		self::assertFalse( Form::of( 'cbuild-terms', array( Field::of( 'a', 'a', 'A', 'text' ), Field::of( 'b', 'b', 'B', 'text' ) ), array() )->hasList(), 'no field is a list' );
		self::assertTrue( Form::of( 'cbuild-guide', array( Field::of( 'a', 'a', 'A', 'text' ), Field::rows( 'guide', 'g', 'Guide', array( Field::of( 'size', '[size]', 'Size', 'text' ) ), 3 ) ), array() )->hasList(), 'one field after another is a list' );
	}

	public function test_what_the_server_refused_is_summed_up_with_a_link_to_each_field(): void {
		$form = Form::of(
			'cbuild-terms',
			array(
				Field::of( 'discount', 'd', 'Build discount', 'text' )->at( 'cbuild-terms-discount' ),
				Field::of( 'rate', 'r', 'Requests a minute', 'integer' ),
			),
			array()
		)->failed( Errors::none()->with( 'discount', 'Too <much>.' )->with( 'rate', 'Too few.' ) );
		self::assertStringContainsString(
			'data-cbuild-form="cbuild-terms"><div class="notice notice-error inline cbuild-form__summary" tabindex="-1"><p>2 fields need a change before the form can be saved.</p><ul>'
				. '<li><a href="#cbuild-terms-discount" data-cbuild-field="discount">Build discount: Too &lt;much&gt;.</a></li>'
				. '<li><a href="#cbuild-form-cbuild-terms-rate" data-cbuild-field="rate">Requests a minute: Too few.</a></li>'
				. '</ul></div><script type="application/json"',
			Mount::open( $form )
		);
		$one = Form::of( 'cbuild-terms', array( Field::of( 'rate', 'r', 'Requests a minute', 'integer' ) ), array() )->failed( Errors::none()->with( 'rate', 'Too few.' ) );
		self::assertStringContainsString( '<p>1 field needs a change before the form can be saved.</p>', Mount::open( $one ) );
		self::assertStringContainsString( ' tabindex="-1" hidden><p>', Mount::open( $one->listedByHost() ), 'hidden where the page lists them itself' );
	}

	public function test_a_description_that_cannot_be_written_is_an_empty_one(): void {
		self::assertSame(
			'<div class="cbuild-x" data-cbuild-x="a&quot;b"><b>Before</b><script type="application/json" class="cbuild-x__description">{}</script><div class="cbuild-x__server">',
			MountShell::open( 'cbuild-x', 'a"b', array( 'label' => "Deck \xC3\x28" ), '<b>Before</b>' )
		);
	}

	public function test_a_table_mounts_as_a_form_does_and_its_extras_mount_the_table_with_them(): void {
		$table = Table::of( 'cbuild-x', 'X', array( 'a' => 'A' ) );
		self::assertSame( MountShell::open( 'cbuild-table', 'cbuild-x', $table->toArray(), '' ), TableMount::open( $table ) );
		self::assertStringStartsWith( '<div class="cbuild-table" data-cbuild-table="cbuild-x"><script', TableMount::open( $table ) );
		$extras = TableExtras::of( $table );
		self::assertSame( MountShell::open( 'cbuild-table', 'cbuild-x', $extras->toArray(), '' ), $extras->open() );
	}

	public function test_the_previous_releases_calls_for_the_lists_words_say_the_kits(): void {
		self::assertSame( KitWords::list(), Mount::words() );
		self::assertSame( KitWords::menu(), Mount::menu() );
	}
}
