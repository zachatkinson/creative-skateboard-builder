<?php
/**
 * Which wheels a mixed pack may list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule the Part specs panel and the specs import hold "Wheels in this pack" to (M18, L2-3, D-1901): the wheels
 * asked for, in order and each once, where each is a published wheel part and not the pack itself, four at most. A
 * refused wheel is named with its reason, a code, and takes no place of the four.
 *
 * @since 1.8.0
 */
final class PackWheels {

	/**
	 * Why a wheel is not listed: it is no published product a kit's wheels slot takes, it is the pack itself, or the
	 * pack already lists four.
	 *
	 * @since 1.8.0
	 */
	public const string NOT_WHEEL = 'pack_not_wheel';
	public const string ITSELF    = 'pack_itself';
	public const string TOO_MANY  = 'pack_too_many';

	/**
	 * The most wheels a pack lists: a set of four, as `Support\PackMeta::MOST` stores at most (a unit test holds the
	 * two together; the layers keep Service and Support apart).
	 *
	 * @since 1.8.0
	 */
	public const int MOST = 4;

	/**
	 * The wheels a pack keeps of those asked, and why each other one is refused.
	 *
	 * @since 1.8.0
	 *
	 * @param list<int> $asked  The wheels asked for, in order.
	 * @param int       $pack   The pack's own product ID.
	 * @param list<int> $wheels Those of the asked that are published wheel parts.
	 * @return array{wheels: list<int>, refused: list<array{part: int, code: string}>}
	 */
	public static function kept( array $asked, int $pack, array $wheels ): array {
		$kept    = array();
		$refused = array();
		foreach ( array_unique( $asked ) as $part ) {
			$code = match ( true ) {
				$pack === $part                       => self::ITSELF,
				! in_array( $part, $wheels, true )    => self::NOT_WHEEL,
				count( $kept ) >= self::MOST          => self::TOO_MANY,
				default                               => '',
			};
			if ( '' === $code ) {
				$kept[] = $part;
				continue;
			}
			$refused[] = array(
				'part' => $part,
				'code' => $code,
			);
		}
		return array(
			'wheels'  => $kept,
			'refused' => $refused,
		);
	}
}
