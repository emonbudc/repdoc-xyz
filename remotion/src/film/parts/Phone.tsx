import React from 'react';
import { C, Copy, DATA, Lang, MONO, T, num } from '../constants';
import { bump, clamp01, keys, mix, prog, sp, E } from '../anim';
import { CheckIcon, Dot } from './ui';

/* Phone screen geometry (screen-local, 252 × 540) */
const VF = { x: 12, y: 70, w: 228, h: 318 };
const CARD = { w: 204, h: 128 };
const CARD_X = (VF.w - CARD.w) / 2;
const CARD_Y = 104;

/* OCR target rows on each document (card-local) */
const NID_ROWS = [
  { x: 53, y: 29, w: 116, h: 17 },
  { x: 53, y: 47, w: 112, h: 15 },
  { x: 53, y: 63, w: 98, h: 15 },
  { x: 53, y: 79, w: 120, h: 15 },
];
const BDRIS_ROWS = [
  { x: 9, y: 49, w: 122, h: 17 },
  { x: 9, y: 67, w: 116, h: 15 },
  { x: 9, y: 85, w: 150, h: 15 },
];

const OcrBox: React.FC<{ frame: number; at: number; r: { x: number; y: number; w: number; h: number }; conf: string }> = ({
  frame,
  at,
  r,
  conf,
}) => {
  if (frame < at) return null;
  const a = sp(frame, at, { damping: 15, stiffness: 230 });
  const inflate = (1 - a) * 9;
  const verified = clamp01((frame - at - 7) / 5);
  const col = verified > 0.5 ? '22,163,74' : '56,189,248';
  const o = clamp01((frame - at) / 3);
  const L = 5;
  const corner = (s: React.CSSProperties): React.CSSProperties => ({
    position: 'absolute',
    width: L,
    height: L,
    borderColor: `rgb(${col})`,
    borderStyle: 'solid',
    borderWidth: 0,
    ...s,
  });
  return (
    <div
      style={{
        position: 'absolute',
        left: r.x - inflate,
        top: r.y - inflate,
        width: r.w + inflate * 2,
        height: r.h + inflate * 2,
        opacity: o,
        background: `rgba(${col},${0.13 + bump(frame, at, at + 10) * 0.12})`,
        borderRadius: 2,
        boxShadow: `0 0 0 0.6px rgba(${col},0.55), 0 0 10px rgba(${col},${0.35 * (1 - verified * 0.6)})`,
      }}
    >
      <i style={corner({ left: -1, top: -1, borderLeftWidth: 1.4, borderTopWidth: 1.4 })} />
      <i style={corner({ right: -1, top: -1, borderRightWidth: 1.4, borderTopWidth: 1.4 })} />
      <i style={corner({ left: -1, bottom: -1, borderLeftWidth: 1.4, borderBottomWidth: 1.4 })} />
      <i style={corner({ right: -1, bottom: -1, borderRightWidth: 1.4, borderBottomWidth: 1.4 })} />
      <span
        style={{
          position: 'absolute',
          right: -1,
          top: -8,
          fontSize: 4.6,
          lineHeight: '7px',
          padding: '0 2.5px',
          borderRadius: 2,
          fontFamily: MONO,
          fontWeight: 700,
          color: '#fff',
          background: `rgb(${col})`,
          transform: `scale(${mix(0.6, 1, a)})`,
          transformOrigin: '100% 100%',
        }}
      >
        {conf}
      </span>
    </div>
  );
};

const Guilloche: React.FC = () => (
  <svg width={CARD.w} height={CARD.h} viewBox={`0 0 ${CARD.w} ${CARD.h}`} style={{ position: 'absolute', inset: 0 }}>
    {Array.from({ length: 9 }).map((_, i) => (
      <path
        key={i}
        d={`M0 ${30 + i * 11} C 40 ${18 + i * 11}, 70 ${44 + i * 11}, 104 ${30 + i * 11} S 170 ${18 + i * 11}, 204 ${32 + i * 11}`}
        fill="none"
        stroke={i % 2 ? 'rgba(22,101,52,0.10)' : 'rgba(10,102,255,0.07)'}
        strokeWidth={0.7}
      />
    ))}
    <circle cx={150} cy={74} r={30} fill="none" stroke="rgba(22,101,52,0.08)" strokeWidth={6} />
  </svg>
);

