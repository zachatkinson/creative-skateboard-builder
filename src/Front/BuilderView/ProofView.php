<?php
/**
 * The review's proof of the shopper's own graphic, and what is said of a one-off deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\FitAdvice;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * On the review, where the shopper's own graphic is placed on the deck (spec: Proof, rights, approval and the print
 * file (A3); D-2203): the proof, the server's own drawing of the graphic on the chosen deck with its guides as A2's
 * editor draws them, white printed or showing the wood as the shop's setting says; the days a one-off deck adds; its
 * returns notice; and the two confirmations, fields of the review's own form, which the server checks. From 1.11.0 a
 * third where the graphic is in the soft band, `soft` true, that it may print a little soft (#323, D-3171, D-3182).
 *
 * @since 1.10.0
 */
final class ProofView {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): ArtPlacing $placing Knows what is placed on a kit's deck.
	 * @param Closure(): PrintTerms $terms   The shop's printing settings.
	 */
	public function __construct( private Closure $placing, private Closure $terms ) {}

	/**
	 * The proof's part of the view: shown at the review where a graphic is placed on the build's deck, and from 1.13.0
	 * on the deck step in deck-alone mode, whose panel offers the deck on its own (#374, D-3813).
	 *
	 * @since 1.10.0
	 * @since 1.13.0 Takes `$alone`.
	 *
	 * @param State $state The build's state, at its step.
	 * @param bool  $alone Whether the builder is in deck-alone mode.
	 * @return array<string, mixed>
	 */
	public function of( State $state, bool $alone = false ): array {
		$review  = State::REVIEW === $state->step;
		$placing = $review || ( $alone && SlotKey::DECK === $state->step ) ? ( $this->placing )() : null;
		$placed  = $placing?->placedOn( $state );
		if ( null === $placed ) {
			// Artwork required (#373, D-3808): on a deck that takes the shopper's graphic, in a kit that offers one, the
			// review names the missing piece, which `GraphicHeld` says in its error summary, linked to the deck step,
			// holding Add to cart. At the review alone: in deck-alone mode the deck step's editor is where it is added.
			return array( 'refused' => $review && null !== $placing && null !== $placing->deckOn( $state ) ? ArtRequiredWords::missing() : '' ) + self::none();
		}
		$settings = ( $this->terms )()->settings();
		$art      = ArtView::of( $placed );
		$lead     = ProofWords::lead( $settings->leadDays() );
		return array(
			'shown'      => true,
			'white'      => $settings->whitePrints(),
			'src'        => $art['src'],
			'styles'     => $art['styles'],
			'resolution' => $art['resolution'],
			'band'       => $art['band'],
			'soft'       => PrintBand::Soft === $placed->placed->band,
			// From 1.11.0, why the cart will refuse it, under the shop's floor, which the review says before the add does
			// (the pre-audit walkthrough's defect 7, D-3300): empty where it may be ordered. From 1.12.0 its advice names Fit
			// to deck only where the editor's would, by the one rule (#364, D-3710).
			'refused'    => $placed->placed->band->orderable() ? '' : ProofWords::refused( OrderRefusal::TooSoft, FitAdvice::sharpens( $placed->size, new ArtSize( $placed->graphic->width, $placed->graphic->height ), $placed->placed->placement ) ),
			'prints'     => ProofWords::white( $settings->whitePrints() ),
			'hasLead'    => '' !== $lead,
			'lead'       => $lead,
			'returns'    => ProofWords::returns(),
			'fields'     => self::fields(),
		);
	}

	/**
	 * The proof's part with no graphic placed: the same fields, empty, so the template binds the same paths.
	 *
	 * @return array<string, mixed>
	 */
	private static function none(): array {
		return array(
			'shown'      => false,
			'white'      => false,
			'src'        => '',
			'styles'     => ArtView::none()['styles'],
			'resolution' => '',
			'band'       => '',
			'soft'       => false,
			'refused'    => '',
			'prints'     => '',
			'hasLead'    => false,
			'lead'       => '',
			'returns'    => '',
			'fields'     => self::fields(),
		);
	}

	/**
	 * The confirmations' field names, under the build's own `cbuild`: from 1.11.0 the third, for the soft band (#323).
	 *
	 * @return array{proof: string, rights: string, soft: string}
	 */
	private static function fields(): array {
		return array(
			'proof'  => BuildLink::PARAM . '[' . GraphicLineKeys::PROOF . ']',
			'rights' => BuildLink::PARAM . '[' . GraphicLineKeys::RIGHTS . ']',
			'soft'   => BuildLink::PARAM . '[' . GraphicSoftKey::SOFT . ']',
		);
	}
}
