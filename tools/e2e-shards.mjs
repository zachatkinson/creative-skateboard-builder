// Splits each browser project's spec files into shards, one CI job each, and checks that the shards ran the whole
// project once (D-1479), as tools/integration-shards.php does for the integration suite (D-323).
//
// Playwright's own --shard=i/n can't size a shard: it splits by count of tests, a file at a time, and builder.spec.ts
// holds two thirds of a project's tests but under half its time, so the shard that holds it ran 22 to 28 minutes at
// any n. Here each file is weighed by its seconds in tools/e2e-shards.json, and the files go, heaviest first, to the
// shard with the least time so far (a tie to the lower shard, equal weights in name order). A project runs the files
// listed for it, and any spec file no project lists and tools/visual.sh doesn't run, at the project's median, so a
// spec added later lands in a shard without anyone listing it. Within a shard Playwright runs the files in name order,
// as the whole project does.
//
//   node tools/e2e-shards.mjs count <project>       the project's number of shards
//   node tools/e2e-shards.mjs filters <project> <k>  shard k's files, as Playwright's anchored file filters
//   node tools/e2e-shards.mjs matrix <project>...    the projects' shards as a JSON list a workflow's matrix reads, each
//                                                    with its estimated minutes (the canary's, D-3744)
//   node tools/e2e-shards.mjs rerun <attempt> <dir>  --last-failed where a rerun (attempt 2 or more) has the earlier
//                                                    attempt's report and a last-run.json listing failures in <dir>;
//                                                    nothing otherwise, which runs the shard whole (D-3744)
//   node tools/e2e-shards.mjs merge <previous> <new> the rerun's tests in place of the same tests of the earlier
//                                                    attempt's report, written to <previous>
//   node tools/e2e-shards.mjs plan                   every project's shards and estimated minutes; fails unless each
//                                                    file of a project is in exactly one of its shards, none empty
//   node tools/e2e-shards.mjs verify <dir> [--motion=<project>]... <project>...
//       Reads each shard job's folder, <dir>/<artifact>/{meta,report,list}.json (or <dir> itself, where
//       download-artifact put a lone artifact), and fails unless every shard of each
//       project named is there once, every one listed the same tests, each of those tests ran in exactly one shard
//       with none failed or flaky, and no shard ran a test the list doesn't hold. It prints each project's passed,
//       skipped and failed counts. Each project named by --motion= must have kept a motion trace in some shard (D-306).
//   node tools/e2e-shards.mjs weigh <dir>
//       Reads the same folders' reports and writes each project's files' seconds into tools/e2e-shards.json: a file's
//       tests' results summed, the longest of the legs that ran the project kept. It fails, writing nothing, unless
//       every project has a report. Run it on a green run's artifacts once a milestone, and commit the file (ALL-I2-1,
//       D-3350). The plan fails where more than a quarter of the spec files are listed by no project.
//   node tools/e2e-shards.mjs timings <report> <out>
//       Writes each test of a shard's report to <out> as its key (project, file, place and titles), its status, its
//       milliseconds, its results summed, and its retries: the times alone, which CI keeps 30 days where the shard's
//       whole folder is kept 3 (D-3764).
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';

const fail = ( message ) => {
	process.stderr.write( `${ message }\n` );
	process.exit( 1 );
};

const config = JSON.parse( readFileSync( 'tools/e2e-shards.json', 'utf8' ) );

/** Every spec file under tests/e2e, in name order. */
const specs = () =>
	readdirSync( 'tests/e2e', { recursive: true, withFileTypes: true } )
		.filter(
			( entry ) =>
				entry.isFile() &&
				entry.name.endsWith( '.spec.ts' ) &&
				! entry.parentPath.includes( '__snapshots__' )
		)
		.map( ( entry ) =>
			join( entry.parentPath, entry.name ).split( '\\' ).join( '/' )
		)
		.sort();

/**
 * A project's shard count, or a failure naming the projects there are.
 *
 * @param {string} project The Playwright project.
 */
const count = ( project ) => {
	const n = config.shards[ project ];
	if ( ! Number.isInteger( n ) || n < 1 || ! config.seconds[ project ] ) {
		fail(
			`tools/e2e-shards.json has no shard count and times for "${ project }". The projects are: ${ Object.keys( config.shards ).join( ', ' ) }.`
		);
	}
	return n;
};

