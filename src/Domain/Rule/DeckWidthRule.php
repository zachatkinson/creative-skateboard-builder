<?php
/**
 * R1: deck width and truck size.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Rule;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

/**
 * A deck fits a truck when its width is inside the range the truck's maker publishes, widened by the kit's tolerance
 * (0 unless the shop sets one). A truck with no published range goes by its axle: within the kit's first tolerance of
 * the deck's width it fits, within the second it warns, and beyond that it is blocked. Widths are compared, never size
 * numbers (spec: R1). A range may have one end only, as "8.62 and up": the end left out is open (D-062).
 */
final readonly class DeckWidthRule implements Rule {

	/**
	 * Which rule this is.
	 *
	 * @since 0.2.0
	 */
	public function id(): RuleId {
		return RuleId::R1;
	}

	/**
	 * The slots the rule reads.
	 *
	 * @since 0.6.0
	 *
	 * @return list<string>
	 */
	public function slots(): array {
		return array( SlotKey::DECK, SlotKey::TRUCKS );
	}

	/**
	 * What the rule finds in these picks.
	 *
	 * @since 0.2.0
	 *
	 * @param Picks        $picks    The picks.
	 * @param RuleSettings $settings The kit's rule settings.
	 * @return list<Finding>
	 */
	public function check( Picks $picks, RuleSettings $settings ): array {
		$read  = new Reader( RuleId::R1, $picks );
		$width = $read->measure( SlotKey::DECK, SpecKey::DeckWidth );
		$min   = $read->optional( SlotKey::TRUCKS, SpecKey::DeckMin );
		$max   = $read->optional( SlotKey::TRUCKS, SpecKey::DeckMax );
		if ( null !== $min || null !== $max ) {
			return $this->inRange( $read, $width, $min, $max, $settings );
		}
		return $this->onAxle( $read, $width, $settings );
	}

	/**
	 * What the rule finds against the maker's range, as far as it is published: an end the maker leaves out is open
	 * (D-062).
	 *
	 * @param Reader       $read     What the picks say.
	 * @param Measure|null $width    The deck's width.
	 * @param Measure|null $min      The narrowest deck the truck's maker publishes.
	 * @param Measure|null $max      The widest.
	 * @param RuleSettings $settings The kit's rule settings.
	 * @return list<Finding>
	 */
	private function inRange( Reader $read, ?Measure $width, ?Measure $min, ?Measure $max, RuleSettings $settings ): array {
		if ( null === $width ) {
			return $read->missing();
		}
		$values = array( 'deck_width' => $width );
		if ( null !== $min ) {
			$values['deck_min'] = $min;
		}
		if ( null !== $max ) {
			$values['deck_max'] = $max;
		}
		if ( null !== $min && $width->plus( $settings->rangeTolerance )->lessThan( $min ) ) {
			return array( new Finding( RuleId::R1, Severity::Block, MessageCode::DeckBelowRange, Source::Maker, $this->slots(), $values ) );
		}
		if ( null !== $max && $width->moreThan( $max->plus( $settings->rangeTolerance ) ) ) {
			return array( new Finding( RuleId::R1, Severity::Block, MessageCode::DeckAboveRange, Source::Maker, $this->slots(), $values ) );
		}
		return array();
	}

	/**
	 * What the rule finds against the truck's axle, where its maker publishes no range.
	 *
	 * @param Reader       $read     What the picks say.
	 * @param Measure|null $width    The deck's width.
	 * @param RuleSettings $settings The kit's rule settings.
	 * @return list<Finding>
	 */
	private function onAxle( Reader $read, ?Measure $width, RuleSettings $settings ): array {
		$axle = $read->measure( SlotKey::TRUCKS, SpecKey::AxleWidth );
		if ( null === $width || null === $axle ) {
			return $read->missing();
		}
		$gap = $axle->gap( $width );
		if ( $gap->atMost( $settings->axleFit ) ) {
			return array();
		}
		return array(
			new Finding(
				RuleId::R1,
				$gap->atMost( $settings->axleWarn ) ? Severity::Warn : Severity::Block,
				$axle->lessThan( $width ) ? MessageCode::AxleNarrower : MessageCode::AxleWider,
				Source::Kit,
				$this->slots(),
				array(
					'deck_width' => $width,
					'axle_width' => $axle,
					'gap'        => $gap,
				)
			),
		);
	}
}
