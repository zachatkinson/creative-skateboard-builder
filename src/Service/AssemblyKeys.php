<?php
/**
 * The names of a kit's assembly fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The four fields of a kit's assembly document, and of the shop's assembly settings for a new kit, by the names
 * both editors read them under and the Build tab and the Settings tab draw them by, which `Service\AssemblyFields` and
 * `Admin\BuildTab\AssemblyFields` each wrote (the whole-codebase audit's W1-7, D-3899). A class of its own, as
 * `Service\AssemblyFields` is 1.7.0's and takes no new constant (D-1351).
 *
 * @since 1.13.0
 */
final class AssemblyKeys {

	/**
	 * Whether a build starts with assembly chosen.
	 *
	 * @since 1.13.0
	 */
	public const string DEFAULT_ON = 'default_on';

	/**
	 * The fee.
	 *
	 * @since 1.13.0
	 */
	public const string FEE = 'fee';

	/**
	 * The assembly time, in words.
	 *
	 * @since 1.13.0
	 */
	public const string LEAD_TIME = 'lead_time';

	/**
	 * The returns notice.
	 *
	 * @since 1.13.0
	 */
	public const string RETURNS_NOTICE = 'returns_notice';

	/**
	 * The four, in the order the cards show them.
	 *
	 * @since 1.13.0
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array( self::DEFAULT_ON, self::FEE, self::LEAD_TIME, self::RETURNS_NOTICE );
	}
}
