<?php
/**
 * An amount, as the answer carries it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Service\ShopDecimals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes an amount as the shop does, beside the amount itself, for the answer (S3-8).
 *
 * @since 1.7.0
 */
final class Amounts {
	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Money $money    Writes an amount as the shop does.
	 * @param int   $decimals How many decimals the minor unit is.
	 */
	public function __construct( private Money $money, public int $decimals ) {}

	/**
	 * Amounts in the shop's own decimals, as its money gives them (C-64, D-1352): the one way the front reads them.
	 *
	 * @since 1.7.0
	 *
	 * @param Money $money Writes an amount as the shop does.
	 */
	public static function shops( Money $money ): self {
		return new self( $money, ShopDecimals::of( $money ) );
	}

	/**
	 * An amount and its text.
	 *
	 * @since 1.7.0
	 *
	 * @param int $amount Whole minor units.
	 * @return array{amount: int, text: string}
	 */
	public function of( int $amount ): array {
		return array(
			'amount' => $amount,
			'text'   => $this->text( $amount ),
		);
	}

	/**
	 * An amount as the shop writes it.
	 *
	 * @since 1.7.0
	 *
	 * @param int $amount Whole minor units.
	 */
	public function text( int $amount ): string {
		return $this->money->text( $amount, $this->decimals );
	}
}
