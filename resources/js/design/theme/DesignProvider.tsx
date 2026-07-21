import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { MotionConfig } from 'framer-motion';
import type { Density, Theme } from '../tokens/themes';
import type { TextScale } from '../tokens/type';
import { ToastProvider } from '../primitives/Toast';

interface ThemeContextValue {
  theme: Theme;
  setTheme: (t: Theme) => void;
  density: Density;
  setDensity: (d: Density) => void;
  textScale: TextScale;
  setTextScale: (s: TextScale) => void;
  reduceMotion: boolean;
  setReduceMotion: (b: boolean) => void;
}

const ThemeContext = createContext<ThemeContextValue | null>(null);

export function useTheme(): ThemeContextValue {
  const ctx = useContext(ThemeContext);
  if (!ctx) {
    throw new Error('useTheme must be used within <DesignProvider>');
  }
  return ctx;
}

function apply(root: HTMLElement, theme: Theme, density: Density, textScale: TextScale, reduceMotion: boolean) {
  root.setAttribute('data-theme', theme);
  root.setAttribute('data-density', density);
  root.setAttribute('data-text-scale', textScale);
  root.setAttribute('data-reduce-motion', reduceMotion ? 'true' : 'false');
  // Keep the legacy .dark / .light class in sync (gate uses the dark scheme).
  root.classList.toggle('light', theme === 'light');
  root.classList.toggle('dark', theme !== 'light');
}

export interface DesignProviderProps {
  children: ReactNode;
  defaultTheme?: Theme;
  defaultDensity?: Density;
}

export function DesignProvider({ children, defaultTheme = 'dark', defaultDensity = 'comfortable' }: DesignProviderProps) {
  const [theme, setTheme] = useState<Theme>(defaultTheme);
  const [density, setDensity] = useState<Density>(defaultDensity);
  const [textScale, setTextScale] = useState<TextScale>('A');
  const [reduceMotion, setReduceMotion] = useState<boolean>(false);

  useEffect(() => {
    if (typeof document === 'undefined') return;
    apply(document.documentElement, theme, density, textScale, reduceMotion);
  }, [theme, density, textScale, reduceMotion]);

  const value = useMemo<ThemeContextValue>(
    () => ({
      theme,
      setTheme,
      density,
      setDensity,
      textScale,
      setTextScale,
      reduceMotion,
      setReduceMotion,
    }),
    [theme, density, textScale, reduceMotion],
  );

  // In-app Reduce motion forces MotionConfig to "always"; otherwise honor the OS.
  const reducedMotionMode = reduceMotion ? 'always' : 'user';

  return (
    <ThemeContext.Provider value={value}>
      <MotionConfig reducedMotion={reducedMotionMode}>
        <ToastProvider>{children}</ToastProvider>
      </MotionConfig>
    </ThemeContext.Provider>
  );
}

/** Convenience hook: cycle a resident text scale A -> A+ -> A++ -> A. */
export function useTextScaleControl() {
  const { textScale, setTextScale } = useTheme();
  const cycle = useCallback(() => {
    setTextScale(textScale === 'A' ? 'A+' : textScale === 'A+' ? 'A++' : 'A');
  }, [textScale, setTextScale]);
  return { textScale, setTextScale, cycle };
}
