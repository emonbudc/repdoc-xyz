import { Config } from '@remotion/cli/config';

// Studio / render settings for the Repdoc hero film.
// The homepage does NOT use a rendered video: it embeds the same composition
// live through @remotion/player (see src/embed.tsx + build.mjs).
Config.setVideoImageFormat('jpeg');
Config.setOverwriteOutput(true);
Config.setChromiumOpenGlRenderer('angle');
