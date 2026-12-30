<?php
/**
 * The deck step's view with the sizing chart, for the tests that read what it offers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One view for `ChartRoute`'s unit test and `ChartAhead`'s integration test (#434, D-4231).
 */
final class ChartViews {

	/**
	 * The address of the deck step with the chart open, as the server writes it.
	 */
	public const string OPEN = 'https://shop.example/build/?cbuild%5Bstep%5D=deck&page_id=9&cbuild%5B_fit%5D=open';

	/**
	 * The deck step's view, the chart offered closed or open.
	 *
	 * @param mixed $shown Whether its ask is shown.
	 * @param mixed $open  Whether the chart is open.
	 * @param mixed $url   The ask's address.
	 * @return array<string, mixed>
	 */
	public static function view( mixed $shown = true, mixed $open = false, mixed $url = self::OPEN ): array {
		return array(
			'step' => array(
				'shelf' => array(
					'width' => array(
						'guide' => array(
							'open' => $open,
							'ask'  => array(
								'shown' => $shown,
								'url'   => $url,
							),
						),
					),
				),
			),
		);
	}
}
