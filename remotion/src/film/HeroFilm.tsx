import React from 'react';
import { AbsoluteFill, useCurrentFrame } from 'remotion';
import { COPY, DESKTOP, FilmProps, L, MOBILE, T, FONT } from './constants';
import { camAt, clamp01, mix, prog, sp, E, CamKey } from './anim';
import { Layer } from './parts/ui';
import { PhoneScreen, PhoneShell } from './parts/Phone';
import { OcrPanel } from './parts/OcrPanel';
import { BrowserPanel } from './parts/Browser';
import { AiAnalysisPanel, OptionsPanel } from './parts/AiPanel';
import { Backdrop, CursorActor, DataStreams, DoneToast } from './parts/Atmosphere';

/* Choreographed 3D spline camera track (seamless loop: frame 0 ≈ frame 570) */
const CAM_KEYS_DESKTOP: ReadonlyArray<CamKey> = [
  [0, { fx: 495, fy: 410, zoom: 0.90, rx: 4, ry: 9, rz: -0.6 }],
  [26, { fx: 342, fy: 392, zoom: 1.09, rx: 3, ry: 11, rz: -0.4 }],
  [92, { fx: 378, fy: 376, zoom: 1.06, rx: 2, ry: 7, rz: 0.2 }],
  [142, { fx: 605, fy: 390, zoom: 0.94, rx: 5, ry: -3, rz: 0.4 }],
  [196, { fx: 810, fy: 382, zoom: 1.04, rx: 3, ry: -8, rz: -0.2 }],
  [256, { fx: 882, fy: 376, zoom: 1.12, rx: 2, ry: -6, rz: 0 }],
  [308, { fx: 892, fy: 385, zoom: 1.10, rx: 2.5, ry: -5, rz: 0.2 }],
  [372, { fx: 880, fy: 400, zoom: 1.07, rx: 3, ry: -4, rz: 0 }],
  [416, { fx: 752, fy: 398, zoom: 1.03, rx: 2, ry: -1.5, rz: 0 }],
  [486, { fx: 720, fy: 400, zoom: 0.99, rx: 3, ry: 2, rz: -0.3 }],
  [544, { fx: 615, fy: 404, zoom: 0.88, rx: 4, ry: 6, rz: -0.5 }],
  [570, { fx: 495, fy: 410, zoom: 0.90, rx: 4, ry: 9, rz: -0.6 }],
];

/* Tighter framing for portrait/mobile hero container */
const CAM_KEYS_MOBILE: ReadonlyArray<CamKey> = [
  [0, { fx: 460, fy: 415, zoom: 0.72, rx: 4, ry: 8, rz: -0.4 }],
  [28, { fx: 325, fy: 395, zoom: 0.88, rx: 2.5, ry: 10, rz: -0.2 }],
  [92, { fx: 380, fy: 378, zoom: 0.82, rx: 2, ry: 6, rz: 0 }],
  [144, { fx: 615, fy: 390, zoom: 0.74, rx: 4, ry: -2, rz: 0.2 }],
  [200, { fx: 860, fy: 382, zoom: 0.92, rx: 2.5, ry: -6, rz: 0 }],
  [260, { fx: 895, fy: 378, zoom: 0.98, rx: 2, ry: -5, rz: 0 }],
  [316, { fx: 898, fy: 386, zoom: 0.97, rx: 2, ry: -4, rz: 0 }],
  [374, { fx: 888, fy: 400, zoom: 0.94, rx: 2, ry: -3, rz: 0 }],
  [418, { fx: 755, fy: 398, zoom: 0.82, rx: 2, ry: -1, rz: 0 }],
  [490, { fx: 715, fy: 400, zoom: 0.77, rx: 3, ry: 2, rz: -0.2 }],
  [544, { fx: 580, fy: 408, zoom: 0.70, rx: 3.5, ry: 6, rz: -0.3 }],
  [570, { fx: 460, fy: 415, zoom: 0.72, rx: 4, ry: 8, rz: -0.4 }],
];