/**
 * The project's shards: for each, from 1, its files in name order and its estimated seconds.
 *
 * @param {string} project The Playwright project.
 */
const split = ( project ) => {
	const n = count( project );
	const own = config.seconds[ project ];
	const listed = new Set( [
		...config.elsewhere,
		...Object.values( config.seconds ).flatMap( Object.keys ),
	] );
	const known = Object.values( own ).sort( ( a, b ) => a - b );
	const mid = Math.floor( known.length / 2 );
	const median =
		known.length % 2
			? known[ mid ]
			: ( known[ mid - 1 ] + known[ mid ] ) / 2;
	const items = specs()
		.filter( ( file ) => file in own || ! listed.has( file ) )
		.map( ( file ) => [ file, own[ file ] ?? median ] )
		.sort( ( a, b ) => b[ 1 ] - a[ 1 ] || a[ 0 ].localeCompare( b[ 0 ] ) );
	const shards = Array.from( { length: n }, () => ( {
		files: [],
		seconds: 0,
	} ) );
	for ( const [ file, seconds ] of items ) {
		const to = shards.reduce(
			( best, shard, k ) =>
				shard.seconds < shards[ best ].seconds ? k : best,
			0
		);
		shards[ to ].files.push( file );
		shards[ to ].seconds += seconds;
	}
	shards.forEach( ( shard, k ) => {
		if ( ! shard.files.length ) {
			fail(
				`${ project }'s shard ${ k + 1 } has no spec file: lower its count in tools/e2e-shards.json.`
			);
		}
		shard.files.sort();
	} );
	return shards;
};

/**
 * Calls visit for each test of a JSON report: its key, by its project, file, place and titles, the test, and the spec's
 * list of tests it is in, with its place there.
 *
 * @param {Object}                                                                  report The parsed report.
 * @param {(key: string, test: Object, specTests: Object[], index: number) => void} visit  Called for each test.
 */
const eachTest = ( report, visit ) => {
	const walk = ( suite, titles ) => {
		for ( const spec of suite.specs ?? [] ) {
			spec.tests.forEach( ( test, index ) => {
				const key = [
					test.projectName,
					`${ spec.file }:${ spec.line }:${ spec.column }`,
					...titles,
					spec.title,
				].join( ' › ' );
				visit( key, test, spec.tests, index );
			} );
		}
		for ( const child of suite.suites ?? [] ) {
			walk( child, [ ...titles, child.title ] );
		}
	};
	for ( const suite of report.suites ?? [] ) {
		walk( suite, [] );
	}
};

/**
 * Each test of a JSON report, by its project, file, place and titles, with its status.
 *
 * @param {string} path The report.
 */
const tests = ( path ) => {
	const found = new Map();
	const report = JSON.parse( readFileSync( path, 'utf8' ) );
	if ( report.errors?.length ) {
		fail(
			`${ path } holds errors: ${ report.errors.map( ( e ) => e.message ).join( '; ' ) }`
		);
	}
	eachTest( report, ( key, test ) => {
		const last = test.results.at( -1 )?.status;
		// What the test expects of its last run: passed, or failed for a test.fail(), as the net's own cases are.
		const wants = test.expectedStatus ?? 'passed';
		found.set( key, { status: test.status, last, wants } );
	} );
	return found;
};

/**
 * What a rerun of a failed shard runs: Playwright's --last-failed where the earlier attempt left a report and a
 * last-run.json that lists failures, and nothing, a whole run, where either is missing, unreadable or empty (D-3744).
 *
 * @param {string} attempt The run attempt, 1 for the first.
 * @param {string} dir     The shard's folder, where the earlier attempt's files were downloaded.
 */
const rerunFlag = ( attempt, dir ) => {
	if ( ! ( Number( attempt ) > 1 ) ) {
		return '';
	}
	try {
		const failed = JSON.parse(
			readFileSync( join( dir, 'last-run.json' ), 'utf8' )
		).failedTests;
		JSON.parse( readFileSync( join( dir, 'report.json' ), 'utf8' ) );
		return Array.isArray( failed ) && failed.length > 0
			? '--last-failed'
			: '';
	} catch {
		return '';
	}
};

