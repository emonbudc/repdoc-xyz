import React from 'react';
import { Composition } from 'remotion';
import { HeroFilm } from './film/HeroFilm';
import { DESKTOP, DURATION, FPS, MOBILE, FilmProps } from './film/constants';

export const RemotionRoot: React.FC = () => (
  <>
    <Composition<any, FilmProps>
      id="RepdocHeroFilm"
      component={HeroFilm}
      durationInFrames={DURATION}
      fps={FPS}
      width={DESKTOP.width}
      height={DESKTOP.height}
      defaultProps={{ lang: 'bn', variant: 'desktop' }}
    />
    <Composition<any, FilmProps>
      id="RepdocHeroFilmEn"
      component={HeroFilm}
      durationInFrames={DURATION}
      fps={FPS}
      width={DESKTOP.width}
      height={DESKTOP.height}
      defaultProps={{ lang: 'en', variant: 'desktop' }}
    />
    <Composition<any, FilmProps>
      id="RepdocHeroFilmMobile"
      component={HeroFilm}
      durationInFrames={DURATION}
      fps={FPS}
      width={MOBILE.width}
      height={MOBILE.height}
      defaultProps={{ lang: 'bn', variant: 'mobile' }}
    />
  </>
);
