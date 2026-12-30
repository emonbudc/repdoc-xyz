import React from 'react';
import { C, Copy, DATA, Lang, MONO, T, num } from '../constants';
import { bump, clamp01, mix, prog, sp, E } from '../anim';
import { CheckIcon, Dot, Spinner, WipeText, glass } from './ui';

const NavIcon: React.FC<{ d: string; active?: boolean }> = ({ d, active }) => (
  <div
    style={{
      width: 34,
      height: 34,
      borderRadius: 11,
      display: 'grid',
      placeItems: 'center',
      background: active ? 'linear-gradient(145deg,#0a66ff,#38bdf8)' : 'transparent',
      color: active ? '#fff' : C.faint,
      boxShadow: active ? '0 8px 16px -6px rgba(10,102,255,0.6)' : undefined,
    }}
  >
    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.1} strokeLinecap="round" strokeLinejoin="round">
      <path d={d} />
    </svg>
  </div>
);

export const BrowserPanel: React.FC<{
  frame: number;
  copy: Copy;
  lang: Lang;
  z: number;
}> = ({ frame, copy, lang, z }) => {
  const filledFlags = T.fields.map((at) => frame >= at);
  const filledCount = filledFlags.filter(Boolean).length;
  const fillRatio =
    frame < T.fields[0]
      ? 0
      : prog(frame, T.fields[0], T.fields[T.fields.length - 1] + 14, E.settle);

  const isScanning = frame < T.aiOpen[0];
  const isDraftIn = frame >= T.aiOpen[0] && frame < T.fields[0];
  const isFilling = frame >= T.fields[0] && frame < T.done;
  const isDone = frame >= T.done;

  const donePop = isDone ? sp(frame, T.done, { damping: 14, stiffness: 190 }) : 0;
  const sweepT = prog(frame, T.sweep[0], T.sweep[1], E.glide);
  const sweepActive = frame >= T.sweep[0] && frame <= T.sweep[1];
  const dimOverlay = mix(0, 0.24, prog(frame, T.aiOpen[0], T.aiOpen[1])) * (1 - prog(frame, T.optionsOut[0], T.optionsOut[1]));

  return (
    <div
      style={{
        position: 'relative',
        width: '100%',
        height: '100%',
        borderRadius: 24,
        overflow: 'hidden',
        display: 'flex',
        flexDirection: 'column',
        ...glass(z, 0.92, 1.1),
      }}
    >
      {/* Top browser chrome */}
      <div
        style={{
          height: 46,
          flex: 'none',
          display: 'flex',
          alignItems: 'center',
          gap: 12,
          padding: '0 16px',
          background: 'linear-gradient(180deg, rgba(255,255,255,0.96), rgba(241,246,254,0.88))',
          borderBottom: `1px solid ${C.line}`,
        }}
      >
        <div style={{ display: 'flex', gap: 7, alignItems: 'center' }}>
          <i style={{ width: 10.5, height: 10.5, borderRadius: 99, background: '#ff5f57', boxShadow: 'inset 0 0 0 0.5px rgba(0,0,0,0.12)' }} />
          <i style={{ width: 10.5, height: 10.5, borderRadius: 99, background: '#febc2e', boxShadow: 'inset 0 0 0 0.5px rgba(0,0,0,0.12)' }} />
          <i style={{ width: 10.5, height: 10.5, borderRadius: 99, background: '#28c840', boxShadow: 'inset 0 0 0 0.5px rgba(0,0,0,0.12)' }} />
        </div>

        {/* active tab */}
        <div
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: 6,
            padding: '5px 12px',
            borderRadius: 10,
            background: '#fff',
            border: `1px solid ${C.line}`,
            fontSize: 11.5,
            fontWeight: 700,
            color: C.ink,
            boxShadow: '0 2px 6px -3px rgba(15,23,42,0.12)',
          }}
        >
          <i style={{ width: 14, height: 14, borderRadius: 4, background: 'linear-gradient(145deg,#0a66ff,#38bdf8)', display: 'grid', placeItems: 'center', color: '#fff', fontSize: 8.5, fontStyle: 'normal', fontWeight: 800 }}>R</i>
          Repdoc Workspace
        </div>

        {/* url bar */}
        <div
          style={{
            flex: 1,
            height: 28,
            borderRadius: 9,
            background: 'rgba(234,241,251,0.72)',
            border: `1px solid ${C.line}`,
            display: 'flex',
            alignItems: 'center',
            gap: 7,
            padding: '0 11px',
            fontSize: 11,
            fontFamily: MONO,
            color: C.muted,
          }}
        >
          <svg width={10} height={10} viewBox="0 0 24 24" fill="none" stroke={C.successIcon} strokeWidth={2.5}>
            <rect x="5" y="11" width="14" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
          </svg>
          <span>repdoc.xyz/form/bdris-application</span>
        </div>

        {/* extension pill */}
        <div
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: 6,
            padding: '4px 10px 4px 4px',
            borderRadius: 99,
            background: frame >= T.aiOpen[0] ? 'rgba(10,102,255,0.10)' : 'rgba(255,255,255,0.85)',
            border: `1px solid ${frame >= T.aiOpen[0] ? 'rgba(10,102,255,0.34)' : C.line}`,
            boxShadow: frame >= T.aiOpen[0] && frame < T.optionsOut[1] ? '0 0 14px rgba(10,102,255,0.28)' : undefined,
          }}
        >
          <i style={{ width: 20, height: 20, borderRadius: 99, background: 'linear-gradient(145deg,#0a66ff,#38bdf8)', color: '#fff', fontSize: 10, fontStyle: 'normal', fontWeight: 800, display: 'grid', placeItems: 'center' }}>R</i>
          <span style={{ fontSize: 10, fontWeight: 700, color: C.primaryDark, whiteSpace: 'nowrap' }}>{copy.ext}</span>
        </div>
      </div>

      {/* Main app body */}
      <div style={{ position: 'relative', flex: 1, display: 'flex', minHeight: 0, background: 'linear-gradient(180deg,#f8fbff,#f1f6fe)' }}>
        {/* Left slim SaaS rail */}
        <div
          style={{
            width: 58,
            flex: 'none',
            background: 'rgba(255,255,255,0.72)',
            borderRight: `1px solid ${C.line}`,
            padding: '18px 0',
            display: 'flex',
            flexDirection: 'column',
            alignItems: 'center',
            gap: 10,
          }}
        >
          <NavIcon d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
          <NavIcon d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6" />
          <NavIcon d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2zM8 9h8M8 13h8M8 17h5" active />
          <NavIcon d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z" />
          <div style={{ marginTop: 'auto', display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 6 }}>
            <Dot color="#16a34a" size={8} glow={0.3 + bump(frame % 45, 0, 45) * 0.6} />
          </div>
        </div>

        {/* Form workspace */}
        <div style={{ position: 'relative', flex: 1, padding: '24px 28px 20px', display: 'flex', flexDirection: 'column', gap: 16 }}>
          {/* Workspace header */}
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
              <div style={{ fontSize: 21, fontWeight: 800, color: C.ink, letterSpacing: -0.2 }}>{copy.formTitle}</div>
              <span
                style={{
                  fontSize: 10.5,
                  fontWeight: 700,
                  padding: '4px 10px',
                  borderRadius: 99,
                  background: 'rgba(10,102,255,0.08)',
                  color: C.primaryDark,
                  border: '1px solid rgba(10,102,255,0.16)',
                  fontFamily: MONO,
                }}
              >
                NID · BDRIS
              </span>
            </div>

            {/* Dynamic status pill */}
            <div>
              {isScanning && (
                <span style={{ display: 'inline-flex', alignItems: 'center', gap: 7, fontSize: 11.5, fontWeight: 700, padding: '6px 12px', borderRadius: 99, background: '#fff', border: `1px solid ${C.line}`, color: C.primaryDark }}>
                  <Spinner frame={frame} size={13} />
                  {copy.scanning}
                </span>
              )}
              {isDraftIn && (
                <span style={{ display: 'inline-flex', alignItems: 'center', gap: 7, fontSize: 11.5, fontWeight: 700, padding: '6px 12px', borderRadius: 99, background: C.tint2, border: '1px solid rgba(10,102,255,0.28)', color: C.primaryDark }}>
                  <Dot color={C.primary} size={7} glow={0.6} />
                  {copy.draftIn}
                </span>
              )}
              {isFilling && (
                <span style={{ display: 'inline-flex', alignItems: 'center', gap: 7, fontSize: 11.5, fontWeight: 700, padding: '6px 12px', borderRadius: 99, background: 'rgba(56,189,248,0.14)', border: '1px solid rgba(2,132,199,0.28)', color: C.cyan }}>
                  <Spinner frame={frame} size={13} color={C.cyan} />
                  {copy.filling}
                </span>
              )}
              {isDone && (
                <span
                  style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: 6,
                    fontSize: 12,
                    fontWeight: 800,
                    padding: '6px 14px',
                    borderRadius: 99,
                    background: 'linear-gradient(135deg,#16a34a,#22c55e)',
                    color: '#fff',
                    boxShadow: '0 8px 18px -6px rgba(22,163,74,0.65)',
                    transform: `scale(${mix(0.65, 1, donePop)})`,
                  }}
                >
                  <CheckIcon size={13} color="#fff" draw={donePop} />
                  {copy.ready.replace(/\s*✓$/, '')}
                </span>
              )}
            </div>
          </div>

          {/* Form progress track */}
          <div style={{ height: 6, borderRadius: 99, background: 'rgba(10,102,255,0.10)', overflow: 'hidden' }}>
            <i
              style={{
                display: 'block',
                height: '100%',
                width: `${(fillRatio * 100).toFixed(2)}%`,
                borderRadius: 99,
                background: isDone
                  ? 'linear-gradient(90deg,#16a34a,#22c55e)'
                  : 'linear-gradient(90deg,#0a66ff,#38bdf8,#16a34a)',
                boxShadow: fillRatio > 0.01 ? '0 0 12px rgba(56,189,248,0.65)' : undefined,
              }}
            />
          </div>

          {/* 5-field form grid */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 14, flex: 1 }}>
            {DATA.form.map((val, i) => {
              const at = T.fields[i];
              const isFull = i === 4;
              const isFilled = frame >= at;
              const wipe = clamp01((frame - at) / 12);
              const pop = isFilled ? sp(frame, at + 8, { damping: 14, stiffness: 220 }) : 0;
              const highlight = bump(frame, at, at + 18);
              const shimmerX = ((frame * 2.4 + i * 28) % 140) - 20;

              return (
                <div
                  key={i}
                  style={{
                    position: 'relative',
                    gridColumn: isFull ? '1 / -1' : undefined,
                    minHeight: isFull ? 86 : 98,
                    borderRadius: 16,
                    padding: '15px 18px',
                    boxSizing: 'border-box',
                    background: isFilled
                      ? `linear-gradient(180deg, #ffffff, rgba(240,253,244,${0.55 + highlight * 0.25}))`
                      : '#ffffff',
                    border: `1.5px solid ${
                      highlight > 0.25
                        ? 'rgba(10,102,255,0.55)'
                        : isFilled
                          ? 'rgba(22,163,74,0.34)'
                          : C.line
                    }`,
                    boxShadow:
                      highlight > 0.1
                        ? `0 10px 24px -10px rgba(10,102,255,${0.32 * highlight}), 0 0 0 3px rgba(56,189,248,${0.18 * highlight})`
                        : '0 4px 14px -8px rgba(15,23,42,0.08)',
                    display: 'flex',
                    flexDirection: 'column',
                    justifyContent: 'center',
                    gap: 12,
                    overflow: 'hidden',
                  }}
                >
                  <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
                    <label
                      style={{
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: 6,
                        fontSize: 12,
                        fontWeight: 700,
                        color: isFilled ? C.success : C.muted,
                      }}
                    >
                      <i
                        style={{
                          width: 7,
                          height: 7,
                          borderRadius: 99,
                          background: isFilled ? '#16a34a' : '#cbd5e1',
                          boxShadow: isFilled ? '0 0 0 3px rgba(22,163,74,0.16)' : undefined,
                        }}
                      />
                      {copy.formLabels[i]}
                    </label>
                    <span
                      style={{
                        width: 22,
                        height: 22,
                        borderRadius: 99,
                        display: 'grid',
                        placeItems: 'center',
                        background: isFilled ? 'linear-gradient(145deg,#16a34a,#22c55e)' : 'rgba(226,232,240,0.65)',
                        transform: `scale(${isFilled ? mix(0.45, 1, pop) : 0.86})`,
                        boxShadow: isFilled ? '0 5px 12px -4px rgba(22,163,74,0.58)' : undefined,
                      }}
                    >
                      <CheckIcon size={12} color="#fff" draw={isFilled ? pop : 0} />
                    </span>
                  </div>

                  <div style={{ minHeight: 30, display: 'flex', alignItems: 'center' }}>
                    {isFilled ? (
                      <WipeText
                        text={val}
                        t={wipe}
                        caret={wipe > 0 && wipe < 1}
                        color={C.primary}
                        style={{
                          fontSize: i === 2 ? 19 : 20,
                          fontWeight: 800,
                          color: C.ink,
                          fontFamily: i === 2 ? MONO : undefined,
                          letterSpacing: i === 2 ? 0.5 : -0.1,
                        }}
                      />
                    ) : (
                      <div
                        style={{
                          width: ['76%', '68%', '52%', '70%', '58%'][i],
                          height: 11,
                          borderRadius: 6,
                          background: `linear-gradient(90deg, #e7eef8 ${shimmerX - 24}%, #f6f9fe ${shimmerX}%, #e7eef8 ${shimmerX + 24}%)`,
                        }}
                      />
                    )}
                  </div>
                </div>
              );
            })}
          </div>

          {/* Workspace footer */}
          <div
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              paddingTop: 10,
              borderTop: `1px solid ${C.line2}`,
              fontSize: 11.5,
              fontWeight: 700,
              color: C.muted,
            }}
          >
            <span style={{ display: 'inline-flex', alignItems: 'center', gap: 7 }}>
              <Dot color="#16a34a" size={7} glow={0.4 + bump(frame % 40, 0, 40) * 0.4} />
              {copy.sync}
            </span>
            <div style={{ display: 'inline-flex', alignItems: 'center', gap: 12 }}>
              <span style={{ color: C.faint }}>{copy.del24}</span>
              <span
                style={{
                  fontFamily: MONO,
                  fontSize: 12.5,
                  fontWeight: 800,
                  color: isDone ? C.success : C.primaryDark,
                  padding: '3px 9px',
                  borderRadius: 8,
                  background: isDone ? C.successBg : C.tint2,
                }}
              >
                {num(`${filledCount}/5`, lang)}
              </span>
            </div>
          </div>

          {/* Soft backdrop tint while AI/Options modals sit in front */}
          {dimOverlay > 0.005 && (
            <div
              style={{
                position: 'absolute',
                inset: 0,
                background: 'linear-gradient(120deg, rgba(226,238,255,0.22), rgba(242,246,252,0.58))',
                opacity: dimOverlay,
                pointerEvents: 'none',
              }}
            />
          )}

          {/* Cinematic light sweep once form completes */}
          {sweepActive && (
            <div
              style={{
                position: 'absolute',
                inset: 0,
                pointerEvents: 'none',
                background: `linear-gradient(112deg, transparent ${(sweepT * 150 - 36).toFixed(1)}%, rgba(255,255,255,0.62) ${(sweepT * 150 - 16).toFixed(1)}%, transparent ${(sweepT * 150 + 4).toFixed(1)}%)`,
              }}
            />
          )}
        </div>
      </div>
    </div>
  );
};