/**
 * Puts a rerun's tests into the earlier attempt's report, in place of the same tests there, and writes the earlier
 * report's path with the result: the tests the rerun left alone keep their result, so the shard's report holds the
 * shard's whole list. The rerun's errors replace the earlier attempt's.
 *
 * @param {string} previousPath The earlier attempt's report, rewritten.
 * @param {string} newPath      The rerun's report.
 */
const merge = ( previousPath, newPath ) => {
	const previous = JSON.parse( readFileSync( previousPath, 'utf8' ) );
	const rerun = JSON.parse( readFileSync( newPath, 'utf8' ) );
	const fresh = new Map();
	eachTest( rerun, ( key, test ) => fresh.set( key, test ) );
	eachTest( previous, ( key, test, siblings, index ) => {
		if ( fresh.has( key ) ) {
			siblings[ index ] = fresh.get( key );
		}
	} );
	previous.errors = rerun.errors ?? [];
	writeFileSync( previousPath, JSON.stringify( previous ) );
};

/**
 * Each shard job's folder in a run's artifacts, with its meta.json: its project and shard.
 *
 * @param {string} dir Where the artifacts were downloaded.
 */
const metasIn = ( dir ) => {
	// download-artifact puts each artifact in a folder of its name, but a lone match straight into <dir>.
	const folders = [
		dir,
		...readdirSync( dir, { withFileTypes: true } )
			.filter( ( entry ) => entry.isDirectory() )
			.map( ( entry ) => join( dir, entry.name ) ),
	];
	return folders.flatMap( ( folder ) => {
		try {
			return [
				{
					folder,
					...JSON.parse(
						readFileSync( join( folder, 'meta.json' ), 'utf8' )
					),
				},
			];
		} catch {
			return [];
		}
	} );
};

const verify = ( dir, projects, traced ) => {
	const errors = [];
	const metas = metasIn( dir );
	for ( const project of projects ) {
		const n = count( project );
		const mine = metas.filter( ( meta ) => meta.project === project );
		const shardsSeen = mine.map( ( meta ) => meta.shard ).sort();
		const wanted = Array.from( { length: n }, ( _, k ) => k + 1 );
		if ( shardsSeen.join() !== wanted.join() ) {
			errors.push(
				`${ project }: the shards that finished and uploaded are [${ shardsSeen.join( ', ' ) }], not 1 to ${ n }.`
			);
			continue;
		}
		const lists = mine.map( ( meta ) =>
			[ ...tests( join( meta.folder, 'list.json' ) ).keys() ]
				.filter( ( key ) => key.startsWith( `${ project } › ` ) )
				.sort()
		);
		if (
			lists.some(
				( list ) => list.join( '\n' ) !== lists[ 0 ].join( '\n' )
			)
		) {
			errors.push( `${ project }: the shards listed different tests.` );
			continue;
		}
		const ran = new Map();
		for ( const meta of mine ) {
			for ( const [ key, test ] of tests(
				join( meta.folder, 'report.json' )
			) ) {
				if ( ran.has( key ) ) {
					errors.push(
						`${ key } ran in shards ${ ran.get( key ).shard } and ${ meta.shard }.`
					);
				}
				ran.set( key, { ...test, shard: meta.shard } );
			}
		}
		const listed = new Set( lists[ 0 ] );
		const counts = { passed: 0, skipped: 0, failed: 0 };
		for ( const key of listed ) {
			const test = ran.get( key );
			if ( ! test ) {
				errors.push( `${ key } ran in no shard.` );
			} else if ( test.status === 'skipped' ) {
				counts.skipped++;
			} else if (
				test.status === 'expected' &&
				test.last === test.wants
			) {
				counts.passed++;
			} else {
				counts.failed++;
				errors.push(
					`${ key }: ${ test.status } (${ test.last }) in shard ${ test.shard }.`
				);
			}
		}
		for ( const key of ran.keys() ) {
			if ( ! listed.has( key ) ) {
				errors.push(
					`${ key } ran, but the project's list doesn't hold it.`
				);
			}
		}
		const traces = mine.reduce(
			( sum, meta ) => sum + ( meta.motion ?? 0 ),
			0
		);
		const motion = traced.includes( project );
		if ( motion && traces === 0 ) {
			errors.push(
				`${ project }: no shard kept a motion trace in tmp/motion-traces.`
			);
		}
		console.log(
			`${ project }: ${ n } shards, ${ listed.size } tests: ${ counts.passed } passed, ${ counts.skipped } skipped, ${ counts.failed } failed${ motion ? `; ${ traces } motion traces` : '' }.`
		);
	}
	if ( errors.length ) {
		fail( errors.join( '\n' ) );
	}
};

