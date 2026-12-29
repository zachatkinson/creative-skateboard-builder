<?php
/**
 * Shoppers' graphics kept in memory: their records, their files, who asks, the orders and the shop's terms.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\GraphicNotKept;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrderEnds;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicRecordNames;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicsUsed;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\GraphicsCarted;
use CreativeBranding\SkateboardBuilder\Port\GraphicSessions;
use CreativeBranding\SkateboardBuilder\Port\GraphicHandover;
use CreativeBranding\SkateboardBuilder\Port\GraphicsLeft;
use CreativeBranding\SkateboardBuilder\Port\OldGraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use DateTimeImmutable;

/**
 * Every graphic port in one object, so a test reads one state: the records by token, the files by name, the header
 * and the saved size the image editor answers, who is asking, the orders' completion and the settings.
 */
final class InMemoryGraphics implements GraphicStore, GraphicRecordNames, GraphicFiles, GraphicPrints, GraphicStems, GraphicImages, GraphicOwners, GraphicOrders, GraphicOrderEnds, GraphicTerms, GraphicDecks, GraphicsUsed, GraphicsCarted, GraphicSessions, GraphicHandover, GraphicsLeft, OldGraphicFiles {

	/**
	 * Whether a deck takes a graphic or one is stored (D-2770).
	 *
	 * @var bool
	 */
	public bool $used = true;

	/**
	 * {@inheritDoc}
	 */
	public function inUse(): bool {
		return $this->used;
	}

	/**
	 * The tokens a line of the cart carries (#300).
	 *
	 * @var list<string>
	 */
	public array $carted = array();

	/**
	 * {@inheritDoc}
	 *
	 * @param string $token The graphic's token.
	 */
	public function carts( string $token ): bool {
		return in_array( $token, $this->carted, true );
	}

	/**
	 * The session's token for a visitor's graphics, or none (#296).
	 *
	 * @var string|null
	 */
	public ?string $sessionToken = null;

	/**
	 * {@inheritDoc}
	 */
	public function token(): ?string {
		return $this->sessionToken;
	}

