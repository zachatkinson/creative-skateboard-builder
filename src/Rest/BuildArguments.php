<?php
/**
 * What a request may ask of a build, and how it is refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KeyPattern;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipLimits;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords;
use CreativeBranding\SkateboardBuilder\Words\UnavailableWords;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what a request may ask of a build, as a schema, and words each refusal: the state route's and the build
 * abilities' alike (C-108, D-1127). Two of its refusals are every route's, the graphics' too: `tooMany()`, the words of
 * a wait past a rate limit, and `unavailable()`, the answer `RouteGuard` gives a failure nothing expected. They stay
 * here under the build's name, as D-1127 put them and the API's snapshot reads them (W6-7, D-3922).
 *
 * @since 1.7.0
 */
final class BuildArguments {

	/**
	 * What a slot's key is made of: the domain's pattern, which `schema/kit-slots.json` holds too (COH-8).
	 */
	public const string KEY = KeyPattern::SCHEMA;

	/**
	 * What a locale's name is made of: `fr`, `fr_CA`, `de_DE_formal`.
	 */
	public const string LOCALE = '^[a-z]{2,3}(_[A-Z]{2})?(_[a-z0-9]+)?(?!\n)$';

	/**
	 * A chip's value: a slug, or a size as the shelf names it.
	 */
	public const string CHIP = '^[a-z0-9_%.-]{1,200}(?!\n)$';

	/**
	 * Every argument of the state route, each with its schema.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		return self::build() + self::shelving();
	}

	/**
	 * What a sender over a rate limit is told: the words of every route's 429 and the build abilities' (D-1101).
	 *
	 * @since 1.7.0
	 *
	 * @param int $wait The seconds until they can try again.
	 */
	public static function tooMany( int $wait ): string {
		/* translators: %s: how many seconds until the shopper can try again. */
		return sprintf( _n( 'Too many requests. Try again in %s second.', 'Too many requests. Try again in %s seconds.', $wait, 'creative-skateboard-builder' ), PlainNumber::of( $wait ) );
	}

	/**
	 * The refusal of a slot key the kit does not have, the first named, or null when each is one of its slots or the
	 * kit does not read (which the state service logs). The build abilities refuse it the same way (S3-5, D-1106).
	 *
	 * @since 1.7.0
	 *
	 * @param Kit|null   $kit     The kit, as read.
	 * @param int|string ...$keys The slot keys named.
	 */
	public static function unknownSlot( ?Kit $kit, int|string ...$keys ): ?WP_Error {
		$key = $kit?->slots->unknown( ...array_map( 'strval', $keys ) );
		return null === $key ? null : new WP_Error( 'rest_invalid_param', RefusalWords::problem( Problem::SlotUnknown, $key ), array( 'status' => 400 ) );
	}

	/**
	 * The picks' schema: each slot key to a part's ID, as many as a kit has slots at most. The route and the build
	 * abilities take the same (S3-5, D-1106).
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, mixed>
	 */
	public static function picks(): array {
		return array(
			'type'                 => 'object',
			'maxProperties'        => Slots::MAX,
			'patternProperties'    => array(
				self::KEY => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * What a request asks of the build: the kit, the picks, the step, assembly, the language, a link and the page.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function build(): array {
		$picks = self::picks();
		return array(
			'id'       => array(
				'description' => BuildFieldWords::kit(),
				'type'        => 'integer',
				'minimum'     => 1,
				'required'    => true,
			),
			'picks'    => array( 'description' => BuildFieldWords::picks() ) + $picks,
			'previous' => array( 'description' => __( 'The picks as they were before the last change, for the change list.', 'creative-skateboard-builder' ) ) + $picks,
			'step'     => array(
				'description' => __( 'The key of the slot whose options are listed.', 'creative-skateboard-builder' ),
				'type'        => 'string',
				'pattern'     => self::KEY,
			),
			'assembly' => array(
				'description' => BuildFieldWords::assembly(),
				'type'        => 'boolean',
			),
			'locale'   => array(
				'description' => __( 'The language to answer in, when the site has it installed.', 'creative-skateboard-builder' ),
				'type'        => 'string',
				'pattern'     => self::LOCALE,
			),
			'cbuild'   => array(
				'description'   => __( 'A build link, as a page\'s address holds it. It takes the place of picks, previous, step and assembly, and the answer gains the view the page would show.', 'creative-skateboard-builder' ),
				'type'          => 'object',
				'maxProperties' => 64,
			),
			'page'     => array(
				'description' => __( 'The ID of the post the builder is on, for the view\'s links. A post that holds no builder for the kit is not used.', 'creative-skateboard-builder' ),
				'type'        => 'integer',
				'minimum'     => 1,
			),
		);
	}

	/**
	 * What a request asks of the step's shelf: its width, chips, search, sort and page.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function shelving(): array {
		return array(
			'width' => array(
				'description' => __( 'The deck width the shelf lists, as its widths name one: 8.25in.', 'creative-skateboard-builder' ),
				'type'        => 'string',
				'pattern'     => SizeName::PATTERN,
			),
			'chips' => array(
				'description'          => __( 'The chips chosen: each group\'s name to the values chosen in it.', 'creative-skateboard-builder' ),
				'type'                 => 'object',
				'maxProperties'        => ChipLimits::GROUPS,
				'patternProperties'    => array(
					self::KEY => array(
						'type'     => 'array',
						'maxItems' => ChipLimits::VALUES,
						'items'    => array(
							'type'    => 'string',
							'pattern' => self::CHIP,
						),
					),
				),
				'additionalProperties' => false,
			),
			'q'     => array(
				'description' => __( 'What the shopper searched the step for.', 'creative-skateboard-builder' ),
				'type'        => 'string',
				'maxLength'   => ShelfQuery::QUERY,
			),
			'sort'  => array(
				'description' => __( 'The order the shelf lists the step in.', 'creative-skateboard-builder' ),
				'type'        => 'string',
				'enum'        => ShelfSort::values(),
			),
			'from'  => array(
				'description' => __( 'Where the shelf\'s page starts, as the last answer\'s more said.', 'creative-skateboard-builder' ),
				'type'        => 'integer',
				'minimum'     => 0,
				'maximum'     => Shelf::MOST,
			),
		);
	}

	/**
	 * The refusal of a kit that is not there, or that a visitor may not see: the same words for both.
	 *
	 * @since 1.7.0
	 */
	public static function noKit(): WP_Error {
		return new WP_Error( CartRefusal::KitNotFound->value, __( 'There is no such kit.', 'creative-skateboard-builder' ), array( 'status' => 404 ) );
	}

	/**
	 * The refusal of a build the shop's currency settings cannot price (`InvalidMoney`).
	 *
	 * @since 1.7.0
	 */
	public static function noPrice(): WP_Error {
		return new WP_Error( CartRefusal::NoPrice->value, __( 'This build cannot be priced in the shop\'s currency settings.', 'creative-skateboard-builder' ), array( 'status' => 500 ) );
	}

	/**
	 * The answer to a failure nothing expected, which says nothing of the failure, on every route `RouteGuard` guards
	 * (S12-9, D-1120).
	 *
	 * @since 1.7.0
	 */
	public static function unavailable(): WP_Error {
		return new WP_Error( UnavailableCode::CODE, UnavailableWords::said(), array( 'status' => 500 ) );
	}
}