/**
 * Each project's spec files' milliseconds in one report: each file's tests' results summed.
 *
 * @param {string} path The report.
 */
const timed = ( path ) => {
	const found = {};
	const walk = ( suite ) => {
		for ( const spec of suite.specs ?? [] ) {
			const file = `tests/e2e/${ spec.file }`;
			for ( const test of spec.tests ) {
				const own = ( found[ test.projectName ] ??= {} );
				own[ file ] =
					( own[ file ] ?? 0 ) +
					test.results.reduce(
						( sum, result ) => sum + ( result.duration ?? 0 ),
						0
					);
			}
		}
		( suite.suites ?? [] ).forEach( walk );
	};
	( JSON.parse( readFileSync( path, 'utf8' ) ).suites ?? [] ).forEach( walk );
	return found;
};

/**
 * The times in tools/e2e-shards.json made again from a green run's shard reports (ALL-I2-1, D-3350): the longest of the
 * legs that ran each project, as the first times were taken, in whole seconds, none under one.
 *
 * @param {string} dir Where the artifacts were downloaded.
 */
const weigh = ( dir ) => {
	const ms = {};
	for ( const meta of metasIn( dir ) ) {
		for ( const [ project, files ] of Object.entries(
			timed( join( meta.folder, 'report.json' ) )
		) ) {
			const own = ( ms[ project ] ??= {} );
			for ( const [ file, took ] of Object.entries( files ) ) {
				own[ file ] = Math.max( own[ file ] ?? 0, took );
			}
		}
	}
	const missing = Object.keys( config.shards ).filter(
		( project ) => ! ms[ project ]
	);
	if ( missing.length ) {
		fail(
			`No report in ${ dir } for: ${ missing.join( ', ' ) }. Nothing was written: weigh a whole run.`
		);
	}
	const seconds = Object.fromEntries(
		Object.keys( config.shards ).map( ( project ) => [
			project,
			Object.fromEntries(
				Object.keys( ms[ project ] )
					.sort()
					.map( ( file ) => [
						file,
						Math.max(
							1,
							Math.round( ms[ project ][ file ] / 1000 )
						),
					] )
			),
		] )
	);
	const about =
		"Each browser project's spec files, with each one's seconds: the longest of the legs that ran the project in a green CI run's shard reports (node tools/e2e-shards.mjs weigh). Only the ratios matter: tools/e2e-shards.mjs splits each project's files into its count of shards by them (D-1479). A spec file no project lists counts as each project's median; a file listed for other projects only is not one this project runs.";
	writeFileSync(
		'tools/e2e-shards.json',
		JSON.stringify( { ...config, about, seconds }, null, '\t' ) + '\n'
	);
	console.log(
		`Weighed ${ Object.keys( seconds ).length } projects into tools/e2e-shards.json.`
	);
};

/**
 * Each test's time in a shard's report, written to a file of its own (D-3764).
 *
 * @param {string} path The report.
 * @param {string} out  The file to write.
 */
const timings = ( path, out ) => {
	const times = [];
	eachTest( JSON.parse( readFileSync( path, 'utf8' ) ), ( key, test ) => {
		times.push( {
			key,
			status: test.status,
			ms: test.results.reduce(
				( sum, result ) => sum + ( result.duration ?? 0 ),
				0
			),
			retries: Math.max( 0, test.results.length - 1 ),
		} );
	} );
	mkdirSync( dirname( out ), { recursive: true } );
	writeFileSync( out, JSON.stringify( { tests: times } ) + '\n' );
	console.log( `Wrote ${ times.length } tests' times to ${ out }.` );
};

