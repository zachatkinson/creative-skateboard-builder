<?php
/**
 * WooCommerce > Builder > Overview.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\LastRun;
use CreativeBranding\SkateboardBuilder\Admin\Overview\HealthRows;
use CreativeBranding\SkateboardBuilder\Admin\Overview\Links;
use CreativeBranding\SkateboardBuilder\Admin\Overview\SetupRows;
use CreativeBranding\SkateboardBuilder\Admin\Overview\Tiles;
use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupStep;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065): the page's first tab and its own address, what needs the shop and how the builder stands. "Set up the
 * builder", ticked from the shop's state, until each step is done or the shop hides it (D-4072); four tiles; the
 * graphics to approve, the oldest first; and the plugin's Site Health results. Server markup with no script, so it
 * costs the admin's budget nothing and works without JavaScript; hiding the list is a form posted with its nonce.
 *
 * @since 1.14.0
 */
final class OverviewScreen {

	/**
	 * The form's nonce action.
	 *
	 * @since 1.14.0
	 */
	public const string NONCE = 'cbuild_setup';

	/**
	 * The most graphics to approve the table lists; the Orders list's view lists every one.
	 *
	 * @since 1.14.0
	 */
	public const int SHOWN = 20;

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 *
	 * @since 1.14.0
	 */
	public const string STYLE = 'cbuild-overview';

	/**
	 * Its stylesheet in assets/src/inline/.
	 */
	private const string SHEET = 'admin-overview.css';

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param SetupState        $setup    How far the shop has set the builder up.
	 * @param GraphicsToApprove $approve  The orders with a graphic to approve.
	 * @param CheckRuns         $runs     The Catalogue check's last run.
	 * @param Kits              $kits     The kits.
	 * @param ShopStanding      $standing The decks that take a graphic, and the kits that differ from the shop.
	 */
	public function __construct( private SetupState $setup, private GraphicsToApprove $approve, private CheckRuns $runs, private Kits $kits, private ShopStanding $standing ) {}

	/**
	 * The tab's address.
	 *
	 * @since 1.14.0
	 */
	public static function url(): string {
		return BuilderPage::url( BuilderTabs::OVERVIEW );
	}

	/**
	 * Style the tab. Enqueued after the header's styles, which it names no dependency on, so its rules print with what
	 * the screen itself enqueues (D-450).
	 *
	 * @since 1.14.0
	 */
	public function styles(): void {
		InlineStyles::add( self::STYLE, array(), self::SHEET );
	}

	/**
	 * Hide the setup list, or show it again, when its form was sent by someone who may manage the shop, and come back.
	 *
	 * @since 1.14.0
	 *
	 * @return string|null The address to go to, or null where nothing was sent.
	 */
	public function handle(): ?string {
		$action = PostedAction::of( self::NONCE );
		if ( 'hide' === $action || 'show' === $action ) {
			$this->setup->hide( 'hide' === $action );
		}
		return null === $action ? null : self::url();
	}

	/**
	 * Draw the tab.
	 *
	 * @since 1.14.0
	 */
	public function render(): void {
		if ( ! StaffCapability::held() ) {
			return;
		}
		$facts   = $this->setup->facts();
		$hidden  = $this->setup->hidden();
		$tabs    = BuilderHooks::tabs( BuilderTabs::OVERVIEW );
		$steps   = SetupRows::of( $facts );
		$done    = SetupRows::count( $facts );
		$shows   = SetupStep::shows( $facts, $hidden );
		$left    = $hidden && SetupStep::shows( $facts, false );
		$waiting = array_map(
			static fn( array $order ): array => array(
				'number' => $order['number'],
				'edit'   => $order['edit'],
				'decks'  => ListWords::joined( $order['decks'] ),
				'placed' => null === $order['placed'] ? '' : SiteTime::said( $order['placed'] )[0],
			),
			$this->approve->orders( self::SHOWN )
		);
		// Counted once the list is read, as reading it clears a flag no line bears out: the tile and the table agree on
		// the load that cleared it (the 1.14.0 diff audit's A-9).
		$count = $this->approve->count();
		$more  = $count > count( $waiting ) ? sprintf(
			/* translators: %s: how many orders have a graphic to approve, such as 24. */
			_n( 'See the %s order in the Orders list', 'See all %s orders in the Orders list', $count, 'creative-skateboard-builder' ),
			PlainNumber::of( $count )
		) : '';
		$orders = Links::ordersUrl();
		$tiles  = Tiles::of( $count, $this->checked(), count( $this->kits->ids() ), count( $this->standing->differing() ), $this->standing->decks() );
		// Site Health's results and its page are for who may view Site Health alone, as WordPress grants it (D-4144).
		$health = current_user_can( 'view_site_health_checks' ) ? HealthRows::of() : null;
		$nonce  = self::NONCE;
		$back   = self::url();
		$add    = Links::newProductUrl();
		include CBUILD_PATH . 'templates/admin/overview.php';
	}

	/**
	 * The Catalogue check's last run, as the tile says it, or null where it has not run.
	 *
	 * @return array{fixes: int, ran: \DateTimeImmutable|null, stale: bool}|null
	 */
	private function checked(): ?array {
		$last = ( new LastRun( $this->runs ) )->recalled();
		return null === $last ? null : array(
			'fixes' => count( Findings::of( $last['found'] )->fixes ),
			'ran'   => $last['ran'],
			'stale' => $last['stale'],
		);
	}
}
