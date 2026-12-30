import React from 'react';
import { C, Copy, L, MONO, T, TARGET } from '../constants';
import { bump, clamp01, mix, prog, qb, sp, E } from '../anim';
import { CheckIcon } from './ui';

/* Deterministic floating light motes for subtle depth atmosphere */
const PARTICLES = Array.from({ length: 22 }).map((_, i) => {
  const seed = (i * 9301 + 49297) % 233280;
  const r1 = seed / 233280;
  const r2 = ((i * 4271 + 17293) % 233280) / 233280;
  const r3 = ((i * 6113 + 31337) % 233280) / 233280;
  return {
    x: 80 + r1 * 1120,
    y: 60 + r2 * 680,
    size: 2.5 + r3 * 4.5,
    speed: 0.4 + r1 * 0.7,
    phase: r2 * Math.PI * 2,
    alpha: 0.16 + r3 * 0.28,
    hue: i % 3 === 0 ? '#0a66ff' : i % 3 === 1 ? '#38bdf8' : '#16a34a',
  };
});

export const Backdrop: React.FC<{ frame: number; camX: number; camY: number }> = ({ frame, camX, camY }) => (
  <div style={{ position: 'absolute', inset: 0, overflow: 'hidden', pointerEvents: 'none' }}>
    {/* Soft studio key + rim lights */}
    <div
      style={{
        position: 'absolute',
        inset: '-10%',
        background: `
          radial-gradient(640px 440px at ${(18 - camX * 0.015).toFixed(1)}% ${(16 - camY * 0.015).toFixed(1)}%, rgba(10,102,255,0.16), transparent 68%),
          radial-gradient(620px 420px at ${(84 - camX * 0.02).toFixed(1)}% ${(80 - camY * 0.02).toFixed(1)}%, rgba(56,189,248,0.18), transparent 68%),
          radial-gradient(500px 360px at ${(60 + Math.sin(frame * 0.012) * 8).toFixed(1)}% ${(14 + Math.cos(frame * 0.01) * 5).toFixed(1)}%, rgba(22,163,74,0.08), transparent 72%),
          linear-gradient(155deg, #fbfdff 0%, #f0f6fe 52%, #e8f1fd 100%)
        `,
      }}
    />

    {/* Architectural dot grid fading gently toward edges */}
    <div
      style={{
        position: 'absolute',
        inset: 0,
        backgroundImage: 'radial-gradient(rgba(10,102,255,0.12) 1.2px, transparent 1.2px)',
        backgroundSize: '30px 30px',
        transform: `translate3d(${(-camX * 0.04).toFixed(1)}px, ${(-camY * 0.04).toFixed(1)}px, 0)`,
        maskImage: 'radial-gradient(ellipse 78% 72% at 50% 50%, #000 35%, transparent 100%)',
        WebkitMaskImage: 'radial-gradient(ellipse 78% 72% at 50% 50%, #000 35%, transparent 100%)',
        opacity: 0.65,
      }}
    />

    {/* Subtle floating particles */}
    {PARTICLES.map((p, i) => {
      const dx = Math.sin(frame * 0.018 * p.speed + p.phase) * 14 - camX * 0.06 * p.speed;
      const dy = Math.cos(frame * 0.015 * p.speed + p.phase) * 12 - camY * 0.06 * p.speed;
      return (
        <i
          key={i}
          style={{
            position: 'absolute',
            left: p.x + dx,
            top: p.y + dy,
            width: p.size,
            height: p.size,
            borderRadius: 99,
            background: p.hue,
            opacity: p.alpha * (0.7 + 0.3 * Math.sin(frame * 0.05 + p.phase)),
            boxShadow: `0 0 ${p.size * 3}px ${p.hue}`,
          }}
        />
      );
    })}
  </div>
);