const [ command, ...args ] = process.argv.slice( 2 );
if ( command === 'count' && args.length === 1 ) {
	console.log( count( args[ 0 ] ) );
} else if ( command === 'filters' && args.length === 2 ) {
	const shards = split( args[ 0 ] );
	const shard = shards[ Number( args[ 1 ] ) - 1 ];
	if ( ! /^[1-9]\d*$/.test( args[ 1 ] ) || ! shard ) {
		fail(
			`There is no shard "${ args[ 1 ] }"; ${ args[ 0 ] }'s are 1 to ${ shards.length }.`
		);
	}
	for ( const file of shard.files ) {
		console.log( `/${ file.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) }$` );
	}
} else if ( command === 'matrix' && args.length >= 1 ) {
	const list = args.flatMap( ( project ) =>
		split( project ).map( ( shard, k, all ) => ( {
			name: `Browser shard (${ project }, ${ k + 1 } of ${ all.length })`,
			project,
			shard: k + 1,
			of: all.length,
			minutes: Math.round( ( shard.seconds / 60 ) * 10 ) / 10,
		} ) )
	);
	console.log( JSON.stringify( list ) );
} else if ( command === 'rerun' && args.length === 2 ) {
	process.stdout.write( rerunFlag( args[ 0 ], args[ 1 ] ) );
} else if ( command === 'merge' && args.length === 2 ) {
	merge( args[ 0 ], args[ 1 ] );
} else if ( command === 'weigh' && args.length === 1 ) {
	weigh( args[ 0 ] );
} else if ( command === 'timings' && args.length === 2 ) {
	timings( args[ 0 ], args[ 1 ] );
} else if ( command === 'plan' && args.length === 0 ) {
	// Past a quarter at the median the split is a guess: four of the specs went unlisted for eleven days with nothing
	// saying so (the 1.11.0 audit's ALL-I2-1, D-3350).
	const listed = new Set( [
		...config.elsewhere,
		...Object.values( config.seconds ).flatMap( Object.keys ),
	] );
	const unlisted = specs().filter( ( file ) => ! listed.has( file ) );
	if ( unlisted.length * 4 > specs().length ) {
		fail(
			`${ unlisted.length } of ${ specs().length } spec files are listed by no project in tools/e2e-shards.json, more than a quarter: weigh a green run's shard reports (node tools/e2e-shards.mjs weigh <folder>) and commit the file. Unlisted: ${ unlisted.join( ', ' ) }.`
		);
	}
	for ( const project of Object.keys( config.shards ) ) {
		const shards = split( project );
		const files = specs().filter( ( file ) =>
			shards.some( ( shard ) => shard.files.includes( file ) )
		);
		const placed = shards.flatMap( ( shard ) => shard.files );
		if (
			placed.length !== new Set( placed ).size ||
			placed.length !== files.length
		) {
			fail( `${ project }'s shards don't hold each of its files once.` );
		}
		console.log(
			`${ project }: ${ shards
				.map(
					( shard, k ) =>
						`shard ${ k + 1 } about ${ ( shard.seconds / 60 ).toFixed( 1 ) } min (${ shard.files.length } files)`
				)
				.join( ', ' ) }`
		);
	}
} else if ( command === 'verify' && args.length >= 2 ) {
	const traced = args
		.filter( ( arg ) => arg.startsWith( '--motion=' ) )
		.map( ( arg ) => arg.slice( '--motion='.length ) );
	const [ dir, ...projects ] = args.filter(
		( arg ) => ! arg.startsWith( '--motion=' )
	);
	if ( traced.some( ( project ) => ! projects.includes( project ) ) ) {
		fail( 'A --motion= project must be one of the projects verified.' );
	}
	verify( dir, projects, traced );
} else {
	fail(
		'Usage: node tools/e2e-shards.mjs count <project> | filters <project> <k> | matrix <project>... | rerun <attempt> <dir> | merge <previous> <new> | plan | verify <dir> [--motion=<project>]... <project>... | weigh <dir> | timings <report> <out>'
	);
}
