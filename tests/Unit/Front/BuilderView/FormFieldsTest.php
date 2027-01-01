<?php
/**
 * A GET form keeps its page's own query, through one helper.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\CompareForm;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S3-16 (the 1.7.0 release audit's SPEC-24, D-1707): the builder's forms and My builds' compare both
 * send by GET, which replaces the action's query with the form's fields, so both carry the page's own query as hidden
 * fields. They must match, so `CompareForm::of()` asks `FormFields::form()`.
 */
final class FormFieldsTest extends TestCase {

	public function test_a_pages_query_becomes_fields_and_its_address_the_action(): void {
		self::assertSame(
			array(
				'http://example.org/',
				array(
					array(
						'name'  => 'page_id',
						'value' => '7',
					),
					array(
						'name'  => 'my-builds',
						'value' => '',
					),
				),
			),
			FormFields::form( 'http://example.org/?page_id=7&my-builds' )
		);
		self::assertSame( array( 'http://example.org/shop/', array() ), FormFields::form( 'http://example.org/shop/' ) );
	}

	public function test_a_fragment_is_no_field_and_a_list_in_the_query_is_left_out(): void {
		self::assertSame(
			array(
				'http://example.org/',
				array(
					array(
						'name'  => 'page_id',
						'value' => '7',
					),
				),
			),
			FormFields::form( 'http://example.org/?tags[]=a&page_id=7#cbuild' ),
			'a fragment is not part of the query, and a list has no one field to carry it'
		);
	}

	public function test_the_compare_form_carries_the_same_fields_as_the_builders_forms(): void {
		foreach ( array( 'http://example.org/?page_id=7&my-builds', 'http://example.org/my-account/my-builds/', 'http://example.org/?tags[]=a&page_id=7#top' ) as $url ) {
			[ $action, $fields ] = FormFields::form( $url );
			self::assertSame(
				array(
					'action' => $action,
					'fields' => array_column( $fields, 'value', 'name' ),
				),
				CompareForm::of( $url ),
				$url
			);
		}
	}

	public function test_the_compare_form_parses_no_address_of_its_own(): void {
		$code = SourceCode::code( 'src/Front/CompareForm.php' );
		self::assertStringNotContainsString( 'parse_', $code );
		self::assertStringContainsString( 'FormFields::form(', $code );
		// Every file of src/, read by SourceCode (the 1.11.0 release audit's ALL-K4-10): a form's fields are read from an
		// address by FormFields alone; the other reads the request's own query. A sign-in's return, read by `SignInReturn`
		// until 1.16.0, is WooCommerce's (D-4282).
		self::assertSame( array( 'Front/BuilderView/FormFields.php', 'Front/KitRedirect.php' ), SourceCode::holding( 'parse_str(' ) );
	}

	public function test_a_steps_form_carries_the_picks_as_they_are_and_last_the_build_in_the_cart_it_replaces(): void {
		$replace = '0f8fad5b-d9cb-469f-a165-70867728950e';
		$link    = new BuildLink( array( 'deck' => 101, 'trucks' => 139 ), replace: $replace );
		$was     = array(
			array(
				'name'  => 'cbuild[_was][deck]',
				'value' => '101',
			),
			array(
				'name'  => 'cbuild[_was][trucks]',
				'value' => '139',
			),
		);
		self::assertSame(
			array(
				...$was,
				array(
					'name'  => 'cbuild[_replace]',
					'value' => $replace,
				),
			),
			FormFields::tail( $link, 'trucks', false, '', array( 'deck', 'trucks', 'wheels' ) )
		);
		self::assertSame( $was, FormFields::tail( new BuildLink( $link->picks ), 'trucks', false, '', array( 'deck', 'trucks', 'wheels' ) ), 'a build that replaces none carries none' );
	}
}
