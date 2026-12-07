<?php
/**
 * What the Settings tab sent, read as text.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\Controls;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Submission;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the mapping's lines, the sources' order and the terms, each unslashed and cleaned, and anything
 * else sent in their place read as nothing.
 */
final class SubmissionTest extends TestCase {

	protected function tearDown(): void {
		unset( $_POST[ Controls::MAPPING ], $_POST[ Controls::ORDER ], $_POST[ Controls::TERMS ] );
	}

	public function test_nothing_sent_is_no_line_no_order_and_no_terms(): void {
		self::assertSame(
			array(
				'lines' => array(),
				'order' => array(),
				'terms' => null,
			),
			Submission::sent()
		);
		$_POST[ Controls::MAPPING ] = 'a line';
		$_POST[ Controls::ORDER ]   = 'field';
		$_POST[ Controls::TERMS ]   = 'fee';
		self::assertSame(
			array(
				'lines' => array(),
				'order' => array(),
				'terms' => null,
			),
			Submission::sent(),
			'a field sent as text where a list belongs'
		);
	}

	public function test_each_line_is_its_three_fields_unslashed_and_cleaned_in_order(): void {
		$_POST[ Controls::MAPPING ] = array(
			5 => array(
				'attribute' => 'pa_tom\\\'s <b>width</b>',
				'spec'      => 'deck_width',
				'unit'      => array( 'in' ),
			),
			6 => 'not a line',
		);
		self::assertSame(
			array(
				array(
					'attribute' => 'pa_tom\'s width',
					'spec'      => 'deck_width',
					'unit'      => '',
				),
				array(
					'attribute' => '',
					'spec'      => '',
					'unit'      => '',
				),
			),
			Submission::sent()['lines']
		);
	}

	public function test_each_place_in_the_order_is_a_source_key_by_itself_or_in_its_row(): void {
		$_POST[ Controls::ORDER ] = array(
			'Field',
			array( 'source' => 'TABLE' ),
			array( 'other' => 'field' ),
			3,
		);
		self::assertSame( array( 'field', 'table', '', '' ), Submission::sent()['order'] );
	}

	public function test_each_term_is_read_in_its_cards_order_and_the_returns_notice_keeps_its_lines(): void {
		$_POST[ Controls::TERMS ] = array(
			'fee'            => ' 5\\\'0 ',
			'returns_notice' => "Within 30 days.\nUnworn <i>only</i>.",
			'lead_time'      => "Two\ndays",
			'rate'           => array( '60' ),
			'unknown'        => 'kept out',
		);
		self::assertSame(
			array(
				'discount'       => '',
				'coupons'        => '',
				'recommended'    => '',
				'default_on'     => '',
				'fee'            => '5\'0',
				'lead_time'      => 'Two days',
				'returns_notice' => "Within 30 days.\nUnworn only.",
				'rate'           => '',
				'header'         => '',
			),
			Submission::sent()['terms']
		);
	}
}