const NidCard: React.FC<{ frame: number }> = ({ frame }) => (
  <div
    style={{
      position: 'absolute',
      inset: 0,
      borderRadius: 7,
      overflow: 'hidden',
      background: 'linear-gradient(135deg, #f3fbf6 0%, #e6f4ec 45%, #eef6fb 100%)',
      boxShadow: '0 1px 0 rgba(255,255,255,0.9) inset, 0 10px 18px -8px rgba(0,0,0,0.55), 0 2px 4px rgba(0,0,0,0.3)',
    }}
  >
    <Guilloche />
    <div style={{ position: 'absolute', left: 0, right: 0, top: 0, height: 24, background: 'linear-gradient(90deg, rgba(22,101,52,0.10), rgba(22,101,52,0.02))', borderBottom: '0.6px solid rgba(22,101,52,0.25)' }} />
    <div style={{ position: 'absolute', left: 8, top: 5, width: 14, height: 14, borderRadius: 99, background: 'radial-gradient(circle at 50% 50%, #dc2626 0 32%, #15803d 34% 100%)', boxShadow: '0 0 0 1px rgba(255,255,255,0.8)' }} />
    <div style={{ position: 'absolute', left: 27, top: 4, fontSize: 5.6, fontWeight: 700, color: '#14532d', lineHeight: '8px' }}>গণপ্রজাতন্ত্রী বাংলাদেশ সরকার</div>
    <div style={{ position: 'absolute', left: 27, top: 12, fontSize: 5.2, fontWeight: 700, color: '#b91c1c', lineHeight: '8px', letterSpacing: 0.1 }}>National ID Card · জাতীয় পরিচয়পত্র</div>
    {/* photo */}
    <div style={{ position: 'absolute', left: 8, top: 30, width: 40, height: 50, borderRadius: 3, overflow: 'hidden', background: 'linear-gradient(180deg, #dbeafe, #bfdbfe)', boxShadow: 'inset 0 0 0 0.6px rgba(15,23,42,0.2)' }}>
      <div style={{ position: 'absolute', left: 12, top: 9, width: 16, height: 18, borderRadius: '50%', background: 'linear-gradient(180deg, #7c5a45, #5b4031)' }} />
      <div style={{ position: 'absolute', left: 4, top: 29, width: 32, height: 26, borderRadius: '14px 14px 0 0', background: 'linear-gradient(180deg, #1e3a5f, #0f2744)' }} />
    </div>
    <svg width={40} height={12} viewBox="0 0 40 12" style={{ position: 'absolute', left: 8, top: 84 }}>
      <path d="M2 8c4-6 6 2 9-2s4-4 6 0 5 1 7-3 4 4 7 1 4-2 7 0" fill="none" stroke="#1e293b" strokeWidth={0.8} />
    </svg>
    {/* chip */}
    <div style={{ position: 'absolute', right: 9, top: 30, width: 20, height: 15, borderRadius: 3, background: 'linear-gradient(135deg, #f8e2a0, #d4a94a 55%, #f3d58a)', boxShadow: 'inset 0 0 0 0.6px rgba(120,80,0,0.45)' }}>
      <div style={{ position: 'absolute', inset: '4px 6px', border: '0.5px solid rgba(120,80,0,0.45)', borderRadius: 1 }} />
    </div>
    <div style={{ position: 'absolute', left: 56, top: 31, fontSize: 8.4, fontWeight: 800, color: C.ink, lineHeight: '13px', whiteSpace: 'nowrap' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>নাম: </span>
      {DATA.nid.nameBn.join('')}
    </div>
    <div style={{ position: 'absolute', left: 56, top: 49, fontSize: 7, fontWeight: 700, color: C.ink, lineHeight: '11px', letterSpacing: 0.2, whiteSpace: 'nowrap' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>Name: </span>RASHED ISLAM
    </div>
    <div style={{ position: 'absolute', left: 56, top: 65, fontSize: 7.2, fontWeight: 700, color: C.ink, lineHeight: '11px', whiteSpace: 'nowrap' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>পিতা: </span>
      {DATA.nid.father}
    </div>
    <div style={{ position: 'absolute', left: 56, top: 81, fontSize: 6.8, fontWeight: 700, color: C.ink, lineHeight: '11px', whiteSpace: 'nowrap' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>Date of Birth: </span>
      <span style={{ color: '#b91c1c' }}>{DATA.nid.dob}</span>
    </div>
    <div style={{ position: 'absolute', left: 56, top: 104, fontSize: 7.6, fontWeight: 800, color: '#b91c1c', fontFamily: MONO, letterSpacing: 0.4 }}>ID NO: {DATA.nid.no}</div>
    {/* holographic sheen tracks the scan */}
    <div
      style={{
        position: 'absolute',
        inset: 0,
        background: `linear-gradient(115deg, transparent ${20 + (frame % 140) * 0.4}%, rgba(255,255,255,0.45) ${28 + (frame % 140) * 0.4}%, transparent ${36 + (frame % 140) * 0.4}%)`,
        mixBlendMode: 'soft-light',
      }}
    />
  </div>
);

const BdrisCard: React.FC = () => (
  <div
    style={{
      position: 'absolute',
      inset: 0,
      borderRadius: 3,
      overflow: 'hidden',
      background: 'linear-gradient(180deg, #fffdf7, #fbf7ea)',
      boxShadow: '0 10px 18px -8px rgba(0,0,0,0.55), 0 2px 4px rgba(0,0,0,0.3)',
    }}
  >
    <div style={{ position: 'absolute', inset: 3, border: '0.8px solid rgba(14,116,144,0.55)', borderRadius: 2 }} />
    <div style={{ position: 'absolute', inset: 5.5, border: '0.5px dashed rgba(14,116,144,0.4)', borderRadius: 1 }} />
    <div style={{ position: 'absolute', left: 0, right: 0, top: 9, textAlign: 'center', fontSize: 8.6, fontWeight: 800, color: '#0e7490' }}>জন্ম নিবন্ধন সনদ</div>
    <div style={{ position: 'absolute', left: 0, right: 0, top: 22, textAlign: 'center', fontSize: 5.2, fontWeight: 700, color: '#475569', letterSpacing: 0.4 }}>BIRTH REGISTRATION CERTIFICATE</div>
    <div style={{ position: 'absolute', left: 0, right: 0, top: 31, textAlign: 'center', fontSize: 5, color: '#64748b', fontFamily: MONO }}>No. 1998 1012 3456 7890 1</div>
    <div style={{ position: 'absolute', left: 12, top: 51, fontSize: 8.2, fontWeight: 800, color: C.ink, whiteSpace: 'nowrap', lineHeight: '13px' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>নাম: </span>
      {DATA.bdris.nameBn.join('')}
    </div>
    <div style={{ position: 'absolute', left: 12, top: 69, fontSize: 7, fontWeight: 700, color: C.ink, whiteSpace: 'nowrap', letterSpacing: 0.2, lineHeight: '11px' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>Name: </span>RASED ISLAM
    </div>
    <div style={{ position: 'absolute', left: 12, top: 87, fontSize: 7, fontWeight: 700, color: C.ink, whiteSpace: 'nowrap', lineHeight: '11px' }}>
      <span style={{ color: '#475569', fontWeight: 600 }}>ঠিকানা: </span>
      {DATA.bdris.addr}
    </div>
    <div style={{ position: 'absolute', left: 12, top: 106, width: 70, height: 12, background: 'repeating-linear-gradient(90deg, #1e293b 0 1px, transparent 1px 2.4px, #1e293b 2.4px 3px, transparent 3px 4.6px)', opacity: 0.75 }} />
    <div style={{ position: 'absolute', right: 14, top: 96, width: 26, height: 26, borderRadius: 99, border: '1.2px solid rgba(14,116,144,0.4)', boxShadow: 'inset 0 0 0 3px rgba(14,116,144,0.12)', transform: 'rotate(-14deg)' }} />
  </div>
);

export const PhoneScreen: React.FC<{ frame: number; copy: Copy; lang: Lang; glare: number }> = ({ frame, copy, lang, glare }) => {
  /* ── document choreography ── */
  const lock = sp(frame, T.cornersLock, { damping: 14, stiffness: 120 });
  const focusBlur = keys(frame, [
    [0, 1.8],
    [8, 1.8],
    [20, 0],
  ]);
  const swapT = prog(frame, T.swap[0], T.swap[1], E.glide);
  const swapSp = sp(frame, T.swap[0], { damping: 17, stiffness: 110 });
  const nidFront = swapT < 0.5;

  const nidStyle: React.CSSProperties = {
    position: 'absolute',
    left: CARD_X,
    top: CARD_Y,
    width: CARD.w,
    height: CARD.h,
    transform: `translate(${mix(-4, 0, lock) + swapSp * 58}px, ${swapSp * -74}px) rotate(${mix(-4.5, 0, lock) + swapSp * 9}deg) scale(${mix(0.93, 1, lock) * mix(1, 0.5, swapSp)})`,
    filter: focusBlur > 0.05 ? `blur(${focusBlur}px)` : undefined,
    zIndex: nidFront ? 3 : 1,
    opacity: mix(1, 0.9, swapSp),
  };
  const bdStyle: React.CSSProperties = {
    position: 'absolute',
    left: CARD_X,
    top: CARD_Y - 6,
    width: CARD.w,
    height: CARD.h + 12,
    transform: `translate(${mix(-60, 0, swapSp)}px, ${mix(-80, 0, swapSp)}px) rotate(${mix(-8, 0, swapSp)}deg) scale(${mix(0.48, 1, swapSp)})`,
    filter: focusBlur > 0.05 && swapSp < 0.1 ? `blur(${focusBlur}px)` : undefined,
    zIndex: nidFront ? 1 : 3,
    opacity: mix(0.88, 1, swapSp),
  };

  /* ── beam ── */
  const beamTop = CARD_Y - 10;
  const beamBottom = CARD_Y + CARD.h + 8;
  let beamY = -1;
  let beamO = 0;
  if (frame >= T.nidBeam[0] - 2 && frame <= T.nidBeam[1] + 4) {
    beamY = mix(beamTop, beamBottom, prog(frame, T.nidBeam[0], T.nidBeam[1], E.glide));
    beamO = clamp01((frame - T.nidBeam[0] + 2) / 4) * clamp01((T.nidBeam[1] + 4 - frame) / 5);
  } else if (frame >= T.bdrisBeam[0] - 2 && frame <= T.bdrisBeam[1] + 4) {
    beamY = mix(beamTop - 4, beamBottom + 4, prog(frame, T.bdrisBeam[0], T.bdrisBeam[1], E.glide));
    beamO = clamp01((frame - T.bdrisBeam[0] + 2) / 4) * clamp01((T.bdrisBeam[1] + 4 - frame) / 5);
  }
  const meshO = beamO * 0.9 + clamp01(1 - (frame - T.nidBeam[1]) / 14) * (frame > T.nidBeam[1] && frame < T.swap[0] ? 0.5 : 0);

  /* ── meters ── */
  const pct =
    frame < T.bdrisBeam[0]
      ? mix(0, 58, prog(frame, T.nidBeam[0], T.nidBeam[1] + 2, E.lift))
      : mix(58, 100, prog(frame, T.bdrisBeam[0], T.flash2, E.lift));
  const flash = Math.max(bump(frame, T.flash1, T.flash1 + 9), bump(frame, T.flash2, T.flash2 + 9)) * 0.85;
  const press = Math.max(bump(frame, T.flash1 - 2, T.flash1 + 5), bump(frame, T.flash2 - 2, T.flash2 + 5));
  const docCount = frame < T.swap[0] + 10 ? 1 : 2;
  const allDone = frame >= T.flash2 + 2;
  const sent = frame >= 132;

  const chips = [
    { label: copy.fieldName, at: 64 },
    { label: copy.fieldDob, at: 72 },
    { label: lang === 'bn' ? 'খসড়া' : 'Draft', at: T.flash2 + 4 },
  ];

  const thumbs = [
    { at: T.flash1 + 2, bg: 'linear-gradient(135deg,#e6f4ec,#d1fae5)' },
    { at: T.flash2 + 2, bg: 'linear-gradient(180deg,#fffdf7,#f5efdc)' },
  ];

  return (
    <div style={{ position: 'absolute', inset: 0, background: 'linear-gradient(180deg, #f8fbff 0%, #eef4fd 100%)', borderRadius: 37, overflow: 'hidden' }}>
      {/* status bar */}
      <div style={{ position: 'absolute', left: 24, top: 11, fontSize: 10.5, fontWeight: 700, color: C.ink, fontFamily: 'system-ui, sans-serif' }}>9:41</div>
      <div style={{ position: 'absolute', left: '50%', top: 8, width: 84, height: 24, marginLeft: -42, borderRadius: 99, background: '#05070c', boxShadow: 'inset 0 0 0 1px rgba(255,255,255,0.05)' }}>
        <i style={{ position: 'absolute', right: 10, top: 8, width: 8, height: 8, borderRadius: 99, background: 'radial-gradient(circle at 35% 35%, #3b4a6b, #0b0f19 70%)' }} />
      </div>
      <div style={{ position: 'absolute', right: 22, top: 13, display: 'flex', gap: 3, alignItems: 'flex-end' }}>
        {[4, 6, 8, 10].map((h) => (
          <i key={h} style={{ width: 2.6, height: h * 0.8, borderRadius: 1, background: C.ink }} />
        ))}
        <i style={{ width: 18, height: 8.5, marginLeft: 4, borderRadius: 2.5, border: `1px solid ${C.ink}`, padding: 1, boxSizing: 'border-box' }}>
          <i style={{ display: 'block', width: '78%', height: '100%', background: C.ink, borderRadius: 1 }} />
        </i>
      </div>

      {/* app header */}
      <div style={{ position: 'absolute', left: 16, right: 16, top: 38, height: 24, display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 6, fontSize: 13, fontWeight: 800, color: C.ink }}>
          <i style={{ width: 18, height: 18, borderRadius: 6, background: 'linear-gradient(145deg,#0a66ff,#38bdf8)', color: '#fff', fontSize: 10, fontStyle: 'normal', display: 'grid', placeItems: 'center', fontWeight: 800 }}>R</i>
          Repdoc
        </div>
        <span
          style={{
            fontSize: 9,
            fontWeight: 700,
            padding: '3px 8px',
            borderRadius: 99,
            color: sent ? C.success : C.primaryDark,
            background: sent ? C.successBg : C.tint2,
            border: `1px solid ${sent ? 'rgba(22,163,74,0.25)' : 'rgba(10,102,255,0.2)'}`,
          }}
        >
          {sent ? copy.sent : copy.scan}
        </span>
      </div>

      {/* viewfinder */}
      <div
        style={{
          position: 'absolute',
          left: VF.x,
          top: VF.y,
          width: VF.w,
          height: VF.h,
          borderRadius: 22,
          overflow: 'hidden',
          background: 'radial-gradient(120% 90% at 40% 38%, #3c4b66 0%, #222c40 55%, #121826 100%)',
          boxShadow: 'inset 0 0 0 1px rgba(255,255,255,0.06), inset 0 -30px 60px -20px rgba(0,0,0,0.5)',
        }}
      >
        {/* desk texture */}
        <div style={{ position: 'absolute', inset: 0, background: 'repeating-linear-gradient(100deg, rgba(255,255,255,0.018) 0 2px, transparent 2px 9px)' }} />
        {/* top HUD */}
        <div style={{ position: 'absolute', left: 10, right: 10, top: 10, display: 'flex', justifyContent: 'space-between', alignItems: 'center', zIndex: 6 }}>
          <span style={{ display: 'inline-flex', alignItems: 'center', gap: 4, fontSize: 8.5, fontWeight: 700, color: '#e0f2fe', padding: '3px 7px', borderRadius: 99, background: 'rgba(10,102,255,0.35)', border: '1px solid rgba(125,211,252,0.35)' }}>
            <Dot color="#38bdf8" size={5} glow={0.2 + bump(frame % 30, 0, 30) * 0.6} />
            {copy.aiOcr}
          </span>
          <span style={{ fontSize: 8.5, fontWeight: 700, color: allDone ? '#bbf7d0' : '#e2e8f0', padding: '3px 7px', borderRadius: 99, background: allDone ? 'rgba(22,163,74,0.35)' : 'rgba(15,23,42,0.45)', fontFamily: MONO }}>
            {allDone ? '✓ ' : ''}
            {num(`${docCount}/2`, lang)}
          </span>
        </div>

        {/* documents */}
        <div style={bdStyle}>
          <BdrisCard />
          {BDRIS_ROWS.map((r, i) => (
            <OcrBox key={i} frame={frame} at={T.bdrisOcr[i]} r={r} conf={['98%', '97%', '99%'][i]} />
          ))}
        </div>
        <div style={nidStyle}>
          <NidCard frame={frame} />
          {frame < T.swap[0] + 6 &&
            NID_ROWS.map((r, i) => <OcrBox key={i} frame={frame} at={T.nidOcr[i]} r={r} conf={['99%', '98%', '99%', '99%'][i]} />)}
        </div>

        {/* detection mesh (revealed above beam) */}
        {meshO > 0.01 && (
          <div
            style={{
              position: 'absolute',
              left: CARD_X - 6,
              width: CARD.w + 12,
              top: CARD_Y - 10,
              height: Math.max(0, beamY - (CARD_Y - 10)),
              zIndex: 4,
              opacity: meshO,
              backgroundImage: 'radial-gradient(rgba(125,211,252,0.75) 0.8px, transparent 1px)',
              backgroundSize: '7px 7px',
              maskImage: 'linear-gradient(180deg, transparent, #000 70%)',
              WebkitMaskImage: 'linear-gradient(180deg, transparent, #000 70%)',
            }}
          />
        )}

        {/* scanning beam */}
        {beamO > 0.01 && (
          <div style={{ position: 'absolute', left: 0, right: 0, top: beamY, height: 0, zIndex: 5, opacity: beamO }}>
            <div style={{ position: 'absolute', left: 0, right: 0, bottom: 0, height: 54, background: 'linear-gradient(180deg, transparent, rgba(56,189,248,0.10) 60%, rgba(56,189,248,0.32))' }} />
            <div
              style={{
                position: 'absolute',
                left: 4,
                right: 4,
                top: -1.5,
                height: 3,
                borderRadius: 3,
                background: 'linear-gradient(90deg, transparent, #38bdf8 18%, #ffffff 50%, #38bdf8 82%, transparent)',
                boxShadow: '0 0 12px 3px rgba(56,189,248,0.85), 0 0 34px 8px rgba(10,102,255,0.45)',
              }}
            />
          </div>
        )}

        {/* corner brackets */}
        {[
          { l: 6, t: CARD_Y - 16, bl: 1, bt: 1, dx: -1, dy: -1 },
          { r: 6, t: CARD_Y - 16, br: 1, bt: 1, dx: 1, dy: -1 },
          { l: 6, b: VF.h - (CARD_Y + CARD.h + 14), bl: 1, bb: 1, dx: -1, dy: 1 },
          { r: 6, b: VF.h - (CARD_Y + CARD.h + 14), br: 1, bb: 1, dx: 1, dy: 1 },
        ].map((c, i) => {
          const off = (1 - lock) * 14;
          const ok = allDone || (frame > T.flash1 && frame < T.swap[0]);
          const col = ok ? '#4ade80' : '#ffffff';
          return (
            <i
              key={i}
              style={{
                position: 'absolute',
                left: c.l,
                right: c.r,
                top: c.t,
                bottom: c.b,
                width: 20,
                height: 20,
                zIndex: 6,
                transform: `translate(${c.dx * off}px, ${c.dy * off}px)`,
                borderColor: col,
                borderStyle: 'solid',
                borderWidth: 0,
                borderLeftWidth: c.bl ? 2.4 : 0,
                borderRightWidth: c.br ? 2.4 : 0,
                borderTopWidth: c.bt ? 2.4 : 0,
                borderBottomWidth: c.bb ? 2.4 : 0,
                borderRadius: 4,
                opacity: mix(0.5, 1, lock),
                filter: `drop-shadow(0 0 4px ${ok ? 'rgba(74,222,128,0.8)' : 'rgba(255,255,255,0.5)'})`,
              }}
            />
          );
        })}

        {/* autofocus reticle */}
        {frame < 26 && (
          <div
            style={{
              position: 'absolute',
              left: VF.w / 2 - 22,
              top: CARD_Y + CARD.h / 2 - 22,
              width: 44,
              height: 44,
              zIndex: 6,
              border: '1.4px solid #fde047',
              borderRadius: 6,
              opacity: bump(frame, 4, 26),
              transform: `scale(${mix(1.4, 1, prog(frame, 4, 16))})`,
              boxShadow: '0 0 8px rgba(253,224,71,0.6)',
            }}
          />
        )}

        {/* captured toast */}
        {allDone && (
          <div
            style={{
              position: 'absolute',
              left: '50%',
              bottom: 14,
              zIndex: 7,
              transform: `translateX(-50%) scale(${mix(0.6, 1, sp(frame, T.flash2 + 2))})`,
              opacity: clamp01((frame - T.flash2 - 2) / 4),
              fontSize: 9,
              fontWeight: 800,
              color: '#fff',
              padding: '4px 10px',
              borderRadius: 99,
              background: 'linear-gradient(135deg,#16a34a,#22c55e)',
              boxShadow: '0 6px 14px -4px rgba(22,163,74,0.6)',
              whiteSpace: 'nowrap',
            }}
          >
            {copy.captured}
          </div>
        )}

        {/* flash */}
        <div style={{ position: 'absolute', inset: 0, zIndex: 8, background: '#fff', opacity: flash, pointerEvents: 'none' }} />
      </div>

      {/* OCR meter */}
      <div style={{ position: 'absolute', left: 16, right: 16, top: 398 }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 9.5, fontWeight: 700, color: C.muted, marginBottom: 5 }}>
          <span>OCR</span>
          <span style={{ fontFamily: MONO, color: pct >= 99.5 ? C.success : C.primaryDark }}>{num(Math.round(pct), lang)}%</span>
        </div>
        <div style={{ height: 5, borderRadius: 9, background: 'rgba(10,102,255,0.12)', overflow: 'hidden' }}>
          <i
            style={{
              display: 'block',
              height: '100%',
              width: `${pct}%`,
              borderRadius: 9,
              background: pct >= 99.5 ? 'linear-gradient(90deg,#16a34a,#22c55e)' : 'linear-gradient(90deg,#0a66ff,#38bdf8)',
              boxShadow: '0 0 8px rgba(56,189,248,0.7)',
            }}
          />
        </div>
      </div>

      {/* extracted chips */}
      <div style={{ position: 'absolute', left: 14, right: 14, top: 430, display: 'flex', gap: 6 }}>
        {chips.map((c, i) => {
          const a = frame >= c.at ? sp(frame, c.at, { damping: 13, stiffness: 200 }) : 0;
          return (
            <div
              key={i}
              style={{
                flex: 1,
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: 4,
                padding: '6px 7px',
                borderRadius: 10,
                fontSize: 9,
                fontWeight: 700,
                color: a > 0.5 ? C.success : C.faint,
                background: a > 0.5 ? 'rgba(22,163,74,0.08)' : 'rgba(255,255,255,0.8)',
                border: `1px solid ${a > 0.5 ? 'rgba(22,163,74,0.25)' : C.line}`,
                transform: `translateY(${(1 - a) * 4}px)`,
                whiteSpace: 'nowrap',
              }}
            >
              <span>{c.label}</span>
              <span style={{ width: 13, height: 13, borderRadius: 99, display: 'grid', placeItems: 'center', background: a > 0.05 ? '#16a34a' : C.line, transform: `scale(${mix(0.4, 1, a)})` }}>
                <CheckIcon size={9} draw={a} />
              </span>
            </div>
          );
        })}
      </div>

      {/* shutter row */}
      <div style={{ position: 'absolute', left: 18, right: 18, top: 470, height: 58, display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
        <div style={{ position: 'relative', width: 40, height: 40 }}>
          {thumbs.map((th, i) => {
            if (frame < th.at) return null;
            const a = sp(frame, th.at, { damping: 15, stiffness: 150 });
            return (
              <div
                key={i}
                style={{
                  position: 'absolute',
                  left: i * 4,
                  top: -i * 4,
                  width: 34,
                  height: 34,
                  borderRadius: 8,
                  background: th.bg,
                  border: '2px solid #fff',
                  boxShadow: '0 4px 10px -3px rgba(15,23,42,0.35)',
                  transform: `translate(${(1 - a) * 70}px, ${(1 - a) * -150}px) scale(${mix(2.4, 1, a)})`,
                  opacity: clamp01(a * 2),
                }}
              />
            );
          })}
        </div>
        <div style={{ width: 54, height: 54, borderRadius: 99, border: '3px solid rgba(10,102,255,0.35)', display: 'grid', placeItems: 'center' }}>
          <i
            style={{
              width: 42,
              height: 42,
              borderRadius: 99,
              background: 'linear-gradient(145deg,#0a66ff,#38bdf8)',
              boxShadow: '0 6px 16px -4px rgba(10,102,255,0.6), inset 0 1px 0 rgba(255,255,255,0.5)',
              transform: `scale(${1 - press * 0.16})`,
            }}
          />
        </div>
        <div style={{ width: 40, height: 40, borderRadius: 99, background: 'rgba(10,102,255,0.08)', display: 'grid', placeItems: 'center' }}>
          <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke={C.primary} strokeWidth={2} strokeLinecap="round">
            <path d="M4 7h3l2-3h6l2 3h3v12H4z" strokeLinejoin="round" />
            <circle cx="12" cy="13" r="3.5" />
          </svg>
        </div>
      </div>

      {/* home indicator */}
      <i style={{ position: 'absolute', left: '50%', bottom: 7, width: 96, height: 4, marginLeft: -48, borderRadius: 9, background: 'rgba(15,23,42,0.75)' }} />

      {/* screen glare (tracks camera yaw) */}
      <div
        style={{
          position: 'absolute',
          inset: 0,
          pointerEvents: 'none',
          background: `linear-gradient(${118 + glare * 1.2}deg, rgba(255,255,255,0) ${30 + glare}%, rgba(255,255,255,0.22) ${40 + glare}%, rgba(255,255,255,0) ${52 + glare}%)`,
        }}
      />
    </div>
  );
};

/** Titanium phone shell around the screen. */
export const PhoneShell: React.FC<{ children: React.ReactNode }> = ({ children }) => (
  <div
    style={{
      position: 'absolute',
      inset: 0,
      borderRadius: 46,
      padding: 10,
      boxSizing: 'border-box',
      background: 'linear-gradient(145deg, #3a4356 0%, #121826 38%, #0b0f19 62%, #2a3244 100%)',
      boxShadow:
        'inset 0 0 0 1.5px rgba(255,255,255,0.16), inset 0 2px 2px rgba(255,255,255,0.22), inset 0 -3px 6px rgba(0,0,0,0.5)',
    }}
  >
    <i style={{ position: 'absolute', left: -3, top: 120, width: 4, height: 34, borderRadius: 3, background: 'linear-gradient(90deg,#1b2231,#3a4356)' }} />
    <i style={{ position: 'absolute', left: -3, top: 166, width: 4, height: 54, borderRadius: 3, background: 'linear-gradient(90deg,#1b2231,#3a4356)' }} />
    <i style={{ position: 'absolute', right: -3, top: 150, width: 4, height: 78, borderRadius: 3, background: 'linear-gradient(270deg,#1b2231,#3a4356)' }} />
    <div style={{ position: 'relative', width: '100%', height: '100%' }}>{children}</div>
  </div>
);
