// Bundles the Remotion hero film + @remotion/player into one static IIFE that
// the PHP homepage loads directly (the host has no Node build step).
//   npm run build        → ../src/assets/v4/js/hero-film.js
//   npm run build:watch  → rebuild on change
import * as esbuild from 'esbuild';

const watch = process.argv.includes('--watch');

const options = {
  entryPoints: ['src/embed.tsx'],
  outfile: '../src/assets/v4/js/hero-film.js',
  bundle: true,
  minify: true,
  format: 'iife',
  target: ['es2020', 'chrome88', 'safari14.1', 'firefox80'],
  jsx: 'automatic',
  legalComments: 'eof',
  define: { 'process.env.NODE_ENV': '"production"' },
  banner: {
    js: '/* Repdoc hero film — generated from /remotion (Remotion + React). Do not edit by hand; run `npm run build` in /remotion. */',
  },
  logLevel: 'info',
};

if (watch) {
  const ctx = await esbuild.context(options);
  await ctx.watch();
} else {
  const result = await esbuild.build({ ...options, metafile: true });
  const out = Object.entries(result.metafile.outputs)[0];
  console.log(`hero-film.js: ${(out[1].bytes / 1024).toFixed(1)} KB`);
}
