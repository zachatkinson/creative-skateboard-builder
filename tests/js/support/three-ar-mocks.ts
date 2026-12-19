import { vi } from 'vitest';

export const quick = {
	changed: vi.fn(),
	offer: vi.fn(),
	press: vi.fn( () => true ),
	close: vi.fn(),
};

export const session = {
	changed: vi.fn(),
	press: vi.fn( () => true ),
	turn: vi.fn(),
	exit: vi.fn(),
	close: vi.fn(),
};

export const gl = { name: 'gl' };
export const back = vi.fn();

export const board = { name: 'board' };

/** Whether the device's pointer is fine, as a mouse is: a desktop's. */
export const device = { fine: false };

export const drawn = {
	show: vi.fn(),
	look: vi.fn(),
	nudge: vi.fn(),
	play: vi.fn( () => Promise.resolve( true ) ),
	close: vi.fn(),
	board: vi.fn( () => board ),
	lend: vi.fn( () => back ),
	gl,
};

const hoisted = vi.hoisted( () => ( {
	loaded: { quickLook: vi.fn(), webXr: vi.fn() },
	opened: {
		open: vi.fn(),
		tricks: {},
		ar: vi.fn(),
		source: vi.fn(),
	},
	route: { offered: vi.fn() },
	coder: { qr: vi.fn() },
} ) );

export const { loaded, opened, route, coder } = hoisted;

vi.mock( '../../../assets/src/builder/three/index', () => hoisted.opened );
vi.mock( '../../../assets/src/builder/ar-offered', () => hoisted.route );
vi.mock( '../../../assets/src/builder/qr', () => hoisted.coder );
