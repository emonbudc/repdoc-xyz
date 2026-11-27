#!/usr/bin/env python3
import argparse
import html
import json
import os
import re
import subprocess
import sys
import time
from collections import defaultdict
from pathlib import Path

BN = '০১২৩৪৫৬৭৮৯'
BN2EN = str.maketrans(BN, '0123456789')
RE_WORD = re.compile(
    r'<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">(.*?)</word>')
RE_BOOK = re.compile(r'বই\s*নং\s*-\s*([০-৯0-9]+)')
RE_REGNO = re.compile(r'^[০-৯0-9]{17}$')
RE_DATE = re.compile(r'^([০-৯0-9]{1,2})/([০-৯0-9]{1,2})/([০-৯0-9]{2,4})$')
RE_URL = re.compile(r'/(?:br|book)/print/(\d+)/')
RE_PAGELBL = re.compile(r'পাতা\s*-\s*([০-৯0-9]+)')

COLS = [
    ('reg_date', 70.0),
    ('reg_no', 150.0),
    ('ward', 165.0),
    ('name', 280.0),
    ('dob', 325.0),
    ('gender', 350.0),
    ('birth_place', 470.0),
    ('mother', 590.0),
    ('mother_nationality', 635.0),
    ('father', 752.0),
    ('father_nationality', 800.0),
    ('address', 923.0),
    ('certificate_date', 1e9),
]

DATE_FIELDS = ('reg_date', 'dob', 'certificate_date')


def extract_words(pdf):
    """PyMuPDF-based replacement for the pdftotext -bbox pass.

    Returns the same shape split_pages() produced: per page a list of
    (xMin, yMin, word) with the origin at the TOP-left of the page, in
    points — so parse_pages() below runs unchanged.

    Words are rebuilt from raw chars, pdftotext-style:
    - the BDRIS font draws Bengali vowel signs twice (zero-width
      combining glyph + spacing glyph at the same origin), so
      coincident duplicate glyphs are dropped ("গ্রাাম" fix);
    - punctuation never starts a word: ',', '।', '-', ':' attach to
      the word being built, or to the previous word when a text line
      begins with one (the generator emits a cell's trailing comma as
      the first glyph of the next line's run);
    - words split on explicit spaces or gaps wider than a font
      height (the generator also splits single words across runs
      with space-sized gaps and no space char: "সাব্বি" + "র");
    - lines sharing a baseline (within 2.5 pt) form one stream.
    """
    try:
        import pymupdf as fitz
    except ImportError:
        import fitz
    PUNCT = {',', '।', '-', ':'}
    pages = []
    with fitz.open(pdf) as doc:
        for page in doc:
            words = []
            data = page.get_text('rawdict')
            for block in data.get('blocks', []):
                if block.get('type') != 0:
                    continue
                lines = []
                for line in block.get('lines', []):
                    chars = []
                    for span in line.get('spans', []):
                        chars.extend(span.get('chars', []))
                    if chars:
                        lines.append((line['bbox'][1], line['bbox'][0], chars))
                lines.sort(key=lambda t: (t[0], t[1]))
                rows = []
                for y0, x0, chars in lines:
                    if rows and abs(y0 - rows[-1][0]) <= 2.5:
                        rows[-1][1].append((x0, chars))
                    else:
                        rows.append((y0, [(x0, chars)]))
                last_word = None  # index into words, for line-leading punct
                for _y0, row_lines in rows:
                    stream = []
                    for _x0, chars in sorted(row_lines):
                        stream.extend(chars)
                    cur = []
                    prev = None
                    prev_space = True  # stream starts as if after a space
                    def flush():
                        nonlocal last_word
                        if cur:
                            t = ''.join(c['c'] for c in cur).strip()
                            if t:
                                words.append([min(c['bbox'][0] for c in cur),
                                              min(c['bbox'][1] for c in cur), t])
                                last_word = len(words) - 1
                            cur.clear()
                    for ch in stream:
                        c = ch['c']
                        if c == ' ' or c == '\n':
                            flush()
                            prev = None
                            prev_space = True
                            continue
                        if c in PUNCT:
                            if cur:
                                cur.append(ch)
                            elif not prev_space and last_word is not None:
                                words[last_word][2] += c
                            elif not prev_space:
                                cur.append(ch)
                            else:
                                words.append([ch['bbox'][0], ch['bbox'][1], c])
                                last_word = len(words) - 1
                            prev = ch
                            prev_space = False
                            continue
                        dup = False
                        if (prev is not None and c == prev['c']
                                and abs(ch['origin'][0] - prev['origin'][0]) <= 0.6
                                and abs(ch['origin'][1] - prev['origin'][1]) <= 0.6):
                            dup = True  # adjacent identical glyph at same origin
                        elif ch['bbox'][2] - ch['bbox'][0] > 0.05:
                            for pc in cur[-4:]:
                                if (pc['c'] == c
                                        and pc['bbox'][2] - pc['bbox'][0] <= 0.05
                                        and abs(ch['origin'][1] - pc['origin'][1]) <= 0.6
                                        and abs(ch['origin'][0] - pc['origin'][0]) <= 2.5):
                                    dup = True  # spacing twin of a zero-width glyph
                                    break
                        if dup:
                            continue  # duplicate glyph: zero-width + spacing pair
                        prev_space = False
                        if prev is not None:
                            gap = ch['bbox'][0] - prev['bbox'][2]
                            size = max(ch['bbox'][3] - ch['bbox'][1], 1.0)
                            if gap > 1.1 * size:
                                flush()
                        cur.append(ch)
                        prev = ch
                    flush()
            pages.append([tuple(w) for w in words])
    return pages