	/**
	 * {@inheritDoc}
	 */
	public function forget(): void {
		$this->sessionToken = null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $from The owner's key they have now.
	 * @param string $to   The owner's key they go to.
	 */
	/**
	 * The tokens of the graphics the site will not give another owner, as a refused wp_update_post() leaves them.
	 *
	 * @var list<string>
	 */
	public array $ungivable = array();

	public function give( string $from, string $to ): int {
		$given = 0;
		foreach ( $this->records as $token => $graphic ) {
			if ( $from === $graphic->owner && $from !== $to && ! in_array( (string) $token, $this->ungivable, true ) ) {
				$this->records[ $token ] = new Graphic( $graphic->token, $to, $graphic->type, $graphic->width, $graphic->height, $graphic->bytes, $graphic->uploaded, $graphic->order, $graphic->orders, $graphic->released );
				++$given;
			}
		}
		return $given;
	}

	public function left( string $owner ): int {
		return count( array_filter( $this->records, static fn( Graphic $graphic ): bool => $owner === $graphic->owner ) );
	}

	/**
	 * The pixels GD's memory has room for, or null for none held (D-2238).
	 */
	public ?int $room = null;

	/**
	 * Whether the site's key is the one the folder's files were stored under (D-2705).
	 */
	public bool $keyHeld = true;

	/**
	 * The stems the records were last asked for, as asked.
	 *
	 * @var array<array-key, string>
	 */
	public array $stemsAsked = array();

	/**
	 * The stem a new file is stored under, as under a key another request then overwrote (D-2719), or null for its
	 * token.
	 */
	public ?string $storedUnder = null;

	/**
	 * Whether a record keeps the stem it is given (D-2714).
	 */
	public bool $keeps = true;

	/**
	 * The files renamed to a stem as an order took them, by token (D-2714).
	 *
	 * @var array<string, string>
	 */
	public array $renamed = array();

	/**
	 * The tokens said to be new, as an upload stores their files (D-2726).
	 *
	 * @var list<string>
	 */
	public array $fresh = array();

	/**
	 * How many batches the folder ran (D-2729).
	 */
	public int $batches = 0;

	/**
	 * How many times staff used the site's key (D-2715).
	 */
	public int $adopts = 0;

	/**
	 * The site's key that stored names are made with, or null for none (D-2700).
	 */
	public ?string $nameKey = 'abababababababababababababababababababababababababababababababab';

	/**
	 * The stems kept on records as an order took them, by token (D-2707).
	 *
	 * @var array<string, string>
	 */
	public array $kept = array();

	/**
	 * How many times the records were asked for stems.
	 */
	public int $stemQueries = 0;

	/**
	 * How many times the limits were read with GD's room, which works the memory out (PERF-5).
	 */
	public int $roomReads = 0;

	/**
	 * The records, by token.
	 *
	 * @var array<string, Graphic>
	 */
	public array $records = array();

	/**
	 * The files, by name.
	 *
	 * @var array<string, string>
	 */
	public array $files = array();

	/**
	 * What the header of any file says.
	 */
	public GraphicHeader $header;

	/**
	 * What a re-encode saves, or null where the editor can't.
	 */
	public ?GraphicHeader $saved;

	/**
	 * What a page's read throws, or null where it reads.
	 */
	public ?\Throwable $pageFails = null;

	/**
	 * The records that can't be read, by ID; a page reads them after every graphic.
	 *
	 * @var array<int, UnreadGraphic>
	 */
	public array $unread = array();

	/**
	 * When each file was last written, by name, as a UTC timestamp; a file not listed was written at 0.
	 *
	 * @var array<string, int>
	 */
	public array $written = array();

	/**
	 * The files the host refuses to delete, by name.
	 *
	 * @var list<string>
	 */
	public array $undeletable = array();

	/**
	 * Whether a record fails to be kept.
	 */
	public bool $failAdd = false;

	/**
	 * Whether the site has no uploads folder.
	 */
	public bool $noFolder = false;

	/**
	 * Whether an image editor on the site can save the type.
	 */
	public bool $editable = true;

	/**
	 * The types no editor saves, where the others are saved.
	 *
	 * @var list<GraphicType>
	 */
	public array $uneditable = array();

	/**
	 * How many times the editors were asked whether they save a type (#294's lane audit, 5, D-2733).
	 */
	public int $editableAsks = 0;

	/**
	 * The size a print file saved has, where it is not its bytes' (SEC-4).
	 */
	public ?int $savedSize = null;

	/**
	 * Whether the editor can write WebP, so the display copy is one (PERF-3).
	 */
	public bool $webp = true;

	/**
	 * The shopper asking, or null for one with no session.
	 */
	public ?GraphicOwner $asking;

	/**
	 * Whether a session may be started where there is none.
	 */
	public bool $startable = true;

	/**
	 * Whether the asker is staff.
	 */
	public bool $staff = false;

	/**
	 * The orders there, by ID, with when each was completed, or null.
	 *
	 * @var array<int, DateTimeImmutable|null>
	 */
	public array $orders = array();

	/**
	 * The orders that ended, cancelled, failed or refunded, with when each was last changed (D-2690).
	 *
	 * @var array<int, DateTimeImmutable>
	 */
	public array $ended = array();

	/**
	 * Each ask for orders, by the IDs asked (COH-14, D-2289).
	 *
	 * @var list<list<int>>
	 */
	public array $orderReads = array();

	/**
	 * Each page asked for, from where and how many.
	 *
	 * @var list<array{int, int}>
	 */
	public array $pageAsks = array();

	/**
	 * The settings.
	 *
	 * @var array<string, mixed>
	 */
	public array $settings = array();

	/**
	 * What `cbuild_graphic_limits` answers, as `UploadLimits::filtered()` reads it, or null for no answer (#294's audit,
	 * D-2733).
	 *
	 * @var array<string, mixed>|null
	 */
	public ?array $answered = null;

	/**
	 * The kits whose Your own graphic switch is on, by ID.
	 *
	 * @var list<int>
	 */
	public array $offering = array( 7 );

	/**
	 * The decks that take a graphic, by ID, or null where every deck does.
	 *
	 * @var list<int>|null
	 */
	public ?array $takers = null;

	/**
	 * Each batch of decks asked which take a graphic, in order (D-2451).
	 *
	 * @var list<list<int>>
	 */
	public array $decksAsked = array();

	/**
	 * What was encoded: from, to, type and the display copy's paths by type.
	 *
	 * @var list<array{string, string, GraphicType, array<string, string>}>
	 */
	public array $encoded = array();

	/**
	 * How many times a file's header was read.
	 */
	public int $headerReads = 0;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->header = new GraphicHeader( GraphicType::Png, 100, 200 );
		$this->saved  = new GraphicHeader( GraphicType::Png, 100, 200 );
		$this->asking = GraphicOwner::signedIn( 1 );
	}

