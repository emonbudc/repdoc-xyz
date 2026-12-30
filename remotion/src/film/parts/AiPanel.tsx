import React from 'react';
import { C, Copy, DATA, Lang, MONO, OPT, OPT_CARD_W, T, num } from '../constants';
import { bump, clamp01, mix, prog, sp, E } from '../anim';
import { CheckIcon, Dot, SparkIcon, WarnIcon, glass } from './ui';

/* Animated circular confidence gauge */
const ConfidenceRing: React.FC<{ value: number; lang: Lang; label: string }> = ({ value, lang, label }) => {
  const r = 21;
  const circ = 2 * Math.PI * r;
  const offset = circ * (1 - clamp01(value / 100));
  return (
    <div style={{ display: 'flex', alignItems: 'center', gap: 9 }}>
      <div style={{ position: 'relative', width: 52, height: 52 }}>
        <svg width={52} height={52} viewBox="0 0 52 52" style={{ transform: 'rotate(-90deg)' }}>
          <defs>
            <linearGradient id="rdRingGrad" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stopColor="#0a66ff" />
              <stop offset="55%" stopColor="#38bdf8" />
              <stop offset="100%" stopColor="#16a34a" />
            </linearGradient>
          </defs>
          <circle cx="26" cy="26" r={r} fill="none" stroke="rgba(10,102,255,0.12)" strokeWidth="4.5" />
          <circle
            cx="26"
            cy="26"
            r={r}
            fill="none"
            stroke="url(#rdRingGrad)"
            strokeWidth="4.5"
            strokeLinecap="round"
            strokeDasharray={circ}
            strokeDashoffset={offset}
          />
        </svg>
        <div
          style={{
            position: 'absolute',
            inset: 0,
            display: 'grid',
            placeItems: 'center',
            fontSize: 12,
            fontWeight: 800,
            fontFamily: MONO,
            color: C.ink,
          }}
        >
          {num(Math.round(value), lang)}%
        </div>
      </div>
      <div style={{ fontSize: 10, fontWeight: 700, color: C.muted, lineHeight: '13px' }}>{label}</div>
    </div>
  );
};

/* Highlights differing grapheme/substring cleanly */
const DiffText: React.FC<{
  parts: readonly [string, string, string];
  highlight: number; // 0..1
  tone: 'amber' | 'red';
  mono?: boolean;
}> = ({ parts, highlight, tone, mono }) => {
  const bg = tone === 'amber' ? `rgba(245,158,11,${0.26 * highlight})` : `rgba(220,38,38,${0.18 * highlight})`;
  const fg = tone === 'amber' ? (highlight > 0.4 ? '#9a3412' : C.ink) : highlight > 0.4 ? '#b91c1c' : C.ink;
  const bd = tone === 'amber' ? `rgba(217,119,6,${0.48 * highlight})` : `rgba(220,38,38,${0.45 * highlight})`;
  return (
    <span style={{ fontFamily: mono ? MONO : undefined, whiteSpace: 'nowrap' }}>
      {parts[0]}
      <span
        style={{
          display: 'inline-block',
          padding: '0 2px',
          margin: '0 0.5px',
          borderRadius: 4,
          background: bg,
          color: fg,
          boxShadow: `inset 0 0 0 1px ${bd}`,
          fontWeight: 800,
        }}
      >
        {parts[1]}
      </span>
      {parts[2]}
    </span>
  );
};

