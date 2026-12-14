<?php
/**
 * What a build's pictures hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildParts;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Canvas;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build's drawings, by use: the build laid out, each part's layer image placed, and each layer drawn as the filter
 * answers for the use (D-309); none for a build that does not pass validation or holds what was not picked (D-213).
 * `ComposedPictures` asked for, drew and found the pictures and worked their drawings out too (the 1.11.0 audit's
 * ALL-C-5, D-3335); the job and the finding both read them here. A class of its own, as `ComposedPictures` is
 * 0.7.0's (D-1351).
 *
 * @since 1.11.0
 */
final readonly class BuildDrawings {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param Kits                $kits    The kits.
	 * @param BuildState          $states  Works a build out.
	 * @param LayerArtwork        $artwork The parts' layer images.
	 * @param ComposedLayers|null $layers  How each part is drawn in each use's picture; none draws each as it is, as a
	 *                                     copy an earlier release's container built does (D-208).
	 */
	public function __construct( private Kits $kits, private BuildState $states, private LayerArtwork $artwork, private ?ComposedLayers $layers = null ) {}

	/**
	 * A build's drawings for every use: none for a build that does not pass validation, one with a pick that is not
	 * its slot's, or one with nothing to draw.
	 *
	 * @since 1.11.0
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The part's ID for each slot filled.
	 * @return array<string, Composition>
	 *
	 * @throws \CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney When the build cannot be priced.
	 */
	public function of( int $kit, array $picks ): array {
		$found = $this->kits->kit( $kit );
		if ( null === $found ) {
			return array();
		}
		// Every slot it does not pick was left: a pick is read whatever the slots left say.
		$state = $this->states->of( $kit, $picks, null, State::REVIEW, null, $found->slots->keys() );
		if ( null === $state || ! $state->ready() || array() !== $state->refused ) {
			return array();
		}
		$counted = $state->counted();
		if ( BuildParts::ids( $counted ) !== $picks ) {
			// The build counted is the picks alone (D-213), in step order; picks sent in another order, or for a part the
			// state holds otherwise, are no build this picture is named for.
			return array();
		}
		return $this->on( $kit, $state->kit, $counted, ComposedPictures::CANVASES );
	}

	/**
	 * A build's drawings on some canvases, leaving out an empty one.
	 *
	 * @since 1.11.0
	 *
	 * @param int                                    $id       The kit product's ID.
	 * @param Kit                                    $kit      The kit.
	 * @param array<string, Part>                    $parts    The build's parts, by slot in step order.
	 * @param array<string, array{int, int, string}> $canvases By use, as `ComposedPictures::CANVASES`.
	 * @return array<string, Composition>
	 */
	public function on( int $id, Kit $kit, array $parts, array $canvases ): array {
		$layout = Layout::of( BuildParts::picks( $parts ), $kit->picture );
		$art    = $this->artwork->of( $layout, $parts );
		$drawn  = array();
		foreach ( $canvases as $use => [ $width, $height, $type ] ) {
			// Each use's own answers: a part left out has no art in it, and one blurred is marked (D-309).
			$shown   = $art;
			$blurred = array();
			foreach ( $parts as $slot => $part ) {
				if ( ! isset( $art[ $part->id ] ) ) {
					continue;
				}
				$answer = $this->answer( $part->id, $slot, $id, $use );
				if ( ComposedLayers::LEFT_OUT === $answer ) {
					unset( $shown[ $part->id ] );
				} elseif ( ComposedLayers::BLURRED === $answer ) {
					$blurred[ $part->id ] = true;
				}
			}
			$composition = Composition::of( new Canvas( $width, $height, $type ), $layout, $shown, $blurred );
			if ( ! $composition->isEmpty() ) {
				$drawn[ $use ] = $composition;
			}
		}
		return $drawn;
	}

	/**
	 * How a part is drawn in a use's picture: AS_IS, BLURRED or LEFT_OUT, and AS_IS for any other answer. The one place
	 * the port's answer is read (the auditor's 1.1.0 minor 5), for the drawings and for `ComposedPictures::shown()`.
	 *
	 * @since 1.11.0
	 *
	 * @param int    $part    The part's ID.
	 * @param string $slot    The slot's key.
	 * @param int    $kit     The kit product's ID.
	 * @param string $purpose The use.
	 */
	public function answer( int $part, string $slot, int $kit, string $purpose ): string {
		$answer = $this->layers?->answer( $part, $slot, $kit, $purpose );
		return ComposedLayers::BLURRED === $answer || ComposedLayers::LEFT_OUT === $answer ? $answer : ComposedLayers::AS_IS;
	}
}