	public function add( Graphic $graphic ): void {
		if ( $this->failAdd ) {
			throw new GraphicNotKept( 'no' );
		}
		$this->records[ $graphic->token ] = $graphic;
	}

	/**
	 * Each token find() was asked for, in order (the 1.11.0 audit's ALL-C-16).
	 *
	 * @var list<string>
	 */
	public array $finds = array();

	public function find( string $token ): ?Graphic {
		$this->finds[] = $token;
		return $this->records[ $token ] ?? null;
	}

	public function ofOwner( string $owner ): array {
		return array_values( array_filter( $this->sorted(), static fn( Graphic $graphic ): bool => $owner === $graphic->owner ) );
	}

	public function unordered(): int {
		// As the store counts them (`PostGraphics::unordered()`): every record no order holds, one that can't be read
		// among them (ALL-R-5, D-2957).
		return count( array_filter( $this->records, static fn( Graphic $graphic ): bool => ! $graphic->ordered() ) )
			+ count( array_filter( $this->unread, static fn( UnreadGraphic $record ): bool => 0 === $record->order ) );
	}

	public function page( int $from, int $size ): GraphicPage {
		if ( null !== $this->pageFails ) {
			throw $this->pageFails;
		}
		// As the database would take them: an offset from 0, and a page of one or more.
		if ( $from < 0 || $size < 1 ) {
			throw new \InvalidArgumentException( 'page( ' . $from . ', ' . $size . ' )' );
		}
		$this->pageAsks[] = array( $from, $size );
		$all        = array_merge( $this->sorted(), array_values( $this->unread ) );
		$read       = array_slice( $all, $from, $size );
		$graphics   = array_values( array_filter( $read, static fn( Graphic|UnreadGraphic $record ): bool => $record instanceof Graphic ) );
		$unreadable = array_values( array_filter( $read, static fn( Graphic|UnreadGraphic $record ): bool => $record instanceof UnreadGraphic ) );
		return new GraphicPage( $graphics, $unreadable );
	}

	public function discard( int $id ): void {
		unset( $this->unread[ $id ] );
	}

	public function recorded( array $tokens ): array {
		if ( ! array_is_list( $tokens ) ) {
			throw new \InvalidArgumentException( 'the port takes a list' );
		}
		return array_values( array_intersect( $tokens, array_keys( $this->records ) ) );
	}

	public function remove( string $token ): void {
		unset( $this->records[ $token ] );
	}

	public function stemmed( array $stems ): array {
		++$this->stemQueries;
		$this->stemsAsked = $stems;
		$found            = array();
		foreach ( array_keys( $this->records ) as $token ) {
			$stem = $this->stem( (string) $token );
			if ( null !== $stem && in_array( $stem, $stems, true ) ) {
				$found[] = $stem;
			}
		}
		return $found;
	}

	public function keep( string $token, string $stem ): bool {
		if ( ! $this->keeps ) {
			return false;
		}
		$this->kept[ $token ] = $stem;
		return true;
	}

	public function stemOf( string $token ): ?string {
		return $this->keyHeld ? $this->stem( $token ) : null;
	}

	public function keyed( string $token, string $stem ): void {
		$this->renamed[ $token ] = $stem;
	}

	public function fresh( string $token ): void {
		$this->fresh[] = $token;
	}

	public function batch( \Closure $work ): mixed {
		++$this->batches;
		return $work();
	}

	public function adopt(): bool {
		++$this->adopts;
		$this->keyHeld = true;
		return true;
	}

	public function keyHolds(): bool {
		return $this->keyHeld;
	}

	public function stem( string $token ): ?string {
		return null === $this->nameKey ? null : GraphicStem::of( $token, $this->nameKey );
	}

	public function path( string $file ): ?string {
		$token = GraphicToken::ofFile( $file );
		if ( null !== $this->storedUnder && null !== $token ) {
			return '/private/' . $this->storedUnder . substr( $file, strlen( $token ) );
		}
		return $this->noFolder ? null : '/private/' . $file;
	}

	public function found( string $file ): ?string {
		return isset( $this->files[ $file ] ) ? '/private/' . $file : null;
	}

	public function size( string $file ): int {
		if ( null !== $this->savedSize && isset( $this->files[ $file ] ) && ! str_contains( $file, '-view.' ) ) {
			return $this->savedSize;
		}
		return strlen( $this->files[ $file ] ?? '' );
	}

