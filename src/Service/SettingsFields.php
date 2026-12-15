<?php
/**
 * The fields of the shop's terms on the Settings tab.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The names the Settings tab sends the shop's terms under, which the editor reads, the terms describe, the cards hold
 * and Site Health lists: each wrote them (the 1.11.0 release audit's D-8, D-3563). In the service layer, as the editor
 * may read nothing of the admin's, and a class of its own, as the previous release ships each reader
 * (docs/STANDARDS.md: Members across an update). The graphics' are `PrintSettings`' keys.
 *
 * @since 1.11.0
 */
final class SettingsFields {

	/**
	 * The build discount, a percentage.
	 *
	 * @since 1.11.0
	 */
	public const string DISCOUNT = 'discount';

	/**
	 * Where a fixed product discount coupon comes off.
	 *
	 * @since 1.11.0
	 */
	public const string COUPONS = 'coupons';

	/**
	 * The order a step lists its parts in.
	 *
	 * @since 1.11.0
	 */
	public const string RECOMMENDED = 'recommended';

	/**
	 * How many requests a minute one address may send.
	 *
	 * @since 1.11.0
	 */
	public const string RATE = 'rate';

	/**
	 * The trusted proxy header.
	 *
	 * @since 1.11.0
	 */
	public const string HEADER = 'header';
}
