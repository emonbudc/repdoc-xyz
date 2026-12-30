/* ═══════════════════════════════════════════════════════════════
   Repdoc Hero Film — Live @remotion/player Embed
   Mounts directly into #rdHeroStage on the PHP homepage.
   Preserves existing status pill, play/pause button, 5-chapter nav,
   bilingual switcher sync (repdoc:langchange) & reduced motion.
   ═══════════════════════════════════════════════════════════════ */
import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Player, PlayerRef } from '@remotion/player';
import { HeroFilm } from './film/HeroFilm';
import {
  CHAPTERS,
  COPY,
  DESKTOP,
  DURATION,
  FPS,
  FilmProps,
  Lang,
  MOBILE,
  STORYBOARD,
  Variant,
  chapterAt,
  num,
} from './film/constants';

declare global {
  interface Window {
    REPDOC_LANG?: string;
  }
}

const getLang = (): Lang => {
  if (window.REPDOC_LANG === 'en' || window.REPDOC_LANG === 'bn') return window.REPDOC_LANG;
  return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'bn';
};

const PAUSE_ICON =
  '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
const PLAY_ICON =
  '<svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>';

const HeroFilmApp: React.FC = () => {
  const playerRef = useRef<PlayerRef>(null);
  const [lang, setLang] = useState<Lang>(getLang);
  const [variant, setVariant] = useState<Variant>(() =>
    window.matchMedia('(max-width: 640px)').matches ? 'mobile' : 'desktop'
  );
  const reduceMotion = useMemo(
    () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    []
  );

  // Refs to DOM controls rendered by index.php
  const stageRef = useRef<HTMLElement | null>(null);
  const statusElRef = useRef<HTMLElement | null>(null);
  const progElRef = useRef<HTMLElement | null>(null);
  const playBtnRef = useRef<HTMLButtonElement | null>(null);
  const chapterBtnsRef = useRef<HTMLButtonElement[]>([]);
  const currentChapterRef = useRef<number>(-1);
  const userPausedRef = useRef<boolean>(reduceMotion);

  const dims = variant === 'mobile' ? MOBILE : DESKTOP;
  const inputProps = useMemo<FilmProps>(() => ({ lang, variant }), [lang, variant]);

  const updateChapterUI = (idx: number, activeLang: Lang) => {
    const copy = COPY[activeLang] || COPY.bn;
    const ch = copy.chapters[idx] || copy.chapters[0];
    if (statusElRef.current) {
      statusElRef.current.textContent = `${num(idx + 1, activeLang)}/${num(5, activeLang)} · ${ch[1]}`;
    }
    chapterBtnsRef.current.forEach((btn, i) => {
      const active = i === idx;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    currentChapterRef.current = idx;
  };

  const syncPlayButton = (paused: boolean, activeLang: Lang) => {
    const btn = playBtnRef.current;
    if (!btn) return;
    btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
    btn.setAttribute(
      'aria-label',
      paused
        ? activeLang === 'en'
          ? 'Play animation'
          : 'অ্যানিমেশন চালু করুন'
        : activeLang === 'en'
          ? 'Pause animation'
          : 'অ্যানিমেশন বিরতি দিন'
    );
    btn.innerHTML = paused ? PLAY_ICON : PAUSE_ICON;
  };

  // Responsive desktop/mobile framing
  useEffect(() => {
    const mq = window.matchMedia('(max-width: 640px)');
    const onChange = (e: MediaQueryListEvent) => setVariant(e.matches ? 'mobile' : 'desktop');
    mq.addEventListener('change', onChange);
    return () => mq.removeEventListener('change', onChange);
  }, []);

  // Bilingual switcher integration
  useEffect(() => {
    const onLang = (ev: Event) => {
      const next = (ev as CustomEvent<{ lang?: string }>).detail?.lang === 'en' ? 'en' : getLang();
      setLang(next);
      updateChapterUI(Math.max(0, currentChapterRef.current), next);
      syncPlayButton(userPausedRef.current, next);
    };
    window.addEventListener('repdoc:langchange', onLang);
    return () => window.removeEventListener('repdoc:langchange', onLang);
  }, []);

  // Bind existing page controls + Player events
  useEffect(() => {
    stageRef.current = document.getElementById('rdHeroStage');
    statusElRef.current = document.getElementById('rdStageStatus');
    progElRef.current = stageRef.current?.querySelector('.rd-stage-prog i') ?? null;
    playBtnRef.current = document.getElementById('rdPlayToggle') as HTMLButtonElement | null;
    chapterBtnsRef.current = Array.from(document.querySelectorAll('.rd-fnav-btn')) as HTMLButtonElement[];

    if (stageRef.current) {
      stageRef.current.classList.add('is-remotion-ready');
    }

    const p = playerRef.current;
    if (!p) return;

    const initialChapter = reduceMotion ? 4 : 0;
    updateChapterUI(initialChapter, lang);
    syncPlayButton(userPausedRef.current, lang);

    if (reduceMotion && progElRef.current) {
      progElRef.current.style.transform = 'scaleX(1)';
    }

    const onFrameUpdate = (e: { detail: { frame: number } }) => {
      const f = e.detail.frame;
      if (progElRef.current) {
        progElRef.current.style.transform = `scaleX(${Math.min(1, f / (DURATION - 1)).toFixed(4)})`;
      }
      const ch = chapterAt(f);
      if (ch !== currentChapterRef.current) {
        updateChapterUI(ch, getLang());
      }
    };

    const onPlay = () => syncPlayButton(false, getLang());
    const onPause = () => syncPlayButton(true, getLang());

    p.addEventListener('frameupdate', onFrameUpdate);
    p.addEventListener('play', onPlay);
    p.addEventListener('pause', onPause);

    // Chapter nav buttons
    const cleanups: Array<() => void> = [];
    chapterBtnsRef.current.forEach((btn, idx) => {
      const onClick = () => {
        const targetFrame = reduceMotion ? STORYBOARD[idx] : CHAPTERS[idx];
        p.seekTo(targetFrame);
        updateChapterUI(idx, getLang());
        if (progElRef.current) {
          progElRef.current.style.transform = `scaleX(${Math.min(1, targetFrame / (DURATION - 1)).toFixed(4)})`;
        }
        if (!reduceMotion && !userPausedRef.current) {
          p.play();
        }
      };
      btn.addEventListener('click', onClick);
      cleanups.push(() => btn.removeEventListener('click', onClick));
    });

    // Play / pause toggle
    const playBtn = playBtnRef.current;
    if (playBtn) {
      const onToggle = () => {
        if (p.isPlaying()) {
          userPausedRef.current = true;
          p.pause();
        } else {
          userPausedRef.current = false;
          p.play();
        }
      };
      playBtn.addEventListener('click', onToggle);
      cleanups.push(() => playBtn.removeEventListener('click', onToggle));
    }

    // Pause automatically when scrolled offscreen to save CPU/battery
    let io: IntersectionObserver | null = null;
    if (!reduceMotion && stageRef.current && 'IntersectionObserver' in window) {
      io = new IntersectionObserver(
        (entries) => {
          const visible = entries.some((en) => en.isIntersecting);
          if (!visible && p.isPlaying()) {
            p.pause();
          } else if (visible && !userPausedRef.current && !p.isPlaying()) {
            p.play();
          }
        },
        { threshold: 0.08 }
      );
      io.observe(stageRef.current);
    }

    return () => {
      p.removeEventListener('frameupdate', onFrameUpdate);
      p.removeEventListener('play', onPlay);
      p.removeEventListener('pause', onPause);
      cleanups.forEach((fn) => fn());
      io?.disconnect();
    };
  }, [reduceMotion]);

  return (
    <Player
      ref={playerRef}
      component={HeroFilm}
      inputProps={inputProps}
      durationInFrames={DURATION}
      compositionWidth={dims.width}
      compositionHeight={dims.height}
      fps={FPS}
      initialFrame={reduceMotion ? STORYBOARD[4] : 0}
      autoPlay={!reduceMotion}
      loop
      controls={false}
      clickToPlay={false}
      doubleClickToFullscreen={false}
      spaceKeyToPlayOrPause={false}
      acknowledgeRemotionLicense
      initiallyMuted
      numberOfSharedAudioTags={0}
      style={{
        width: '100%',
        height: '100%',
        display: 'block',
      }}
    />
  );
};

function mount() {
  const target = document.getElementById('rdHeroFilmMount');
  if (!target) return;
  const root = createRoot(target);
  root.render(<HeroFilmApp />);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mount, { once: true });
} else {
  mount();
}
