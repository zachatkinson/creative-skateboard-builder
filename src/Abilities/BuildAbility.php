<?php
/**
 * What the two build abilities share.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Abilities;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Rest\BuildFieldWords;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\UserRateLimit;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An ability that answers about a build of a kit: it takes a kit and its picks, asks the service the state route
 * asks, and gives a part of the same answer, written by the same class. So an ability and the route cannot
 * disagree, which `BuildAbilitiesTest` holds them to.
 *
 * Each is read-only and open to whoever may run an ability, as the route is open to whoever asks: it says of a kit
 * only what the kit's page says, and a kit a visitor may not see is answered as one that is not there.
 *
 * @since 0.4.0
 */
abstract class BuildAbility implements Hookable {

	/**
	 * Builds the rate limit each call is counted under, or null to count none.
	 *
	 * @var (Closure(): UserRateLimit)|null
	 */
	private ?Closure $limit = null;

	/**
	 * Builds the plugin's log, for a failure the ability did not expect, or null where the container gave none.
	 *
	 * @var (Closure(): Logger)|null
	 */
	private ?Closure $logger = null;

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Closure(): Kits        $kits   The shop's kits.
	 * @param Closure(): BuildState  $state  Works a build's state out.
	 * @param Closure(): StateAnswer $writer Writes it down.
	 * @param Closure(): Cart        $cart   The cart, for the shopper it knows.
	 */
	final public function __construct( private Closure $kits, private Closure $state, private Closure $writer, private Closure $cart ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 0.4.0
	 */
	final public function register(): void {
		add_action( 'wp_abilities_api_init', array( $this, 'ability' ), 10, 0 );
	}

	/**
	 * Count each call for its user under the shop's Rate limit, as the state route counts each address (D-1101); a
	 * user who may manage the shop is not counted. Set by the container; an ability built without it counts nothing
	 * (D-208).
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): UserRateLimit $limit Builds the rate limit when an ability runs.
	 */
	final public function withLimit( Closure $limit ): static {
		$this->limit = $limit;
		return $this;
	}

	/**
	 * Log a failure the ability did not expect, which it answers `cbuild_unavailable` (the 1.14.0 rotation read's
	 * ROT-A-301). Set by the container; an ability built without it answers so and logs nothing (D-208).
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(): Logger $logger Builds the plugin's log where something failed.
	 */
	final public function withLogger( Closure $logger ): static {
		$this->logger = $logger;
		return $this;
	}

	/**
	 * Register the ability.
	 *
	 * @since 0.4.0
	 */
	abstract public function ability(): void;

	/**
	 * What every ability of the kind is registered with, beside its name, its words and its output.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, mixed>
	 */
	final protected function common(): array {
		return array(
			'category'            => AbilityCategory::NAME,
			// Whoever is signed in. WordPress's run route asks nothing but this (WordPress 7.1.4,
			// wp-includes/rest-api/endpoints/class-wp-rest-abilities-v1-run-controller.php:143), and the answer
			// is the state route's, which is counted for each address: open, this would be that route uncounted.
			'permission_callback' => 'is_user_logged_in',
			'execute_callback'    => AbilityGuard::around( array( $this, 'run' ), $this->logger ),
			'input_schema'        => self::inputSchema(),
			'meta'                => array(
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
				'show_in_rest' => true,
			),
		);
	}

	/**
	 * What an ability takes: the kit, its picks, and whether the shop assembles the build.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, mixed>
	 */
	final public static function inputSchema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'kit'      => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => BuildFieldWords::kit(),
				),
				'picks'    => array( 'description' => BuildFieldWords::picks() ) + BuildArguments::picks(),
				'assembly' => array(
					'type'        => 'boolean',
					'description' => BuildFieldWords::assembly(),
				),
			),
			'required'             => array( 'kit' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * The state route's answer for what was asked, or why there is none.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $input What the ability was given.
	 * @return array<string, mixed>|WP_Error
	 */
	final protected function answer( mixed $input ): array|WP_Error {
		$wait = null === $this->limit || StaffCapability::held() ? 0 : ( $this->limit )()->wait( get_current_user_id() );
		if ( $wait > 0 ) {
			return new WP_Error( 'rest_too_many_requests', BuildArguments::tooMany( $wait ), array( 'status' => 429 ) );
		}
		$input   = Cast::map( $input );
		$id      = Cast::int( $input['kit'] ?? 0 );
		$missing = BuildArguments::noKit();
		if ( ! ( $this->kits )()->isPublic( $id ) ) {
			return $missing;
		}
		// A slot the kit does not have is refused as the state route refuses it (S3-5, D-1106).
		$picks   = Cast::map( $input['picks'] ?? array() );
		$refused = BuildArguments::unknownSlot( ( $this->kits )()->kit( $id ), ...array_keys( $picks ) );
		if ( null !== $refused ) {
			return $refused;
		}
		// The prices are for whoever asks, as the state route's are (D-135, D-137).
		( $this->cart )()->shopper();
		try {
			$state = ( $this->state )()->of( $id, $picks, null, null, isset( $input['assembly'] ) ? Cast::bool( $input['assembly'] ) : null );
		} catch ( InvalidMoney ) {
			return BuildArguments::noPrice();
		}
		return null === $state ? $missing : ( $this->writer )()->of( $state );
	}

	/**
	 * Run the ability.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $input What the ability was given.
	 * @return array<string, mixed>|WP_Error
	 */
	abstract public function run( mixed $input = null ): array|WP_Error;

	/**
	 * A rule's finding, as the state route's answer carries one.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, mixed>
	 */
	final protected static function message(): array {
		$text = array( 'type' => 'string' );
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'rule'     => $text,
				'code'     => $text,
				'severity' => array(
					'type' => 'string',
					// The domain's severities, read from it, so a new one is in the schema the answer is held to (W6-3, D-3920).
					'enum' => array_map( static fn( Severity $severity ): string => $severity->value, Severity::cases() ),
				),
				'text'     => $text,
				// From 1.0.0: the finding as a card says it before the pick, or empty (spec: Risers, before the pick).
				'short'    => $text,
			),
			'required'             => array( 'rule', 'code', 'severity', 'text', 'short' ),
			'additionalProperties' => false,
		);
	}
}
