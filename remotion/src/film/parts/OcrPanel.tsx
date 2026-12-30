import React from 'react';
import { C, Copy, DATA, Lang, MONO, T, num } from '../constants';
import { bump, clamp01, mix, sp } from '../anim';
import { CheckIcon, Dot, SparkIcon, WipeText, glass } from './ui';

type OcrField = {
  label: string;
  value: string;
  conf: string;
  at: number;
  mono?: boolean;
};

const FieldRow: React.FC<{ frame: number; f: OcrField; lang: Lang }> = ({ frame, f, lang }) => {
  const show = clamp01((frame - f.at) / 5);
  const wipe = clamp01((frame - f.at - 1) / 11);
  const done = frame >= f.at + 12;
  const active = frame >= f.at && !done;
  const pop = frame >= f.at + 11 ? sp(frame, f.at + 11, { damping: 14, stiffness: 220 }) : 0;

  return (
    <div
      style={{
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        gap: 8,
        padding: '7px 10px',
        borderRadius: 10,
        background: active
          ? 'rgba(10,102,255,0.08)'
          : done
            ? 'rgba(255,255,255,0.88)'
            : 'rgba(241,245,249,0.55)',
        border: `1px solid ${
          active ? 'rgba(56,189,248,0.55)' : done ? 'rgba(22,163,74,0.20)' : 'rgba(203,213,225,0.45)'
        }`,
        boxShadow: active ? '0 0 0 2px rgba(56,189,248,0.16)' : undefined,
        opacity: mix(0.42, 1, show),
        transform: `translateY(${(1 - show) * 3}px)`,
      }}
    >
      <div style={{ minWidth: 0, flex: 1 }}>
        <div
          style={{
            fontSize: 8.5,
            fontWeight: 700,
            color: active ? C.primary : C.muted,
            letterSpacing: 0.15,
            lineHeight: '11px',
            marginBottom: 2,
          }}
        >
          {f.label}
        </div>
        <div
          style={{
            fontSize: f.mono ? 11.2 : 12,
            fontWeight: 700,
            color: C.ink,
            fontFamily: f.mono ? MONO : undefined,
            lineHeight: '16px',
            minHeight: 16,
            overflow: 'hidden',
            whiteSpace: 'nowrap',
            textOverflow: 'ellipsis',
          }}
        >
          {frame >= f.at ? (
            <WipeText text={f.value} t={wipe} caret={active} color={C.sky} />
          ) : (
            <span
              style={{
                display: 'inline-block',
                width: '62%',
                height: 7,
                borderRadius: 4,
                background: 'linear-gradient(90deg,#e2e8f0,#f1f5f9,#e2e8f0)',
              }}
            />
          )}
        </div>
      </div>
      <div style={{ display: 'flex', alignItems: 'center', gap: 5, flex: 'none' }}>
        {show > 0.2 && (
          <span
            style={{
              fontSize: 8,
              fontWeight: 700,
              fontFamily: MONO,
              padding: '2px 5px',
              borderRadius: 6,
              color: done ? C.success : C.primaryDark,
              background: done ? C.successBg : C.tint2,
            }}
          >
            {num(f.conf, lang)}%
          </span>
        )}
        <span
          style={{
            width: 16,
            height: 16,
            borderRadius: 99,
            display: 'grid',
            placeItems: 'center',
            background: done ? '#16a34a' : active ? C.primary : C.line,
            transform: `scale(${done ? mix(0.6, 1, pop) : active ? 0.92 : 0.78})`,
            boxShadow: done ? '0 3px 8px -2px rgba(22,163,74,0.5)' : undefined,
          }}
        >
          <CheckIcon size={10} color="#fff" draw={done ? pop : 0} />
        </span>
      </div>
    </div>
  );
};

