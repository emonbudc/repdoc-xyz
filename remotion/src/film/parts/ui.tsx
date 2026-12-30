import React from 'react';
import { C, FONT } from '../constants';
import { depthShadow } from '../anim';

/** Frosted glass surface tuned for the light HyperOS palette. */
export const glass = (z: number, alpha = 0.8, strength = 1): React.CSSProperties => ({
  background: `linear-gradient(158deg, rgba(255,255,255,${Math.min(1, alpha + 0.14)}) 0%, rgba(247,250,255,${alpha}) 55%, rgba(230,240,255,${alpha - 0.06}) 100%)`,
  border: '1px solid rgba(255,255,255,0.92)',
  boxShadow: `inset 0 1px 0 #fff, inset 0 0 0 1px rgba(10,102,255,0.09), inset 0 -18px 40px -30px rgba(10,102,255,0.25), ${depthShadow(z, strength)}`,
  backdropFilter: 'blur(18px) saturate(175%)',
  WebkitBackdropFilter: 'blur(18px) saturate(175%)',
});

/** Absolute-positioned 3D layer inside the world (preserve-3d parent). */
export const Layer: React.FC<{
  x: number;
  y: number;
  z: number;
  w: number;
  h: number;
  rx?: number;
  ry?: number;
  scale?: number;
  opacity?: number;
  blur?: number;
  style?: React.CSSProperties;
  children?: React.ReactNode;
}> = ({ x, y, z, w, h, rx = 0, ry = 0, scale = 1, opacity = 1, blur = 0, style, children }) => {
  if (opacity <= 0.001) return null;
  return (
    <div
      style={{
        position: 'absolute',
        left: 0,
        top: 0,
        width: w,
        height: h,
        transform: `translate3d(${x}px, ${y}px, ${z}px) rotateX(${rx}deg) rotateY(${ry}deg) scale(${scale})`,
        transformOrigin: '50% 50%',
        opacity,
        filter: blur > 0.05 ? `blur(${blur.toFixed(2)}px)` : undefined,
        willChange: 'transform, filter, opacity',
        backfaceVisibility: 'hidden',
        fontFamily: FONT,
        ...style,
      }}
    >
      {children}
    </div>
  );
};

export const CheckIcon: React.FC<{ size?: number; color?: string; stroke?: number; draw?: number }> = ({
  size = 12,
  color = '#fff',
  stroke = 3,
  draw = 1,
}) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" style={{ display: 'block' }}>
    <path
      d="M5 12.5l4.2 4.2L19 7"
      stroke={color}
      strokeWidth={stroke}
      strokeLinecap="round"
      strokeLinejoin="round"
      pathLength={1}
      strokeDasharray={1}
      strokeDashoffset={1 - draw}
    />
  </svg>
);

export const SparkIcon: React.FC<{ size?: number; color?: string }> = ({ size = 14, color = '#fff' }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill={color} style={{ display: 'block' }}>
    <path d="M12 2.5l2.1 6.1 6.4 2.1-6.4 2.2L12 19l-2.1-6.1-6.4-2.2 6.4-2.1z" />
    <path d="M19 15.5l.9 2.3 2.3.9-2.3.9-.9 2.3-.9-2.3-2.3-.9 2.3-.9z" opacity={0.8} />
  </svg>
);

export const WarnIcon: React.FC<{ size?: number; color?: string }> = ({ size = 12, color = C.warning }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth={2.6} strokeLinecap="round" style={{ display: 'block' }}>
    <path d="M12 3.5l9.5 16.5h-19z" strokeLinejoin="round" />
    <path d="M12 10v4.2M12 17.2v.3" />
  </svg>
);

export const Spinner: React.FC<{ frame: number; size?: number; color?: string; track?: string }> = ({
  frame,
  size = 14,
  color = C.primary,
  track = 'rgba(10,102,255,0.18)',
}) => (
  <svg width={size} height={size} viewBox="0 0 24 24" style={{ display: 'block', transform: `rotate(${frame * 14}deg)` }}>
    <circle cx="12" cy="12" r="9" fill="none" stroke={track} strokeWidth="3" />
    <path d="M12 3a9 9 0 0 1 9 9" fill="none" stroke={color} strokeWidth="3" strokeLinecap="round" />
  </svg>
);

/** Text revealed by a moving wipe with a luminous caret (shaping-safe for Bangla). */
export const WipeText: React.FC<{
  text: React.ReactNode;
  t: number; // 0..1
  caret?: boolean;
  color?: string;
  style?: React.CSSProperties;
}> = ({ text, t, caret = true, color = C.primary, style }) => {
  const p = Math.max(0, Math.min(1, t));
  return (
    <span style={{ position: 'relative', display: 'inline-block', whiteSpace: 'nowrap', ...style }}>
      <span style={{ clipPath: `inset(-20% ${((1 - p) * 100).toFixed(2)}% -20% 0)`, display: 'inline-block' }}>{text}</span>
      {caret && p > 0 && p < 1 && (
        <span
          style={{
            position: 'absolute',
            top: '8%',
            bottom: '8%',
            left: `${(p * 100).toFixed(2)}%`,
            width: 2,
            marginLeft: 1,
            borderRadius: 2,
            background: color,
            boxShadow: `0 0 8px 1px ${color}, 0 0 18px 4px rgba(56,189,248,0.45)`,
          }}
        />
      )}
    </span>
  );
};

export const Dot: React.FC<{ color: string; size?: number; glow?: number }> = ({ color, size = 7, glow = 0.5 }) => (
  <i
    style={{
      display: 'inline-block',
      width: size,
      height: size,
      borderRadius: 99,
      background: color,
      boxShadow: `0 0 0 ${size * 0.45}px ${color}${Math.round(glow * 40).toString(16).padStart(2, '0')}`,
      flex: 'none',
    }}
  />
);