def col_of(x):
    for name, limit in COLS:
        if x < limit:
            return name
    return 'certificate_date'


def join_cell(tokens):
    out = ''
    for t in tokens:
        if not out:
            out = t
        elif t in (',', '-', '।'):
            out += t
        else:
            out += ' ' + t
    for p in (',', '-', '।'):
        out = re.sub(rf'\s+{re.escape(p)}', p, out)
    return out.strip()


def clean_date(s):
    s = re.sub(r'\s+', '', s)
    if not s:
        return None, None
    m = RE_DATE.match(s)
    d = s.translate(BN2EN)
    if not m:
        return s, None
    dd, mm, yy = d.split('/')
    if len(yy) == 2:
        yy = '20' + yy
    iso = f'{yy}-{mm.zfill(2)}-{dd.zfill(2)}'
    if not re.match(r'^\d{4}-\d{2}-\d{2}$', iso):
        iso = None
    return s, iso


def parse_pages(pages):
    meta = {}
    records = []
    for pi, words in enumerate(pages):
        if not words:
            continue
        text = ' '.join(t for _, _, t in words)
        if pi == 0 or pi == 2 or not meta:
            b = RE_BOOK.search(text)
            if b and 'book_bn' not in meta:
                meta['book_bn'] = b.group(1)
                meta['book'] = int(b.group(1).translate(BN2EN))
            u = RE_URL.search(' '.join(t for _, _, t in words))
            if u:
                meta.setdefault('record_id', int(u.group(1)))
            pg = RE_PAGELBL.search(text)
            if pg and 'book_page_label' not in meta:
                meta['book_page_label'] = int(pg.group(1).translate(BN2EN))
        clusters = []
        for x, y, t in sorted(words, key=lambda w: w[1]):
            if clusters and y - clusters[-1][2] <= 11:
                clusters[-1][1].append((x, y, t))
                clusters[-1][2] = y
            else:
                clusters.append([y, [(x, y, t)], y])
        ri = 0
        for ay, toks, _ in clusters:
            cells = defaultdict(list)
            for x, y, t in sorted(toks, key=lambda w: (round(w[1] / 1.5), w[0])):
                cells[col_of(x)].append(t)
            reg_no = ''.join(cells.get('reg_no', []))
            if not RE_REGNO.match(reg_no.translate(BN2EN)):
                continue
            ri += 1
            rec = {'page': pi + 1, 'row': ri}
            for name, _ in COLS:
                if name in ('reg_no',):
                    continue
                v = join_cell(cells.get(name, []))
                if name in DATE_FIELDS:
                    raw, iso = clean_date(v)
                    rec[name] = raw
                    rec[name + '_iso'] = iso
                else:
                    rec[name] = v or None
            rec['reg_no'] = reg_no
            rec['reg_no_en'] = reg_no.translate(BN2EN)
            records.append(rec)
    return meta, records


def extract_pdf(pdf):
    pages = extract_words(pdf)
    meta, records = parse_pages(pages)
    meta.setdefault('union', 'বালুয়া ইউনিয়ন পরিষদ')
    meta['office_id'] = 3459
    genders = defaultdict(int)
    for r in records:
        if r.get('gender'):
            genders[r['gender']] += 1
    return {
        'file': Path(pdf).name,
        'pages': len(pages),
        'meta': meta,
        'records': records,
        'stats': {
            'records': len(records),
            'male': genders.get('MALE', 0),
            'female': genders.get('FEMALE', 0),
            'first_reg_no': records[0]['reg_no'] if records else None,
            'last_reg_no': records[-1]['reg_no'] if records else None,
        },
    }