/* Luminous bezier data streams connecting Phone/OCR -> Browser AI extension */
export const DataStreams: React.FC<{ frame: number }> = ({ frame }) => {
  const [a, b] = T.streams;
  if (frame < a - 4 || frame > b + 24) return null;
  const master = clamp01((frame - (a - 4)) / 8) * clamp01((b + 24 - frame) / 14);

  const sx = L.ocr.x + L.ocr.w - 14;
  const sy = L.ocr.y + 185;
  const ex = L.browser.x + L.browser.w - 255;
  const ey = L.browser.y + 215;

  const paths = [
    { d: `M ${sx} ${sy - 46} C ${sx + 92} ${sy - 115}, ${ex - 96} ${ey - 95}, ${ex} ${ey - 30}`, sy: sy - 46, ey: ey - 30, cx: (sx + ex) / 2, cy: sy - 102, color: '#0a66ff', delay: 0 },
    { d: `M ${sx} ${sy} C ${sx + 100} ${sy - 26}, ${ex - 100} ${ey + 8}, ${ex} ${ey + 12}`, sy, ey: ey + 12, cx: (sx + ex) / 2, cy: sy - 14, color: '#38bdf8', delay: 6 },
    { d: `M ${sx} ${sy + 48} C ${sx + 90} ${sy + 118}, ${ex - 92} ${ey + 92}, ${ex} ${ey + 54}`, sy: sy + 48, ey: ey + 54, cx: (sx + ex) / 2, cy: sy + 96, color: '#16a34a', delay: 12 },
  ];

  return (
    <div
      style={{
        position: 'absolute',
        inset: 0,
        transform: 'translateZ(228px)',
        pointerEvents: 'none',
        opacity: master,
      }}
    >
      <svg width={1280} height={800} viewBox="0 0 1280 800" style={{ position: 'absolute', inset: 0, overflow: 'visible' }}>
        <defs>
          <filter id="rdGlow" x="-40%" y="-40%" width="180%" height="180%">
            <feGaussianBlur stdDeviation="4.5" result="blur" />
            <feMerge>
              <feMergeNode in="blur" />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>
        </defs>
        {paths.map((p, i) => {
          const t = prog(frame, a + p.delay, b - 4 + p.delay * 0.4, E.glide);
          const px = qb(t, sx, p.cx, ex);
          const py = qb(t, p.sy, p.cy, p.ey);
          return (
            <g key={i}>
              <path d={p.d} fill="none" stroke={p.color} strokeOpacity={0.22} strokeWidth={2.5} strokeDasharray="6 8" />
              <path
                d={p.d}
                fill="none"
                stroke={p.color}
                strokeWidth={3}
                strokeLinecap="round"
                pathLength={1}
                strokeDasharray="0.24 1"
                strokeDashoffset={1 - t * 1.24}
                filter="url(#rdGlow)"
              />
              {t > 0.02 && t < 0.98 && (
                <g transform={`translate(${px}, ${py})`}>
                  <circle r={11} fill={p.color} fillOpacity={0.24} />
                  <circle r={5.5} fill="#fff" stroke={p.color} strokeWidth={2.5} />
                </g>
              )}
            </g>
          );
        })}
      </svg>

      {/* Travelling data pill */}
      {(() => {
        const pt = prog(frame, a + 4, b - 2, E.glide);
        if (pt <= 0.01 || pt >= 0.99) return null;
        const x = qb(pt, sx, (sx + ex) / 2, ex);
        const y = qb(pt, sy - 10, sy - 76, ey - 10);
        return (
          <div
            style={{
              position: 'absolute',
              left: x,
              top: y,
              transform: `translate(-50%, -50%) scale(${mix(0.82, 1.05, Math.sin(pt * Math.PI))})`,
              padding: '6px 12px',
              borderRadius: 99,
              background: 'linear-gradient(135deg,#0a66ff,#38bdf8)',
              color: '#fff',
              fontSize: 10.5,
              fontWeight: 800,
              fontFamily: MONO,
              boxShadow: '0 10px 26px -6px rgba(10,102,255,0.68), 0 0 0 3px rgba(255,255,255,0.85)',
              whiteSpace: 'nowrap',
            }}
          >
            JSON · 2 docs ↗
          </div>
        );
      })()}
    </div>
  );
};

