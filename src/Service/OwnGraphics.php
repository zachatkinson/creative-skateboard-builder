<?php
/**
 * A shopper's own graphics, for whoever may see them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one way the rest of the plugin reaches a graphic by its token (spec: Your own graphic, Who sees it): the shopper
 * who uploaded it, and staff with `manage_woocommerce`. Anyone else is told it is not there, as a graphic that never
 * was, so a token says nothing to someone who guessed it. The editor, the picture and the 3D view (A2) ask `find()`.
 *
 * @since 1.9.0
 */
final class OwnGraphics {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore   $store   The records.
	 * @param GraphicFiles   $files   The private folder.
	 * @param GraphicOwners  $owners  Who is asking.
	 * @param GraphicRemoval $removal Deletes one.
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files, private GraphicOwners $owners, private GraphicRemoval $removal ) {}

	/**
	 * A graphic's details, for its owner or staff, or null for anyone else and for a token that names none.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 */
	public function find( string $token ): ?Graphic {
		$graphic = GraphicToken::is( $token ) ? $this->store->find( $token ) : null;
		if ( null === $graphic ) {
			return null;
		}
		return $this->owns( $graphic ) || $this->owners->isStaff() ? $graphic : null;
	}

	/**
	 * A graphic and the file to serve of it, its type and its size, for its owner or staff, or null where either is not
	 * there. Asked for the view, the display copy, in the type it was saved as, or the print file where no copy was
	 * saved (PERF-3, D-2297); else the print file. The bytes are not read: `send()` writes them out as the answer goes
	 * (audit #18, D-2235).
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 * @param bool   $view  Whether the display copy is asked for.
	 * @return array{graphic: Graphic, size: int, file: string, type: string}|null
	 */
	public function served( string $token, bool $view = false ): ?array {
		$graphic = $this->find( $token );
		if ( null === $graphic ) {
			return null;
		}
		// Where it is asked, the display copy's names first, by the type each is; the print file last, in its own.
		$files   = $view ? $graphic->views() : array();
		$files[] = $graphic->fileName();
		foreach ( $files as $type => $file ) {
			if ( null !== $this->files->found( $file ) ) {
				return array(
					'graphic' => $graphic,
					'size'    => $this->files->size( $file ),
					'file'    => $file,
					'type'    => is_string( $type ) ? $type : $graphic->type->value,
				);
			}
		}
		return null;
	}

	/**
	 * Write a file of a graphic `served()` found to the answer, read as it goes: the print file unless another of its
	 * own is named. Whether it was still there; a file not the graphic's is never sent.
	 *
	 * @since 1.9.0
	 *
	 * @param Graphic $graphic The graphic.
	 * @param string  $file    Which of its files, `served()`'s; the print file where none is named.
	 */
	public function send( Graphic $graphic, string $file = '' ): bool {
		$file = '' === $file ? $graphic->fileName() : $file;
		return in_array( $file, $graphic->files(), true ) && $this->files->send( $file );
	}

	/**
	 * Delete a graphic of the shopper's own that no order holds. Whether one was deleted: another's, staff's included,
	 * one an order holds and one whose file could not be deleted are not.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token Its token.
	 */
	public function delete( string $token ): bool {
		$graphic = GraphicToken::is( $token ) ? $this->store->find( $token ) : null;
		if ( null === $graphic || $graphic->ordered() || ! $this->owns( $graphic ) ) {
			return false;
		}
		return $this->removal->remove( $graphic );
	}

	/**
	 * Whether the shopper asking uploaded it.
	 *
	 * @param Graphic $graphic The graphic.
	 */
	private function owns( Graphic $graphic ): bool {
		return $graphic->owner === $this->owners->current( false )?->key;
	}
}