export const OcrPanel: React.FC<{ frame: number; copy: Copy; lang: Lang; z: number }> = ({
  frame,
  copy,
  lang,
  z,
}) => {
  const nidFields: OcrField[] = [
    { label: copy.fieldName, value: DATA.nid.nameBn.join(''), conf: '99', at: T.nidOcr[0] + 2 },
    { label: copy.fieldNameEn, value: DATA.nid.nameEn.join(''), conf: '98', at: T.nidOcr[1] + 2 },
    { label: copy.fieldFather, value: DATA.nid.father, conf: '99', at: T.nidOcr[2] + 2 },
    { label: copy.fieldDob, value: DATA.nid.dob, conf: '99', at: T.nidOcr[3] + 2, mono: true },
  ];

  const bdrisFields: OcrField[] = [
    { label: copy.fieldName, value: DATA.bdris.nameBn.join(''), conf: '98', at: T.bdrisOcr[0] + 2 },
    { label: copy.fieldNameEn, value: DATA.bdris.nameEn.join(''), conf: '97', at: T.bdrisOcr[1] + 2 },
    { label: copy.fieldAddr, value: DATA.bdris.addr, conf: '99', at: T.bdrisOcr[2] + 2 },
  ];

  const sending = frame >= T.streams[0] && frame < T.streams[1];
  const livePulse = 0.25 + bump(frame % 28, 0, 28) * 0.65;
  const doneCount = [...nidFields, ...bdrisFields].filter((f) => frame >= f.at + 12).length;
  const totalCount = nidFields.length + bdrisFields.length;
  const pct = (doneCount / totalCount) * 100;

  return (
    <div
      style={{
        position: 'relative',
        width: '100%',
        height: '100%',
        borderRadius: 22,
        padding: 16,
        boxSizing: 'border-box',
        display: 'flex',
        flexDirection: 'column',
        gap: 10,
        overflow: 'hidden',
        ...glass(z, 0.88, 1.05),
      }}
    >
      {/* top highlight */}
      <div
        style={{
          position: 'absolute',
          left: 0,
          right: 0,
          top: 0,
          height: 3,
          background: sending
            ? 'linear-gradient(90deg, #0a66ff, #38bdf8, #16a34a)'
            : 'linear-gradient(90deg, #0a66ff, #38bdf8)',
          opacity: 0.9,
        }}
      />

      {/* header */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
          <div
            style={{
              width: 28,
              height: 28,
              borderRadius: 9,
              background: 'linear-gradient(145deg,#0a66ff,#38bdf8)',
              display: 'grid',
              placeItems: 'center',
              boxShadow: '0 6px 14px -5px rgba(10,102,255,0.55)',
            }}
          >
            <SparkIcon size={14} color="#fff" />
          </div>
          <div>
            <div style={{ fontSize: 12.5, fontWeight: 800, color: C.ink, lineHeight: '15px' }}>
              {copy.ocrTitle}
            </div>
            <div style={{ fontSize: 9, fontWeight: 600, color: C.muted, fontFamily: MONO }}>
              {num(`${doneCount}/${totalCount}`, lang)} · {num(Math.round(pct), lang)}%
            </div>
          </div>
        </div>
        <span
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: 5,
            fontSize: 9,
            fontWeight: 800,
            padding: '3px 8px',
            borderRadius: 99,
            color: doneCount === totalCount ? C.success : C.primaryDark,
            background: doneCount === totalCount ? C.successBg : C.tint2,
            border: `1px solid ${doneCount === totalCount ? 'rgba(22,163,74,0.25)' : 'rgba(10,102,255,0.18)'}`,
          }}
        >
          <Dot color={doneCount === totalCount ? '#16a34a' : '#0a66ff'} size={6} glow={livePulse} />
          {doneCount === totalCount ? copy.captured : copy.ocrLive}
        </span>
      </div>

      {/* NID group */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: 5 }}>
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            fontSize: 9.2,
            fontWeight: 800,
            color: '#166534',
            padding: '0 2px',
          }}
        >
          <span>● {copy.nidGroup}</span>
          <span style={{ fontFamily: MONO, color: C.faint, fontWeight: 600 }}>NID</span>
        </div>
        {nidFields.map((f, i) => (
          <FieldRow key={`n-${i}`} frame={frame} f={f} lang={lang} />
        ))}
      </div>

      {/* BDRIS group */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: 5, marginTop: 2 }}>
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            fontSize: 9.2,
            fontWeight: 800,
            color: '#0e7490',
            padding: '0 2px',
          }}
        >
          <span>● {copy.bdrisGroup}</span>
          <span style={{ fontFamily: MONO, color: C.faint, fontWeight: 600 }}>BDRIS</span>
        </div>
        {bdrisFields.map((f, i) => (
          <FieldRow key={`b-${i}`} frame={frame} f={f} lang={lang} />
        ))}
      </div>

      {/* sheen while streaming */}
      {sending && (
        <div
          style={{
            position: 'absolute',
            inset: 0,
            pointerEvents: 'none',
            background: `linear-gradient(110deg, transparent ${-20 + (frame - T.streams[0]) * 3.2}%, rgba(56,189,248,0.18) ${-6 + (frame - T.streams[0]) * 3.2}%, transparent ${10 + (frame - T.streams[0]) * 3.2}%)`,
          }}
        />
      )}
    </div>
  );
};
