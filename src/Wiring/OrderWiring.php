<?php
/**
 * The order's factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox;
use CreativeBranding\SkateboardBuilder\Order\GraphicEmailHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicLineSaid;
use CreativeBranding\SkateboardBuilder\Order\GraphicMail;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewView;
use CreativeBranding\SkateboardBuilder\Order\PrintFileHooks;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\MailImages;
use CreativeBranding\SkateboardBuilder\Port\PrintJobs;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintsOwed;
use CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks;
use CreativeBranding\SkateboardBuilder\Service\GraphicRelease;
use CreativeBranding\SkateboardBuilder\Service\GraphicTaken;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Order\BuildBox;
use CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks;
use CreativeBranding\SkateboardBuilder\Order\OrderHooks;
use CreativeBranding\SkateboardBuilder\Order\OrdersList;
use CreativeBranding\SkateboardBuilder\Order\TicketPage;
use CreativeBranding\SkateboardBuilder\Order\WorkshopHooks;
use CreativeBranding\SkateboardBuilder\Order\WorkshopView;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\OrderBuilds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the order's hooks, each one's services made when an order, its screen or its email asks for them.
 *
 * @since 1.7.0
 */
final class OrderWiring {

	/**
	 * The order's services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			OrderHooks::class           => static fn( Container $c ): object => new OrderHooks( $c->lazy( OrderBuilds::class ), $c->lazy( Kits::class ) ),
			WorkshopHooks::class        => static fn( Container $c ): object => new WorkshopHooks( $c->lazy( BuildBox::class ), $c->lazy( TicketPage::class ), $c->lazy( OrdersList::class ) ),
			GraphicOrderHooks::class    => static fn( Container $c ): object => new GraphicOrderHooks( $c->lazy( GraphicTaken::class ), $c->lazy( GraphicRelease::class ) ),
			GraphicReviewView::class    => static fn( Container $c ): object => new GraphicReviewView( $c->lazy( GraphicReviews::class ), $c->lazy( GraphicStore::class ), $c->lazy( PrintTerms::class ), $c->lazy( PrintJobs::class ), $c->lazy( GraphicApproval::class ) ),
			GraphicReviewActions::class => static fn( Container $c ): object => new GraphicReviewActions( $c->lazy( GraphicApproval::class ), $c->lazy( GraphicReviews::class ), $c->lazy( GraphicFiles::class ), $c->lazy( PrintTerms::class ) ),
			GraphicReviewHooks::class   => static fn( Container $c ): object => new GraphicReviewHooks( $c->lazy( GraphicReviewBox::class ), $c->lazy( GraphicReviewActions::class ) ),
			GraphicEmailHooks::class    => static fn( Container $c ): object => new GraphicEmailHooks( $c->lazy( PrintTerms::class ), $c->lazy( GraphicReviews::class ) ),
			PrintFileHooks::class       => static fn( Container $c ): object => new PrintFileHooks( $c->lazy( PrintFiles::class ), $c->lazy( OrderNotes::class ), $c->lazy( PrintsOwed::class ), $c->lazy( Logger::class ) ),
			GraphicMail::class          => static fn( Container $c ): object => new GraphicMail( $c->lazy( GraphicStore::class ), $c->lazy( GraphicFiles::class ), $c->lazy( MailImages::class ) ),
			GraphicLineSaid::class      => static fn( Container $c ): object => new GraphicLineSaid( $c->lazy( PrintTerms::class ) ),
			CustomerOrderHooks::class   => static fn( Container $c ): object => new CustomerOrderHooks( $c->lazy( ComposedPictures::class ), $c->lazy( WorkshopView::class ) ),
		);
	}
}
