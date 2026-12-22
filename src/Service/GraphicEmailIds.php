<?php
/**
 * The graphic's three emails' IDs.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of the graphic's emails is a `WC_Email` under its ID, which WooCommerce keeps its settings by and, from 1.13.0,
 * the emails' settings screen lists it by (#385). The emails and their words each wrote the IDs (the 1.13.0 release
 * audit's SRV-12). In Service, as the Words layer reads it and nothing of `Order`'s or `Support`'s; a class of its own,
 * as no class the previous release shipped takes a new constant (D-1351).
 *
 * @since 1.13.0
 */
final class GraphicEmailIds {

	/**
	 * The shopper's email once staff approve the graphic.
	 *
	 * @since 1.13.0
	 */
	public const string APPROVED = 'cbuild_graphic_approved';

	/**
	 * The shopper's email once staff refuse it.
	 *
	 * @since 1.13.0
	 */
	public const string REFUSED = 'cbuild_graphic_refused';

	/**
	 * The shop's email of an order's graphics waiting for a decision.
	 *
	 * @since 1.13.0
	 */
	public const string WAITING = 'cbuild_graphic_waiting';
}