/* ── Chapter 3: AI Analysis & Mismatch Matrix ─────────────────── */
export const AiAnalysisPanel: React.FC<{
  frame: number;
  copy: Copy;
  lang: Lang;
  z: number;
}> = ({ frame, copy, lang, z }) => {
  const ringVal = mix(0, 92, prog(frame, T.ring[0], T.ring[1], E.settle));
  const diffActive = frame >= T.diffFocus;
  const diffPulse = diffActive ? 0.4 + bump((frame - T.diffFocus) % 28, 0, 28) * 0.6 : 0;

  const rows: Array<{
    label: string;
    nid: readonly [string, string, string] | string;
    bdris: readonly [string, string, string] | string;
    mismatch: boolean;
    at: number;
  }> = [
    { label: copy.fieldName, nid: DATA.nid.nameBn, bdris: DATA.bdris.nameBn, mismatch: true, at: T.rows[0] },
    { label: copy.fieldNameEn, nid: DATA.nid.nameEn, bdris: DATA.bdris.nameEn, mismatch: true, at: T.rows[1] },
    { label: copy.fieldFather, nid: DATA.nid.father, bdris: DATA.bdris.father, mismatch: false, at: T.rows[2] },
    { label: copy.fieldDob, nid: DATA.nid.dob, bdris: DATA.bdris.dob, mismatch: false, at: T.rows[3] },
  ];

  const badgePop = diffActive ? sp(frame, T.diffFocus, { damping: 13, stiffness: 210 }) : 0;

  return (
    <div
      style={{
        position: 'relative',
        width: '100%',
        height: '100%',
        borderRadius: 24,
        padding: 24,
        boxSizing: 'border-box',
        display: 'flex',
        flexDirection: 'column',
        gap: 16,
        overflow: 'hidden',
        ...glass(z, 0.94, 1.2),
      }}
    >
      {/* top gradient accent bar */}
      <div
        style={{
          position: 'absolute',
          left: 0,
          right: 0,
          top: 0,
          height: 4,
          background: diffActive
            ? 'linear-gradient(90deg,#0a66ff,#f59e0b,#dc2626)'
            : 'linear-gradient(90deg,#0a66ff,#38bdf8)',
        }}
      />

      {/* header */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 11 }}>
          <div
            style={{
              width: 38,
              height: 38,
              borderRadius: 12,
              background: 'linear-gradient(145deg,#0a66ff,#38bdf8)',
              display: 'grid',
              placeItems: 'center',
              boxShadow: '0 8px 18px -6px rgba(10,102,255,0.6)',
            }}
          >
            <SparkIcon size={18} color="#fff" />
          </div>
          <div>
            <div style={{ fontSize: 18, fontWeight: 800, color: C.ink, lineHeight: '22px' }}>{copy.aiTitle}</div>
            <div style={{ fontSize: 11, fontWeight: 600, color: C.muted }}>{copy.aiSub}</div>
          </div>
        </div>
        <ConfidenceRing value={ringVal} lang={lang} label={copy.confidence} />
      </div>

      {/* column labels */}
      <div
        style={{
          display: 'grid',
          gridTemplateColumns: '88px 1fr 1fr 78px',
          gap: 10,
          padding: '0 12px',
          fontSize: 10,
          fontWeight: 800,
          color: C.faint,
          letterSpacing: 0.25,
          textTransform: 'uppercase',
        }}
      >
        <span />
        <span>{copy.colNid}</span>
        <span>{copy.colBdris}</span>
        <span style={{ textAlign: 'right' }}>Status</span>
      </div>

      {/* comparison rows */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: 10, flex: 1 }}>
        {rows.map((r, i) => {
          const a = frame >= r.at ? sp(frame, r.at, { damping: 16, stiffness: 170 }) : 0;
          const hl = r.mismatch ? prog(frame, r.at + 8, r.at + 22, E.settle) : 0;
          const isWarn = r.mismatch && hl > 0.1;

          return (
            <div
              key={i}
              style={{
                display: 'grid',
                gridTemplateColumns: '88px 1fr 1fr 78px',
                alignItems: 'center',
                gap: 10,
                padding: '13px 12px',
                borderRadius: 14,
                background: isWarn
                  ? `linear-gradient(90deg, rgba(255,247,237,${0.8 + diffPulse * 0.15}), rgba(254,242,242,${0.8 + diffPulse * 0.15}))`
                  : 'rgba(255,255,255,0.88)',
                border: `1.4px solid ${
                  isWarn
                    ? `rgba(220,38,38,${0.32 + diffPulse * 0.35})`
                    : !r.mismatch && a > 0.5
                      ? 'rgba(22,163,74,0.22)'
                      : C.line
                }`,
                boxShadow: isWarn ? `0 8px 18px -10px rgba(220,38,38,${0.28 + diffPulse * 0.22})` : undefined,
                opacity: clamp01(a * 1.4),
                transform: `translateY(${(1 - a) * 14}px) scale(${mix(0.97, 1, a)})`,
              }}
            >
              <span style={{ fontSize: 11, fontWeight: 700, color: C.muted, whiteSpace: 'nowrap' }}>{r.label}</span>
              <span style={{ fontSize: 13.5, fontWeight: 700, color: C.ink }}>
                {typeof r.nid !== 'string' ? (
                  <DiffText parts={r.nid} highlight={hl} tone="amber" />
                ) : (
                  <span style={{ fontFamily: i === 3 ? MONO : undefined }}>{r.nid}</span>
                )}
              </span>
              <span style={{ fontSize: 13.5, fontWeight: 700, color: C.ink }}>
                {typeof r.bdris !== 'string' ? (
                  <DiffText parts={r.bdris} highlight={hl} tone="red" />
                ) : (
                  <span style={{ fontFamily: i === 3 ? MONO : undefined }}>{r.bdris}</span>
                )}
              </span>
              <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
                {r.mismatch ? (
                  <span
                    style={{
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: 4,
                      fontSize: 10,
                      fontWeight: 800,
                      padding: '4px 8px',
                      borderRadius: 99,
                      color: C.danger,
                      background: C.dangerBg,
                      border: '1px solid rgba(220,38,38,0.28)',
                      opacity: clamp01((frame - r.at - 6) / 6),
                    }}
                  >
                    <WarnIcon size={10} color={C.danger} />
                    {copy.mismatch}
                  </span>
                ) : (
                  <span
                    style={{
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: 4,
                      fontSize: 10,
                      fontWeight: 800,
                      padding: '4px 8px',
                      borderRadius: 99,
                      color: C.success,
                      background: C.successBg,
                      border: '1px solid rgba(22,163,74,0.24)',
                      opacity: clamp01((frame - r.at - 6) / 6),
                    }}
                  >
                    <CheckIcon size={10} color={C.success} />
                    {copy.match}
                  </span>
                )}
              </div>
            </div>
          );
        })}
      </div>

      {/* footer alert */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', paddingTop: 4 }}>
        <div style={{ display: 'inline-flex', alignItems: 'center', gap: 7, fontSize: 11.5, fontWeight: 700, color: diffActive ? C.danger : C.primaryDark }}>
          <Dot color={diffActive ? C.red : C.primary} size={7} glow={0.35 + diffPulse * 0.5} />
          {diffActive ? copy.found2 : copy.analysing}
        </div>
        {diffActive && (
          <span
            style={{
              fontSize: 10.5,
              fontWeight: 800,
              padding: '5px 11px',
              borderRadius: 99,
              color: '#fff',
              background: 'linear-gradient(135deg,#dc2626,#f59e0b)',
              boxShadow: `0 6px 16px -4px rgba(220,38,38,${0.48 + diffPulse * 0.25})`,
              transform: `scale(${mix(0.6, 1, badgePop)})`,
            }}
          >
            {copy.diffFlag}
          </span>
        )}
      </div>
    </div>
  );
};

