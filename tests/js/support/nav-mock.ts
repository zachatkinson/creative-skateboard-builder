import { vi } from 'vitest';

const hoisted = vi.hoisted( () => ( {
	navigator: { forget: vi.fn(), go: vi.fn(), drop: vi.fn() },
} ) );

/** The builder's navigation, stood in for where a test mocks '../../assets/src/builder/nav'. */
export const { navigator } = hoisted;

vi.mock( '../../../assets/src/builder/nav', () => ( {
	nav: () => hoisted.navigator,
} ) );