export const HeroFilm: React.FC<FilmProps> = ({ lang = 'bn', variant = 'desktop' }) => {
  const frame = useCurrentFrame();
  const copy = COPY[lang] || COPY.bn;
  const dims = variant === 'mobile' ? MOBILE : DESKTOP;
  const cam = camAt(frame, variant === 'mobile' ? CAM_KEYS_MOBILE : CAM_KEYS_DESKTOP);

  /* Ambient breathing float (subtle, never bouncy) */
  const breathe = Math.sin(frame * 0.042) * 3.5;

  /* ── Layer entrance/exit choreography & Depth-of-Field ──────── */
  // Phone stays hero during scan, then gently softens & pulls back
  const phoneEnter = sp(frame, 0, { damping: 18, stiffness: 110 });
  const phoneFocusOut = prog(frame, T.aiOpen[0] - 8, T.aiOpen[1], E.glide);
  const phoneBack = 1 - prog(frame, T.toast[0] - 16, T.toast[0] + 10, E.glide);
  const phoneBlur = phoneFocusOut * phoneBack * 2.2;
  const phoneOpacity = mix(0.86, 1, phoneEnter) * mix(1, 0.86, phoneFocusOut * phoneBack);
  const phoneZ = L.phone.z - phoneFocusOut * phoneBack * 42;
  const phoneScale = mix(0.92, 1, phoneEnter) * mix(1, 0.94, phoneFocusOut * phoneBack);

  // Floating OCR extraction panel: enters during NID scan, exits into transfer
  const ocrIn = sp(frame, 30, { damping: 17, stiffness: 135 });
  const ocrOut = prog(frame, T.aiOpen[0] - 10, T.aiOpen[1] + 6, E.glide);
  const ocrOpacity = clamp01(ocrIn * 1.4) * (1 - ocrOut);
  const ocrScale = mix(0.88, 1, ocrIn) * mix(1, 0.86, ocrOut);
  const ocrX = L.ocr.x + (1 - ocrIn) * -28 + ocrOut * 92;
  const ocrY = L.ocr.y + (1 - ocrIn) * 18 - ocrOut * 14 + breathe * 0.6;
  const ocrZ = L.ocr.z - ocrOut * 85;
  const ocrBlur = ocrOut * 5.5;

  // Browser workspace: starts soft in depth, sharpens during transfer & autofill
  const browserBlur =
    mix(2.6, 0, prog(frame, T.streams[0] - 8, T.aiOpen[0] + 6, E.glide)) +
    mix(0, 1.5, prog(frame, T.aiOpen[0], T.aiOpen[1])) * (1 - prog(frame, T.optionsOut[0], T.optionsOut[1] + 8));
  const browserOpacity = mix(0.76, 1, prog(frame, T.streams[0] - 18, T.streams[0] + 22));

  // AI Analysis panel (Ch 3)
  const aiIn = sp(frame, T.aiOpen[0], { damping: 16, stiffness: 135 });
  const aiOut = prog(frame, T.optionsIn[0] - 4, T.optionsIn[1] - 4, E.glide);
  const aiOpacity = clamp01(aiIn * 1.4) * (1 - aiOut);
  const aiScale = mix(0.88, 1, aiIn) * mix(1, 0.92, aiOut);
  const aiZ = L.ai.z + (1 - aiIn) * -40 - aiOut * 36;
  const aiBlur = (1 - clamp01(aiIn)) * 4 + aiOut * 6;

  // Field Comparison & Selection panel (Ch 4)
  const optIn = sp(frame, T.optionsIn[0], { damping: 16, stiffness: 140 });
  const optOut = prog(frame, T.optionsOut[0], T.optionsOut[1], E.exit);
  const optOpacity = clamp01(optIn * 1.4) * (1 - optOut);
  const optScale = mix(0.90, 1, optIn) * mix(1, 0.86, optOut);
  const optZ = L.options.z + (1 - optIn) * 48 + optOut * 42;
  const optBlur = (1 - clamp01(optIn)) * 3 + optOut * 7;

  // Seamless loop bloom at tail (548..570)
  const loopBloom =
    frame >= T.loopBloom ? Math.sin(clamp01((frame - T.loopBloom) / (570 - T.loopBloom)) * Math.PI) * 0.22 : 0;

  return (
    <AbsoluteFill
      style={{
        overflow: 'hidden',
        background: '#f2f6fc',
        fontFamily: FONT,
        userSelect: 'none',
      }}
    >
      <Backdrop frame={frame} camX={cam.fx - 640} camY={cam.fy - 400} />

      {/* 3D Perspective Stage */}
      <div
        style={{
          position: 'absolute',
          inset: 0,
          perspective: variant === 'mobile' ? '1500px' : '1850px',
          perspectiveOrigin: '50% 48%',
          overflow: 'hidden',
        }}
      >
        <div
          style={{
            position: 'absolute',
            left: dims.width / 2 - 640,
            top: dims.height / 2 - 400,
            width: 1280,
            height: 800,
            transformOrigin: '640px 400px',
            transformStyle: 'preserve-3d',
            transform: `scale(${cam.zoom.toFixed(4)}) rotateX(${cam.rx.toFixed(3)}deg) rotateY(${cam.ry.toFixed(3)}deg) rotateZ(${(cam.rz ?? 0).toFixed(3)}deg) translate3d(${(640 - cam.fx).toFixed(2)}px, ${(400 - cam.fy).toFixed(2)}px, 0)`,
            willChange: 'transform',
          }}
        >
          {/* Layer 0: Desktop SaaS Browser Workspace */}
          <Layer
            x={L.browser.x}
            y={L.browser.y + breathe * 0.25}
            z={L.browser.z}
            w={L.browser.w}
            h={L.browser.h}
            opacity={browserOpacity}
            blur={browserBlur}
          >
            <BrowserPanel frame={frame} copy={copy} lang={lang} z={0} />
          </Layer>

          {/* Layer 1: Optical Android Phone Scanner */}
          <Layer
            x={L.phone.x - prog(frame, T.toast[0] - 28, T.toast[0] + 6, E.glide) * 44}
            y={L.phone.y + (1 - phoneEnter) * 42 + breathe * 0.7}
            z={phoneZ}
            w={L.phone.w}
            h={L.phone.h}
            ry={mix(10, 5, phoneFocusOut)}
            rx={1.5}
            scale={phoneScale}
            opacity={phoneOpacity}
            blur={phoneBlur}
          >
            <PhoneShell>
              <PhoneScreen frame={frame} copy={copy} lang={lang} glare={cam.ry * 2.1 - 6} />
            </PhoneShell>
          </Layer>

          {/* Layer 2: Floating OCR Extraction Bridge Panel */}
          <Layer
            x={ocrX}
            y={ocrY}
            z={ocrZ}
            w={L.ocr.w}
            h={L.ocr.h}
            ry={-4}
            scale={ocrScale}
            opacity={ocrOpacity}
            blur={ocrBlur}
          >
            <OcrPanel frame={frame} copy={copy} lang={lang} z={ocrZ} />
          </Layer>

          {/* Layer 3: Curved Luminous Data Streams */}
          <DataStreams frame={frame} />

          {/* Layer 4: AI Analysis & Mismatch Matrix */}
          <Layer
            x={L.ai.x}
            y={L.ai.y + (1 - aiIn) * 26 + breathe * 0.45}
            z={aiZ}
            w={L.ai.w}
            h={L.ai.h}
            scale={aiScale}
            opacity={aiOpacity}
            blur={aiBlur}
          >
            <AiAnalysisPanel frame={frame} copy={copy} lang={lang} z={aiZ} />
          </Layer>

          {/* Layer 5: Field Comparison & Selection Panel */}
          <Layer
            x={L.options.x}
            y={L.options.y + (1 - optIn) * 18 - optOut * 14 + breathe * 0.35}
            z={optZ}
            w={L.options.w}
            h={L.options.h}
            scale={optScale}
            opacity={optOpacity}
            blur={optBlur}
          >
            <OptionsPanel frame={frame} copy={copy} lang={lang} z={optZ} />
          </Layer>

          {/* Layer 6: Precision Cursor & Click Ripples */}
          <CursorActor frame={frame} />

          {/* Layer 7: Floating Completion Toast */}
          <DoneToast frame={frame} copy={copy} />
        </div>
      </div>

      {/* Subtle cinematic vignette */}
      <div
        style={{
          position: 'absolute',
          inset: 0,
          pointerEvents: 'none',
          boxShadow: 'inset 0 0 90px -20px rgba(10,56,140,0.14)',
        }}
      />

      {/* Seamless loop transition bloom */}
      {loopBloom > 0.002 && (
        <div
          style={{
            position: 'absolute',
            inset: 0,
            background: '#f2f6fc',
            opacity: loopBloom,
            pointerEvents: 'none',
          }}
        />
      )}
    </AbsoluteFill>
  );
};