	public function send( string $file ): bool {
		if ( ! isset( $this->files[ $file ] ) ) {
			return false;
		}
		echo $this->files[ $file ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a fake file's bytes, as readfile() writes them.
		return true;
	}

	/**
	 * The graphics' files written before a moment, in the folder's order: what older() and each() both read.
	 *
	 * @param int $before The moment.
	 * @return list<string>
	 */
	private function filesBefore( int $before ): array {
		return array_keys( array_filter( $this->files, fn( string $bytes, string $name ): bool => null !== GraphicToken::ofFile( $name ) && ( $this->written[ $name ] ?? 0 ) < $before, ARRAY_FILTER_USE_BOTH ) );
	}

	public function older( int $before, int $most ): array {
		return array_slice( $this->filesBefore( $before ), 0, $most );
	}

	/**
	 * What listing the folder throws, or null.
	 */
	public ?\Throwable $folderFails = null;

	public function each( int $before, int $size, \Closure $each ): void {
		if ( null !== $this->folderFails ) {
			throw $this->folderFails;
		}
		$names = $this->filesBefore( $before );
		foreach ( array_chunk( $names, max( 1, $size ) ) as $batch ) {
			if ( ! $each( $batch ) ) {
				return;
			}
		}
	}

	public function prints( string $token ): array {
		// As the folder (`GraphicFolder::prints()`): nothing for text that is no token, and only names that are a print
		// file's of that token (ALL-R-5, D-2957).
		if ( ! GraphicToken::is( $token ) ) {
			return array();
		}
		return array_values( array_filter( array_keys( $this->files ), static fn( string $name ): bool => PrintFile::of( $name ) === $token ) );
	}

	public function delete( string $file ): bool {
		if ( in_array( $file, $this->undeletable, true ) ) {
			return false;
		}
		unset( $this->files[ $file ] );
		return true;
	}

	public function header( string $path ): GraphicHeader {
		++$this->headerReads;
		return $this->header;
	}

	public function editable( GraphicType $type ): bool {
		++$this->editableAsks;
		return $this->editable && ! in_array( $type, $this->uneditable, true );
	}

	public function encode( string $from, string $to, GraphicType $type, array $views ): ?GraphicHeader {
		$this->encoded[] = array( $from, $to, $type, $views );
		// The editor writes the file, then may fail: what it leaves must be cleared by the upload.
		$this->files[ basename( $to ) ] = 'encoded ' . $from;
		foreach ( $views as $mime => $view ) {
			if ( 'image/webp' !== $mime || $this->webp ) {
				$this->files[ basename( $view ) ] = 'view ' . $from;
				break;
			}
		}
		return $this->saved;
	}

	public function current( bool $start ): ?GraphicOwner {
		if ( null === $this->asking && $start && $this->startable ) {
			$this->asking = GraphicOwner::session( 'started' );
		}
		return $this->asking;
	}

	public function isStaff(): bool {
		return $this->staff;
	}

	public function ended( array $orders ): array {
		return array_intersect_key( $this->ended, array_flip( $orders ) );
	}

	public function held( array $orders ): array {
		$this->orderReads[] = $orders;
		return array_intersect_key( $this->orders, array_flip( $orders ) );
	}

	public function offered( int $kit ): bool {
		return in_array( $kit, $this->offering, true );
	}

	public function takes( int $part ): bool {
		return null === $this->takers || in_array( $part, $this->takers, true );
	}

	public function taking( int ...$decks ): array {
		$this->decksAsked[] = $decks;
		return array_values( array_filter( $decks, $this->takes( ... ) ) );
	}

	public function limits(): UploadLimits {
		++$this->roomReads;
		return $this->shown()->inMemory( $this->room );
	}

	public function shown(): UploadLimits {
		$limits = UploadLimits::read( $this->settings );
		return null === $this->answered ? $limits : $limits->filtered( $this->answered );
	}

	public function retention(): GraphicRetention {
		return GraphicRetention::read( $this->settings );
	}

	public function settings(): GraphicSettings {
		return GraphicSettings::read( $this->settings );
	}

	public function save( GraphicSettings $settings ): void {
		$this->settings = $settings->values + $this->settings;
	}

	/**
	 * The records, the oldest first.
	 *
	 * @return list<Graphic>
	 */
	private function sorted(): array {
		$all = array_values( $this->records );
		usort( $all, static fn( Graphic $a, Graphic $b ): int => array( $a->uploaded, $a->token ) <=> array( $b->uploaded, $b->token ) );
		return $all;
	}
}