def collect_jobs(paths, outdir):
    jobs = []
    seen = set()
    used = set()

    def unique(out):
        if out not in used:
            used.add(out)
            return out
        i = 2
        while True:
            cand = out.with_name(f'{out.stem}-{i}{out.suffix}')
            if cand not in used:
                used.add(cand)
                return cand
            i += 1

    for raw in paths:
        p = Path(raw).expanduser()
        if p.is_file():
            if p.suffix.lower() != '.pdf':
                print(f'skip (not a PDF): {p}', file=sys.stderr)
                continue
            base = (Path(outdir).expanduser() if outdir else Path.cwd() / 'json').resolve()
            key = p.resolve()
            if key in seen:
                continue
            seen.add(key)
            jobs.append((p.absolute(), base, unique(base / (p.stem + '.json'))))
        elif p.is_dir():
            root = p.resolve()
            base = (Path(outdir).expanduser() if outdir else root / 'json').resolve()
            pdfs = []
            for f in sorted(root.rglob('*')):
                if not (f.is_file() and f.suffix.lower() == '.pdf'):
                    continue
                if base != root and base in f.parents:
                    continue
                pdfs.append(f)
            if not pdfs:
                print(f'no PDFs found in: {p}', file=sys.stderr)
            for f in pdfs:
                key = f.resolve()
                if key in seen:
                    continue
                seen.add(key)
                out = (base / f.relative_to(root)).with_suffix('.json')
                jobs.append((f, base, unique(out)))
        else:
            print(f'not found: {p}', file=sys.stderr)
    return jobs


def main():
    ap = argparse.ArgumentParser(
        prog='birthlist',
        description='Convert BDRIS birth-registration book PDFs to JSON. Directories are searched recursively.')
    ap.add_argument('paths', nargs='*', help='PDF files or directories (default: .)')
    ap.add_argument('-o', '--outdir', help='output directory (default: <dir>/json for directories, ./json for files)')
    ap.add_argument('--combined', action='store_true', help='also write all_records.json in each output root')
    ap.add_argument('--skip-existing', action='store_true', help='do not overwrite existing JSON files')
    ap.add_argument('-q', '--quiet', action='store_true')
    args = ap.parse_args()
    jobs = collect_jobs(args.paths or ['.'], args.outdir)
    if not jobs:
        print('nothing to convert', file=sys.stderr)
        return 2
    results = []
    failed = []
    converted = 0
    skipped = 0
    t0 = time.time()
    total = len(jobs)
    for i, (pdf, base, out) in enumerate(jobs, 1):
        if args.skip_existing and out.exists():
            try:
                d = json.load(open(out))
            except Exception as e:
                failed.append((str(pdf), f'unreadable existing JSON: {e}'))
                print(f'[{i}/{total}] FAIL {pdf}: unreadable existing JSON: {e}', file=sys.stderr)
                continue
            results.append((base, d))
            skipped += 1
            if not args.quiet:
                print(f'[{i}/{total}] skip existing: {out} ({d.get("stats", {}).get("records", 0)} records)')
            continue
        try:
            d = extract_pdf(str(pdf))
            d['source_path'] = str(pdf)
            out.parent.mkdir(parents=True, exist_ok=True)
            json.dump(d, open(out, 'w'), ensure_ascii=False, indent=1)
        except Exception as e:
            failed.append((str(pdf), str(e)))
            print(f'[{i}/{total}] FAIL {pdf}: {e}', file=sys.stderr)
            continue
        results.append((base, d))
        converted += 1
        if not args.quiet:
            st = d['stats']
            warn = '' if st['records'] else '  WARN: no records parsed'
            print(f'[{i}/{total}] {Path(pdf).name} -> {out} ({st["records"]} records, M {st["male"]} / F {st["female"]}){warn}')
    groups = defaultdict(list)
    for base, d in results:
        groups[base].append(d)
    for base, items in groups.items():
        base.mkdir(parents=True, exist_ok=True)
        manifest = {
            'generated_at': time.strftime('%Y-%m-%d %H:%M:%S'),
            'base': str(base),
            'pdfs': [{
                'file': d.get('file'),
                'source': d.get('source_path'),
                'pages': d.get('pages'),
                'meta': d.get('meta'),
                'stats': d.get('stats'),
            } for d in items],
            'totals': {
                'pdfs': len(items),
                'pages': sum(d.get('pages', 0) for d in items),
                'records': sum(d.get('stats', {}).get('records', 0) for d in items),
                'male': sum(d.get('stats', {}).get('male', 0) for d in items),
                'female': sum(d.get('stats', {}).get('female', 0) for d in items),
            },
        }
        json.dump(manifest, open(base / '_manifest.json', 'w'), ensure_ascii=False, indent=1)
        if args.combined:
            recs = []
            for d in items:
                for r in d.get('records', []):
                    rr = {'source_file': d.get('file'), 'source_path': d.get('source_path')}
                    rr.update(r)
                    recs.append(rr)
            json.dump(recs, open(base / 'all_records.json', 'w'), ensure_ascii=False, separators=(',', ':'))
    elapsed = time.time() - t0
    if failed:
        print(f'failed {len(failed)} of {total}:', file=sys.stderr)
        for f, e in failed:
            print(f'  {f}: {e}', file=sys.stderr)
    summary = f'{converted} converted'
    if skipped:
        summary += f', {skipped} skipped'
    print(f'done: {summary}, {len(failed)} failed in {elapsed:.1f}s')
    return 1 if failed else 0


if __name__ == '__main__':
    raise SystemExit(main())
