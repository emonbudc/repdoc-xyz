import { Easing, interpolate, spring } from 'remotion';
import { FPS } from './constants';

export const clamp01 = (v: number) => (v < 0 ? 0 : v > 1 ? 1 : v);
export const mix = (a: number, b: number, t: number) => a + (b - a) * t;

/** Cinematic easings (named for intent, not curve). */
export const E = {
  glide: Easing.bezier(0.45, 0, 0.18, 1), // camera / large moves
  settle: Easing.bezier(0.16, 1, 0.3, 1), // UI arriving (expo-out feel)
  lift: Easing.bezier(0.33, 0, 0.12, 1),
  exit: Easing.bezier(0.6, 0, 0.84, 0.2),
  linear: (t: number) => t,
};

/** Eased 0→1 progress between frames a and b. */
export const prog = (frame: number, a: number, b: number, ease: (t: number) => number = E.settle) =>
  ease(clamp01((frame - a) / Math.max(1, b - a)));

/** 0→1→0 bump between a and b (peak at the middle). */
export const bump = (frame: number, a: number, b: number) => {
  const t = clamp01((frame - a) / Math.max(1, b - a));
  return Math.sin(t * Math.PI);
};

/** Physically based arrival, starting at `from` frame. */
export const sp = (frame: number, from: number, cfg: { damping?: number; stiffness?: number; mass?: number } = {}) =>
  spring({ frame: frame - from, fps: FPS, config: { damping: 18, stiffness: 140, mass: 0.9, ...cfg } });

/** Piecewise keyframes with per-segment easing. */
export const keys = (frame: number, k: ReadonlyArray<readonly [number, number]>, ease: (t: number) => number = E.glide) => {
  if (frame <= k[0][0]) return k[0][1];
  for (let i = 1; i < k.length; i++) {
    const [f1, v1] = k[i];
    const [f0, v0] = k[i - 1];
    if (frame <= f1) return interpolate(frame, [f0, f1], [v0, v1], { easing: ease, extrapolateLeft: 'clamp', extrapolateRight: 'clamp' });
  }
  return k[k.length - 1][1];
};

/* ── Camera ──────────────────────────────────────────────────── */
export type Cam = { fx: number; fy: number; zoom: number; rx: number; ry: number; rz?: number };
export type CamKey = readonly [number, Cam];

/**
 * Smooth camera: Catmull-Rom through keys in time, so the move never
 * dead-stops on a key (no "move-hold-move" robot feel), then a light ease
 * at each segment for weight.
 */
export const camAt = (frame: number, ks: ReadonlyArray<CamKey>): Cam => {
  const n = ks.length;
  if (frame <= ks[0][0]) return ks[0][1];
  if (frame >= ks[n - 1][0]) return ks[n - 1][1];
  let i = 1;
  while (i < n && frame > ks[i][0]) i++;
  const p0 = ks[Math.max(0, i - 2)][1];
  const p1 = ks[i - 1][1];
  const p2 = ks[i][1];
  const p3 = ks[Math.min(n - 1, i + 1)][1];
  const raw = (frame - ks[i - 1][0]) / (ks[i][0] - ks[i - 1][0]);
  // 70% linear keeps momentum through keys, 30% smoothstep adds weight.
  const t = raw * 0.7 + raw * raw * (3 - 2 * raw) * 0.3;
  const cr = (a: number, b: number, c: number, d: number) => {
    const t2 = t * t;
    const t3 = t2 * t;
    // tension 0.5, with tangents damped to avoid overshoot on uneven gaps
    const m1 = (c - a) * 0.38;
    const m2 = (d - b) * 0.38;
    return (2 * t3 - 3 * t2 + 1) * b + (t3 - 2 * t2 + t) * m1 + (-2 * t3 + 3 * t2) * c + (t3 - t2) * m2;
  };
  return {
    fx: cr(p0.fx, p1.fx, p2.fx, p3.fx),
    fy: cr(p0.fy, p1.fy, p2.fy, p3.fy),
    zoom: cr(p0.zoom, p1.zoom, p2.zoom, p3.zoom),
    rx: cr(p0.rx, p1.rx, p2.rx, p3.rx),
    ry: cr(p0.ry, p1.ry, p2.ry, p3.ry),
    rz: cr(p0.rz ?? 0, p1.rz ?? 0, p2.rz ?? 0, p3.rz ?? 0),
  };
};

/** Quadratic bezier point. */
export const qb = (t: number, a: number, c: number, b: number) => (1 - t) * (1 - t) * a + 2 * (1 - t) * t * c + t * t * b;

/** Dimensional shadow for a layer floating `z` px above the browser plane. */
export const depthShadow = (z: number, strength = 1) => {
  const zz = Math.max(0, z);
  return [
    `0 ${Math.round(2 + zz * 0.05)}px ${Math.round(4 + zz * 0.06)}px rgba(15,23,42,${(0.06 * strength).toFixed(3)})`,
    `0 ${Math.round(14 + zz * 0.22)}px ${Math.round(30 + zz * 0.5)}px -${Math.round(8 + zz * 0.08)}px rgba(10,64,170,${(0.22 * strength).toFixed(3)})`,
    `0 ${Math.round(40 + zz * 0.4)}px ${Math.round(80 + zz * 0.8)}px -${Math.round(30 + zz * 0.15)}px rgba(10,40,120,${(0.18 * strength).toFixed(3)})`,
  ].join(', ');
};
