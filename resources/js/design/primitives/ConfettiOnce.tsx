import { useEffect, useRef } from 'react';
import { useAppReducedMotion } from '../lib/useAppReducedMotion';
import { colors } from '../tokens/colors';

export interface ConfettiOnceProps {
  /** Fire the single burst. Payment success ONLY (R2 Section 5.1). */
  fire: boolean;
  onDone?: () => void;
  colors?: string[];
}

interface Particle {
  x: number;
  y: number;
  vx: number;
  vy: number;
  rot: number;
  vr: number;
  color: string;
  size: number;
}

/**
 * The single confetti moment, permitted at payment success only. One gravity-driven
 * burst, no loop, ~1200ms. Fully suppressed under reduced motion (the fallback is
 * simply no confetti; the success check and ticker carry the moment). Canvas-based,
 * no dependency, no inline style strings that would need CSP relaxation.
 */
export function ConfettiOnce({ fire, onDone, colors: palette }: ConfettiOnceProps) {
  const canvasRef = useRef<HTMLCanvasElement | null>(null);
  const reduced = useAppReducedMotion();
  const firedRef = useRef(false);

  useEffect(() => {
    if (!fire || reduced || firedRef.current) {
      if (fire && reduced) onDone?.();
      return;
    }
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    firedRef.current = true;
    const dpr = window.devicePixelRatio || 1;
    const w = (canvas.width = canvas.offsetWidth * dpr);
    const h = (canvas.height = canvas.offsetHeight * dpr);
    const pool = palette ?? [colors.gold, colors.jade, colors.goldSoft];

    const particles: Particle[] = Array.from({ length: 90 }).map(() => ({
      x: w / 2,
      y: h * 0.4,
      vx: (Math.random() - 0.5) * 14 * dpr,
      vy: (Math.random() * -12 - 4) * dpr,
      rot: Math.random() * Math.PI,
      vr: (Math.random() - 0.5) * 0.3,
      color: pool[Math.floor(Math.random() * pool.length)],
      size: (Math.random() * 6 + 4) * dpr,
    }));

    const gravity = 0.35 * dpr;
    const start = performance.now();
    let raf = 0;

    const frame = (now: number) => {
      const elapsed = now - start;
      ctx.clearRect(0, 0, w, h);
      for (const p of particles) {
        p.vy += gravity;
        p.x += p.vx;
        p.y += p.vy;
        p.rot += p.vr;
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.globalAlpha = Math.max(0, 1 - elapsed / 1200);
        ctx.fillStyle = p.color;
        ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.5);
        ctx.restore();
      }
      if (elapsed < 1200) {
        raf = requestAnimationFrame(frame);
      } else {
        ctx.clearRect(0, 0, w, h);
        onDone?.();
      }
    };
    raf = requestAnimationFrame(frame);
    return () => cancelAnimationFrame(raf);
  }, [fire, reduced, onDone, palette]);

  if (!fire) return null;
  return <canvas ref={canvasRef} className="pointer-events-none fixed inset-0 z-[70] h-full w-full" aria-hidden="true" />;
}