/* Choreographed pointer cursor + radial click ripples */
export const CursorActor: React.FC<{ frame: number }> = ({ frame }) => {
  if (frame < T.cursorIn - 2 || frame > T.fillClick + 22) return null;

  const start = { x: L.options.x + L.options.w - 40, y: L.options.y + L.options.h - 20 };
  const nid = TARGET.nidCard;
  const btn = TARGET.fillBtn;

  let x = start.x;
  let y = start.y;
  if (frame < T.pickClick) {
    const t = prog(frame, T.cursorIn, T.pickClick - 2, E.glide);
    x = qb(t, start.x, (start.x + nid.x) / 2 + 40, nid.x);
    y = qb(t, start.y, nid.y + 72, nid.y);
  } else {
    const t = prog(frame, T.pickClick + 10, T.fillClick - 2, E.glide);
    x = qb(t, nid.x, nid.x + 120, btn.x);
    y = qb(t, nid.y, (nid.y + btn.y) / 2 - 22, btn.y);
  }

  const press = Math.max(
    bump(frame, T.pickClick - 2, T.pickClick + 6),
    bump(frame, T.fillClick - 2, T.fillClick + 6)
  );
  const fade = clamp01((frame - T.cursorIn + 2) / 6) * clamp01((T.fillClick + 22 - frame) / 10);

  const ripple = (at: number, cx: number, cy: number, color: string) => {
    if (frame < at || frame > at + 22) return null;
    const t = clamp01((frame - at) / 22);
    return (
      <div
        style={{
          position: 'absolute',
          left: cx,
          top: cy,
          width: 78,
          height: 78,
          marginLeft: -39,
          marginTop: -39,
          borderRadius: 99,
          border: `3px solid ${color}`,
          transform: `scale(${mix(0.2, 1.55, E.settle(t))})`,
          opacity: 1 - t,
          pointerEvents: 'none',
        }}
      />
    );
  };

  return (
    <div style={{ position: 'absolute', inset: 0, transform: 'translateZ(150px)', pointerEvents: 'none', opacity: fade }}>
      {ripple(T.pickClick, nid.x, nid.y, '#0a66ff')}
      {ripple(T.fillClick, btn.x, btn.y, '#16a34a')}
      <svg
        width={34}
        height={38}
        viewBox="0 0 28 32"
        style={{
          position: 'absolute',
          left: x - 4,
          top: y - 2,
          transform: `scale(${1 - press * 0.18}) rotate(${-press * 6}deg)`,
          transformOrigin: '4px 2px',
          filter: 'drop-shadow(0 8px 14px rgba(15,23,42,0.36))',
        }}
      >
        <path
          d="M4 2.5L23.5 16l-8.4 1.8L11.2 27.5 4 2.5z"
          fill="#0f172a"
          stroke="#ffffff"
          strokeWidth={2.2}
          strokeLinejoin="round"
        />
      </svg>
    </div>
  );
};

/* Floating glass completion toast (Chapter 6) */
export const DoneToast: React.FC<{ frame: number; copy: Copy }> = ({ frame, copy }) => {
  const [a, b] = T.toast;
  if (frame < a - 2 || frame > b + 12) return null;
  const enter = sp(frame, a, { damping: 14, stiffness: 180 });
  const exit = clamp01((b + 12 - frame) / 14);
  const o = clamp01(enter * 1.4) * exit;

  return (
    <div
      style={{
        position: 'absolute',
        left: '50%',
        bottom: 42,
        transform: `translate3d(-50%, ${(1 - enter) * 32 - (1 - exit) * 18}px, 165px) scale(${mix(0.88, 1, enter)})`,
        opacity: o,
        display: 'flex',
        alignItems: 'center',
        gap: 13,
        padding: '13px 22px 13px 14px',
        borderRadius: 99,
        background: 'rgba(255,255,255,0.95)',
        border: '1.5px solid rgba(22,163,74,0.32)',
        boxShadow: '0 22px 48px -14px rgba(22,163,74,0.38), 0 6px 16px -6px rgba(15,23,42,0.12), inset 0 1px 0 #fff',
        backdropFilter: 'blur(18px)',
        WebkitBackdropFilter: 'blur(18px)',
        pointerEvents: 'none',
        whiteSpace: 'nowrap',
      }}
    >
      <div
        style={{
          width: 36,
          height: 36,
          borderRadius: 99,
          background: 'linear-gradient(145deg,#16a34a,#22c55e)',
          display: 'grid',
          placeItems: 'center',
          boxShadow: '0 8px 18px -6px rgba(22,163,74,0.6)',
        }}
      >
        <CheckIcon size={18} color="#fff" draw={enter} />
      </div>
      <div>
        <div style={{ fontSize: 15, fontWeight: 800, color: C.ink, lineHeight: '18px' }}>{copy.toastA}</div>
        <div style={{ fontSize: 11.5, fontWeight: 600, color: C.success }}>{copy.toastB}</div>
      </div>
    </div>
  );
};