/* ── Chapter 4: Field Comparison, Selection & Auto-Fill Trigger ── */
export const OptionsPanel: React.FC<{
  frame: number;
  copy: Copy;
  lang: Lang;
  z: number;
}> = ({ frame, copy, lang, z }) => {
  const hovered = frame >= T.pickClick - 10 && frame < T.pickClick;
  const picked = frame >= T.pickClick;
  const pickPop = picked ? sp(frame, T.pickClick, { damping: 14, stiffness: 210 }) : 0;
  const btnHover = frame >= T.fillClick - 10 && frame < T.fillClick;
  const btnPress = bump(frame, T.fillClick - 2, T.fillClick + 7);

  return (
    <div
      style={{
        position: 'relative',
        width: '100%',
        height: '100%',
        borderRadius: 24,
        padding: OPT.pad,
        boxSizing: 'border-box',
        overflow: 'hidden',
        ...glass(z, 0.96, 1.28),
      }}
    >
      {/* top highlight */}
      <div
        style={{
          position: 'absolute',
          left: 0,
          right: 0,
          top: 0,
          height: 4,
          background: picked
            ? 'linear-gradient(90deg,#0a66ff,#38bdf8,#16a34a)'
            : 'linear-gradient(90deg,#f59e0b,#0a66ff)',
        }}
      />

      {/* header */}
      <div style={{ height: 52, display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 16 }}>
        <div>
          <div style={{ fontSize: 18, fontWeight: 800, color: C.ink, lineHeight: '22px' }}>{copy.pickTitle}</div>
          <div style={{ fontSize: 11.5, fontWeight: 600, color: C.muted, marginTop: 2 }}>{copy.pickSub}</div>
        </div>
        <span
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: 5,
            fontSize: 10.5,
            fontWeight: 800,
            padding: '5px 10px',
            borderRadius: 99,
            color: picked ? C.success : C.warning,
            background: picked ? C.successBg : C.warningBg,
            border: `1px solid ${picked ? 'rgba(22,163,74,0.28)' : 'rgba(217,119,6,0.28)'}`,
          }}
        >
          {picked ? `✓ ${copy.selected}` : `92% ${copy.colNid}`}
        </span>
      </div>

      {/* side-by-side option cards */}
      <div style={{ display: 'flex', gap: OPT.gap, height: OPT.cardH }}>
        {/* Option A: NID (target) */}
        <div
          style={{
            position: 'relative',
            width: OPT_CARD_W,
            height: OPT.cardH,
            borderRadius: 18,
            padding: 18,
            boxSizing: 'border-box',
            display: 'flex',
            flexDirection: 'column',
            justifyContent: 'space-between',
            background: picked
              ? 'linear-gradient(155deg,#ffffff 0%,#edf6ff 60%,#eafbf2 100%)'
              : hovered
                ? 'linear-gradient(155deg,#ffffff,#f0f7ff)'
                : '#ffffff',
            border: `2px solid ${
              picked ? '#0a66ff' : hovered ? 'rgba(10,102,255,0.58)' : 'rgba(10,102,255,0.16)'
            }`,
            boxShadow: picked
              ? '0 18px 34px -14px rgba(10,102,255,0.42), 0 0 0 4px rgba(10,102,255,0.12)'
              : hovered
                ? '0 14px 26px -14px rgba(10,102,255,0.34)'
                : '0 6px 16px -10px rgba(15,23,42,0.12)',
            transform: `translateY(${picked ? -4 : hovered ? -2 : 0}px) scale(${picked ? 1.015 : 1})`,
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
              <i
                style={{
                  width: 18,
                  height: 18,
                  borderRadius: 99,
                  border: `2px solid ${picked ? C.primary : '#cbd5e1'}`,
                  background: picked ? C.primary : '#fff',
                  display: 'grid',
                  placeItems: 'center',
                }}
              >
                {picked && <CheckIcon size={10} color="#fff" draw={pickPop} />}
              </i>
              <span style={{ fontSize: 14, fontWeight: 800, color: C.ink }}>{copy.colNid}</span>
            </div>
            <span
              style={{
                fontSize: 9.5,
                fontWeight: 800,
                padding: '3px 8px',
                borderRadius: 99,
                color: picked ? '#fff' : C.success,
                background: picked ? 'linear-gradient(135deg,#0a66ff,#16a34a)' : C.successBg,
              }}
            >
              {picked ? copy.selected : copy.suggested}
            </span>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: 11 }}>
            <div>
              <div style={{ fontSize: 9.5, fontWeight: 700, color: C.faint, marginBottom: 2 }}>{copy.fieldName}</div>
              <div style={{ fontSize: 17, fontWeight: 800, color: C.ink }}>
                <DiffText parts={DATA.nid.nameBn} highlight={1} tone="amber" />
              </div>
            </div>
            <div>
              <div style={{ fontSize: 9.5, fontWeight: 700, color: C.faint, marginBottom: 2 }}>{copy.fieldNameEn}</div>
              <div style={{ fontSize: 15, fontWeight: 700, color: C.ink }}>
                <DiffText parts={DATA.nid.nameEn} highlight={1} tone="amber" />
              </div>
            </div>
            <div>
              <div style={{ fontSize: 9.5, fontWeight: 700, color: C.faint, marginBottom: 2 }}>{copy.fieldDob}</div>
              <div style={{ fontSize: 13.5, fontWeight: 700, color: C.body, fontFamily: MONO }}>{DATA.nid.dob}</div>
            </div>
          </div>

          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: 10, fontWeight: 700, color: C.success }}>
            <span>● Official Smart Card</span>
            <span style={{ fontFamily: MONO }}>{num('99%', lang)}</span>
          </div>
        </div>

        {/* Option B: BDRIS (dimmed once NID picked) */}
        <div
          style={{
            position: 'relative',
            width: OPT_CARD_W,
            height: OPT.cardH,
            borderRadius: 18,
            padding: 18,
            boxSizing: 'border-box',
            display: 'flex',
            flexDirection: 'column',
            justifyContent: 'space-between',
            background: '#fbfcfe',
            border: '1.5px solid rgba(203,213,225,0.65)',
            opacity: picked ? 0.56 : 0.94,
            filter: picked ? 'blur(0.6px)' : undefined,
            transform: `scale(${picked ? 0.975 : 1})`,
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
              <i
                style={{
                  width: 18,
                  height: 18,
                  borderRadius: 99,
                  border: '2px solid #cbd5e1',
                  background: '#fff',
                }}
              />
              <span style={{ fontSize: 14, fontWeight: 800, color: C.body }}>{copy.colBdris}</span>
            </div>
            <span
              style={{
                fontSize: 9.5,
                fontWeight: 800,
                padding: '3px 8px',
                borderRadius: 99,
                color: C.danger,
                background: C.dangerBg,
              }}
            >
              {copy.differs}
            </span>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: 11 }}>
            <div>
              <div style={{ fontSize: 9.5, fontWeight: 700, color: C.faint, marginBottom: 2 }}>{copy.fieldName}</div>
              <div style={{ fontSize: 17, fontWeight: 800, color: C.body }}>
                <DiffText parts={DATA.bdris.nameBn} highlight={1} tone="red" />
              </div>
            </div>
            <div>
              <div style={{ fontSize: 9.5, fontWeight: 700, color: C.faint, marginBottom: 2 }}>{copy.fieldNameEn}</div>
              <div style={{ fontSize: 15, fontWeight: 700, color: C.body }}>
                <DiffText parts={DATA.bdris.nameEn} highlight={1} tone="red" />
              </div>
            </div>
            <div>
              <div style={{ fontSize: 9.5, fontWeight: 700, color: C.faint, marginBottom: 2 }}>{copy.fieldDob}</div>
              <div style={{ fontSize: 13.5, fontWeight: 700, color: C.muted, fontFamily: MONO }}>{DATA.bdris.dob}</div>
            </div>
          </div>

          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: 10, fontWeight: 700, color: C.faint }}>
            <span>● Certificate Record</span>
            <span style={{ fontFamily: MONO }}>{num('97%', lang)}</span>
          </div>
        </div>
      </div>

      {/* footer with Auto-Fill button */}
      <div
        style={{
          marginTop: 22,
          height: OPT.footH,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
        }}
      >
        <div style={{ display: 'inline-flex', alignItems: 'center', gap: 7, fontSize: 12, fontWeight: 700, color: C.muted }}>
          <SparkIcon size={14} color={C.primary} />
          {copy.note}
        </div>
        <div
          style={{
            height: 44,
            minWidth: 172,
            padding: '0 22px',
            borderRadius: 13,
            display: 'inline-flex',
            alignItems: 'center',
            justifyContent: 'center',
            background: picked
              ? 'linear-gradient(135deg,#0a66ff 0%,#0284c7 60%,#16a34a 100%)'
              : 'linear-gradient(135deg,#0a66ff,#0284c7)',
            color: '#fff',
            fontSize: 13.5,
            fontWeight: 800,
            boxShadow: btnHover || picked
              ? '0 14px 28px -8px rgba(10,102,255,0.62), inset 0 1px 0 rgba(255,255,255,0.4)'
              : '0 8px 18px -6px rgba(10,102,255,0.45)',
            transform: `scale(${1 - btnPress * 0.08 + (btnHover ? 0.03 : 0)})`,
          }}
        >
          {copy.fillBtn}
        </div>
      </div>
    </div>
  );
};
