/**
 * CasaPro OS design system barrel. Import primitives, tokens, motion, and theme
 * from '@/design'. Shells live in '@/Layouts' (they consume this barrel).
 */
export * from './primitives';
export * from './tokens';
export * from './motion';
export * from './lib';
export { DesignProvider, useTheme, useTextScaleControl } from './theme/DesignProvider';
export type { DesignProviderProps } from './theme/DesignProvider';
