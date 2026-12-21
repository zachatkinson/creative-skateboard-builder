<?php
/**
 * The ability that prices a build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Abilities;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `creative-skateboard-builder/price-build`: what a build of a kit costs. The state route's `total`, from the
 * route's own service: a line per part, the build discount, the assembly fee and the sum.
 *
 * @since 0.4.0
 */
final class PriceBuildAbility extends BuildAbility {

	/**
	 * The ability's name.
	 *
	 * @since 0.4.0
	 */
	public const string NAME = 'creative-skateboard-builder/price-build';

	/**
	 * Register the ability.
	 *
	 * @since 0.4.0
	 */
	public function ability(): void {
		wp_register_ability(
			self::NAME,
			array(
				'label'         => __( 'Price a build', 'creative-skateboard-builder' ),
				'description'   => __( 'Gives what a build of a kit costs: a line for each part with its quantity and price, what the build discount takes off, the assembly fee and the total. Each amount comes in whole minor units and as the shop writes its prices. The total counts the picks; the estimate prices the board with each slot that has no pick filled by its recommendation, while one fills a slot.', 'creative-skateboard-builder' ),
				'output_schema' => self::outputSchema(),
			) + $this->common()
		);
	}

	/**
	 * What the ability answers with.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, mixed>
	 */
	public static function outputSchema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'kit'   => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'total' => self::total(),
			),
			'required'             => array( 'kit', 'total' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * The total's schema: each line, the parts, the discount, assembly and its fee, the total and the estimate.
	 *
	 * @return array<string, mixed>
	 */
	private static function total(): array {
		$text  = array( 'type' => 'string' );
		$money = array(
			'type'                 => 'object',
			'properties'           => array(
				'amount' => array( 'type' => 'integer' ),
				'text'   => $text,
			),
			'required'             => array( 'amount', 'text' ),
			'additionalProperties' => false,
		);
		$id    = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		return array(
			'type'                 => 'object',
			'description'          => __( 'What the build costs.', 'creative-skateboard-builder' ),
			'properties'           => array(
				'lines'    => array(
					'type'        => 'array',
					'description' => __( 'A line for each part, in step order.', 'creative-skateboard-builder' ),
					'items'       => array(
						'type'                 => 'object',
						'properties'           => array(
							'slot'     => $text,
							'part'     => $id,
							'name'     => $text,
							'quantity' => $id,
							'price'    => $money,
							'charged'  => $money,
							'total'    => $money,
						),
						'required'             => array( 'slot', 'part', 'name', 'quantity', 'price', 'charged', 'total' ),
						'additionalProperties' => false,
					),
				),
				'parts'    => array( 'description' => __( 'The parts together, after the build discount.', 'creative-skateboard-builder' ) ) + $money,
				'saved'    => array( 'description' => __( 'What the build discount takes off.', 'creative-skateboard-builder' ) ) + $money,
				'assembly' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether the shop assembles the build.', 'creative-skateboard-builder' ),
				),
				'fee'      => array( 'description' => __( 'The assembly fee.', 'creative-skateboard-builder' ) ) + $money,
				'total'    => array( 'description' => __( 'The parts and the fee.', 'creative-skateboard-builder' ) ) + $money,
				'estimate' => array(
					'type'        => array( 'object', 'null' ),
					'description' => __( 'The board with each recommendation in it, priced as the total is, or null when no recommendation fills a slot or the board cannot be finished.', 'creative-skateboard-builder' ),
				) + array_diff_key( $money, array( 'type' => true ) ),
			),
			'required'             => array( 'lines', 'parts', 'saved', 'assembly', 'fee', 'total', 'estimate' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Price the build.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $input The kit and its picks.
	 * @return array<string, mixed>|WP_Error
	 */
	public function run( mixed $input = null ): array|WP_Error {
		$answer = $this->answer( $input );
		return $answer instanceof WP_Error ? $answer : array_intersect_key( $answer, array_flip( Cast::strings( self::outputSchema()['required'] ) ) );
	}
}
