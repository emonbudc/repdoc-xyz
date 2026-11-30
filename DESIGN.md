---
name: Repdoc
description: Bengali operator toolkit — light, precise admin system on a deep-blue accent
colors:
  primary: "#0B57D0"
  primary-hover: "#093B9C"
  primary-light: "#EEF4FF"
  bg-base: "#F4F7FC"
  surface: "#FFFFFF"
  bg-muted: "#EEF4FF"
  text-primary: "#12233F"
  text-muted: "#66758C"
  border: "#DFE7F2"
  border-strong: "#CFDCF0"
  success: "#12A065"
  success-bg: "#EAF8F1"
  success-text: "#047857"
  warning: "#B45309"
  warning-bg: "#FFF7E8"
  danger: "#B42318"
  danger-bg: "#FEF5F4"
  danger-text: "#B91C1C"
typography:
  body:
    fontFamily: "'Inter', 'Noto Sans Bengali', system-ui, sans-serif"
    fontSize: "1rem"
  headline:
    fontFamily: "'Inter', 'Noto Sans Bengali', system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
  stat:
    fontFamily: "'Inter', 'Noto Sans Bengali', system-ui, sans-serif"
    fontSize: "1.35rem"
    fontWeight: 700
  label:
    fontFamily: "'Inter', 'Noto Sans Bengali', system-ui, sans-serif"
    fontSize: "0.9rem"
    fontWeight: 600
  caption:
    fontFamily: "'Inter', 'Noto Sans Bengali', system-ui, sans-serif"
    fontSize: "0.85rem"
  mono:
    fontFamily: "'JetBrains Mono', ui-monospace, monospace"
    fontSize: "0.82rem"
rounded:
  sm: "10px"
  md: "14px"
  lg: "20px"
  full: "999px"
spacing:
  s2: "8px"
  s3: "12px"
  s4: "16px"
  s5: "24px"
  s6: "32px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.surface}"
    rounded: "{rounded.sm}"
  panel:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.md}"
---

# Design System: Repdoc

## Overview

**Creative North Star: "The Parishad Ledger, Kept Digital"**

Repdoc's interface is a working register, not a showcase: light surfaces,
one deep blue, ruled borders, and status told in plain Bangla. The admin
system is an Operate surface — scanability, consistency and the patterns
the operator already knows outrank expression. Density is comfortable:
panels stack in a single column on phones and breathe in a 1200px
container on desktop.

**Key Characteristics:**

- Light theme only in admin; deep blue (#0B57D0) is the single accent.
- Status is a color *and* a word — green/amber/red always paired with
  Bangla text, never color alone.
- Panels (white, 14px radius, hairline border) are the only container.
- Bengali copy everywhere; numerals in data use tabular figures.

## Colors

A restrained blue-and-paper palette: one accent, three status colors,
and cool blue-grays doing all the neutral work.

### Primary

- **Repdoc Blue** (#0B57D0): links, primary buttons, active nav, focus
  borders. Hover deepens to #093B9C. Its tint (#EEF4FF) fills muted
  surfaces and selected rows.

### Neutral

- **Ledger Paper** (#F4F7FC): page background.
- **Panel White** (#FFFFFF): every panel and card surface.
- **Ink** (#12233F): headings and body text.
- **Pencil Gray** (#66758C): secondary text, captions, timestamps.
- **Rule Line** (#DFE7F2): panel borders and table rules; #CFDCF0 when a
  border must separate interactive zones.

### Status

- **Seal Green** (#12A065 on #EAF8F1): healthy, connected, passing.
- **Amber Note** (#B45309 on #FFF7E8): attention, expiring, unverified.
- **Red Flag** (#B42318 on #FEF5F4): down, failed, revoked, danger.

**The One Accent Rule.** Repdoc Blue is the only decorative color.
Everything else on screen is a neutral or a status color carrying
information; a second brand hue is never introduced for variety.

## Typography

**Body/Headline Font:** Inter with Noto Sans Bengali (system-ui fallback)
— one stack serves English labels and Bangla prose without a seam.
**Mono Font:** JetBrains Mono, reserved for real data: tokens' names,
file paths, hashes, DNS values — never as decoration.

**Character:** plain and clerical. Headings are short Bangla noun phrases;
body copy explains state and next step in one or two sentences.

### Hierarchy

- **Admin Title** (700, ~1.5rem): the page name, once per page.
- **Panel Head** (600, ~0.95rem): a panel's subject, no ornament.
- **Body** (400, 1rem, line-height ~1.65 for Bangla): status prose.
- **Caption** (400, 0.85rem, Pencil Gray): timestamps, cache ages, hints.

## Layout

- Container max 1200px, 20px gutters; admin shell adds a fixed sidebar
  (collapsible to an icon rail) and a topbar.
- Panels stack vertically with 16px gaps; inside a panel, 16–24px
  padding. Multi-card summaries use an auto-fit grid,
  `minmax(230px, 1fr)`, so a phone gets one column without media queries.
- Spacing scale: 8 / 12 / 16 / 24 / 32 / 48 / 64px. More space above a
  heading than below it.

## Elevation & Depth

Depth is tonal first: paper background, white panels, hairline rules.
Shadows are soft and rare — `0 1px 2px rgba(15,23,42,.06)` at rest,
larger only for menus and dialogs. No hard offset shadows, no glass,
no blur decoration.

## Shapes

Softly squared: 10px on buttons and inputs, 14px on panels, 20px on
large feature surfaces, full-round only for pills and avatars. Borders
are always full-perimeter hairlines — never a one-sided accent bar.

## Components

### Buttons

- **Primary:** Repdoc Blue fill, white text, 10px radius.
- **Default/Ghost:** white fill, Rule Line border, Ink text.
- **Danger:** outline in Red Flag until the destructive variant confirms.

### Panels

- White surface, 14px radius, 1px Rule Line border, a plain panel head
  (subject line, optionally a right-aligned action) and a padded body.
  Panels never nest inside panels.

### Tables

- Full-width inside a panel body; hairline row rules; muted header text;
  mono font for machine values (DNS targets, hashes, dates from APIs).

### Status Lines

- A colored status word (Seal Green / Amber Note / Red Flag) followed by
  the plain-language explanation and, when stale, the cache age. Used by
  Backup, SEO health and the Site Portal checklists.

### Navigation

- The shared admin sidebar (`admin/includes/layout.php`) is the only
  navigation system. New sections join it as items or collapsible groups;
  no page invents its own menu.

## Do's and Don'ts

### Do:

- **Do** reuse the shared admin layout, panel, table and button classes
  for every new admin surface.
- **Do** pair every status color with a Bangla word saying what it means.
- **Do** show an honest empty state ("সংযুক্ত নয়", "যাচাই করা যায়নি")
  with the next step, instead of hiding a missing integration.
- **Do** keep machine values (hashes, DNS records, expiry dates) in the
  mono font so they can be compared character by character.

### Don't:

- **Don't** introduce a second accent color, gradient text, or decorative
  gradients anywhere in admin.
- **Don't** nest panels, or put a colored side-bar on a panel to fake
  emphasis — use a status word or a tint.
- **Don't** use emoji or unicode glyphs as icons; icons come from the
  shared inline SVG sprite in the admin layout.
- **Don't** display any secret value (token, key) back to the screen —
  name the integration and its state only.
