# Product

<!-- impeccable:product-schema 1 -->

> Note: This record was written by the build agent from repository evidence
> and the owner's Site Portal plan (2026-12-01) because no interview round
> was available. Facts drawn from inference rather than an explicit owner
> answer are marked *(inferred)*.

## Platform

web

## Users

- **Site owner / admin (primary for the Admin panel and Site Portal):** the
  Repdoc operator himself, working mostly from an Android phone, checking
  site health, SEO, users, subscriptions and tools in short sessions.
- **Computer-shop and Union Parishad (UDC) operators across Bangladesh:**
  the public site's users. They download document templates and run
  generators (certificates, CV, prottoyon) as part of paid counter work for
  walk-in customers.
- **Union Parishad office staff:** use the My Union modules (chairman,
  members, reports and letters, lactating-allowance packages).

## Product Purpose

Repdoc (repdoc.xyz) is a Bengali document-template and operator toolkit:
free Word/Excel/PDF templates behind a short ad gate, and subscription-based
generators (birth/death certificates, NID tools, voter search, prottoyon,
CV maker) that computer-shop and parishad operators use in daily counter
work. Success means operators finish a customer's document faster and the
owner can run the whole service — users, credits/subscriptions, tools,
SEO — from one admin panel.

## Positioning

A Bengali-first, operator-grade toolkit built around the real paperwork of
Bangladeshi union parishads and computer shops — 27+ prottoyon/certificate
types, BDRIS-adjacent tools and parishad letter workflows — rather than a
generic template download site.

## Operating Context

- Operators work at shop counters, often on phones, with customers waiting;
  flows must be short, forgiving and readable at a glance.
- The owner works as office staff at Balua Union Parishad (Baluahat,
  Sonatola, Bogura); My Union defaults reflect that parishad.
- Business model (since 2026-11-24): templates free after a 15-second ad
  gate, 5 downloads/day for free visitors; generators on subscription —
  monthly ৳300, 6 months ৳700, 1 year ৳1000 — paid by manual bKash
  verification.
- The Site Portal (admin/portal/) exists so the owner stops juggling four
  external panels (Cloudflare, cPanel, Google Search Console, Bing
  Webmaster) and sees site health, indexing, security and domain/hosting
  state in one place, in Bangla.

## Capabilities and Constraints

- Stack: PHP (no framework) + vanilla JavaScript + CSS; SQLite/MySQL
  dual-dialect data layer; runtime data and secrets live in `love/`
  (web-denied, never committed).
- UI language: Bangla first, everywhere, including admin. Bengali numerals
  appear in user-facing counters and dates where the incumbent UI does.
- Sensitive tools (voter, NID, birth) stay behind login; public pages carry
  no links or mentions of them (legal cleanup, 2026-11-24).
- Third-party limits that shape features: Bing Webmaster API is partial;
  cPanel API depends on host policy; Cloudflare tokens are zone-scoped to
  repdoc.xyz only.
- Secrets are pasted by the owner into admin panels and stored server-side;
  they are never sent in chat and never committed.

## Brand Commitments

- Name and logo: "Repdoc" with the existing logo assets
  (`admin/assets/image/logo.png`, `public/` icons) — never redrawn or
  replaced by generated artwork.
- Voice: plain, direct Bangla; status and error copy names the problem and
  the recovery step.
- Admin identity: the existing admin design system (tokens in
  `src/assets/css/tokens.css`, admin chrome in `admin/includes/layout.php`)
  is binding for new admin surfaces, including the Site Portal. *(inferred
  from the owner's standing instruction that new work must match the
  incumbent admin look)*

## Evidence on Hand

- Live site: https://repdoc.xyz (homepage indexed in Google; sitemap with
  244 URLs; Bing sitemap accepted).
- Admin modules in production: SEO (with permanent GSC OAuth connection),
  subscriptions, backup, tool manager, My Union.
- No testimonials or marketing claims are on file; none may be fabricated.

## Product Principles

1. **Operator speed first:** every flow is judged by a counter with a
   customer waiting — few steps, big tap targets, no dead ends.
2. **Bangla is the product language,** not a translation layer.
3. **Show real state or say so:** dashboards show live/cached real data or
   an honest "not connected / could not verify" state — never invented
   numbers.
4. **Secrets stay server-side:** tokens live in `love/`, are pasted through
   admin forms, and are never displayed back.
5. **Read-only before action:** new integrations start as visibility;
   destructive actions arrive later, behind confirmation and audit logs.

## Accessibility & Inclusion

- Primary device is a mid-range Android phone on variable networks: pages
  must render fast, cache aggressively, and stay usable at 360px width.
- Body text contrast follows the incumbent token palette (dark ink on
  light surfaces).
