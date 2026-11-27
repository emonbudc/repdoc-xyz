#!/usr/bin/env python3
import argparse
import json
import os
import re

import sys
import time
from collections import defaultdict
from pathlib import Path

try:
    from pypdf import PdfReader
    from pypdf.generic import ContentStream, TextStringObject, ByteStringObject
except ImportError:
    raise SystemExit('voterlist requires pypdf: pip install pypdf')

GM = {0: '�', 1: '�', 2: '\r', 3: ' ', 4: '!', 5: '"', 6: '#', 7: '$', 8: '%', 9: '&', 10: "'", 11: '(', 12: ')', 13: '*', 14: '+', 15: ',', 16: '-', 17: '.', 18: '/', 19: ':', 20: ';', 21: '<', 22: '=', 23: '>', 24: '?', 25: '।', 26: '॥', 27: 'ঁ', 28: 'ং', 29: 'ঃ', 30: 'অ', 31: 'আ', 32: 'ই', 33: 'ঈ', 34: 'উ', 35: 'ঊ', 36: 'ঋ', 37: 'ঌ', 38: 'এ', 39: 'ঐ', 40: 'ও', 41: 'ঔ', 42: 'ক', 43: 'খ', 44: 'গ', 45: 'ঘ', 46: 'ঙ', 47: 'চ', 48: 'ছ', 49: 'জ', 50: 'ঝ', 51: 'ঞ', 52: 'ট', 53: 'ঠ', 54: 'ড', 55: 'ঢ', 56: 'ণ', 57: 'ত', 58: 'থ', 59: 'দ', 60: 'ধ', 61: 'ন', 62: 'প', 63: 'ফ', 64: 'ব', 65: 'ভ', 66: 'ম', 67: 'য', 68: 'র', 69: 'ল', 70: 'শ', 71: 'ষ', 72: 'স', 73: 'হ', 74: '়', 75: 'া', 76: 'ি', 77: 'ী', 78: 'ু', 79: 'ূ', 80: 'ৃ', 81: 'ৄ', 82: 'ে', 83: 'ৈ', 84: 'ো', 85: 'ৌ', 86: '্', 87: 'ৎ', 88: 'ৗ', 89: 'ড়', 90: 'ঢ়', 91: 'য়', 92: 'ৠ', 93: 'ৡ', 94: 'ৢ', 95: 'ৣ', 96: '০', 97: '১', 98: '২', 99: '৩', 100: '৪', 101: '৫', 102: '৬', 103: '৭', 104: '৮', 105: '৯', 106: 'ৰ', 107: 'ৱ', 108: '৲', 109: '৳', 110: '৴', 111: '৵', 112: '৶', 113: '৷', 114: '৸', 115: '৹', 116: '৺', 117: 'ৼ', 118: '\u200c', 119: '\u200d', 120: '◌', 121: 'ক্', 122: 'খ্', 123: 'গ্', 124: 'ঘ্', 125: 'ঙ্', 126: 'চ্', 127: 'ছ্', 128: 'জ্', 129: 'ঝ্', 130: 'ঞ্', 131: 'ট্', 132: 'ঠ্', 133: 'ড্', 134: 'ঢ্', 135: 'ণ্', 136: 'ৎ', 137: 'থ্', 138: 'দ্', 139: 'ধ্', 140: 'ন্', 141: 'প্', 142: 'ফ্', 143: 'ব্', 144: 'ভ্', 145: 'ম্', 146: 'য্', 147: 'র্', 148: 'ল্', 149: 'শ্', 150: 'ষ্', 151: 'স্', 152: 'হ্', 153: 'ড়্', 154: 'ঢ়্', 155: 'য়্', 156: 'ৱ্', 157: 'ৰ্', 158: 'গ্', 159: 'জ্', 160: 'ণ্', 161: 'ত্', 162: 'ন্', 163: 'প্', 164: 'ম্', 165: 'ল্', 166: 'শ্', 167: 'ষ্', 168: 'স্', 169: 'ক়', 170: 'খ়', 171: 'গ়', 172: 'ঘ়', 173: 'ঙ়', 174: 'চ়', 175: 'ছ়', 176: 'জ়', 177: 'ঝ়', 178: 'ঞ়', 179: 'ট়', 180: 'ঠ়', 181: 'ড়', 182: 'ঢ়', 183: 'ণ়', 184: 'ত়', 185: 'থ়', 186: 'দ়', 187: 'ধ়', 188: 'ন়', 189: 'প়', 190: 'ফ়', 191: 'ব়', 192: 'ভ়', 193: 'ম়', 194: 'য়', 195: 'র়', 196: 'ল়', 197: 'শ়', 198: 'ষ়', 199: 'স়', 200: 'হ়', 201: 'ৱ়', 202: 'ৰ়', 203: '্য', 204: '্র', 205: '্ব', 206: 'র্', 207: 'ে', 208: 'ৈ', 209: 'ক্ক', 210: 'ক্ট', 211: 'ক্ম', 212: 'ক্স', 213: 'ক্ন', 214: 'ক্ল', 215: 'ক্ত', 216: 'ক্র', 217: 'ক্ষ', 218: 'ক্ষ্ম', 219: 'ক্ষ্ণ', 220: 'ক্ট্র', 221: 'ক্ব', 222: 'খ্র', 223: 'গ্গ', 224: 'গ্ধ', 225: 'গ্ন', 226: 'গ্ম', 227: 'গ্ল', 228: 'গ্ব', 229: 'গ্র', 230: 'ঘ্ন', 231: 'ঘ্র', 232: 'ঙ্ক', 233: 'ঙ্খ', 234: 'ঙ্গ', 235: 'ঙ্ঘ', 236: 'ঙ্ম', 237: 'ঙ্ক্ষ', 238: 'চ্চ', 239: 'চ্ছ', 240: 'চ্ঞ', 241: 'ছ্র', 242: 'ছ্ব', 243: 'চ্ছ্র', 244: 'চ্ছ্ব', 245: 'জ্জ', 246: 'জ্র', 247: 'জ্ঝ', 248: 'জ্ঞ', 249: 'জ্জ্ব', 250: 'জ্ব', 251: 'ঞ্চ', 252: 'ঞ্ছ', 253: 'ঞ্জ', 254: 'ঞ্ঝ', 255: 'ট্ট', 256: 'ট্র', 257: 'ঠ্র', 258: 'ড্ড', 259: 'ড্র', 260: 'ড়্গ', 261: 'ণ্ট', 262: 'ণ্ঠ', 263: 'ণ্ড', 264: 'ণ্ঢ', 265: 'ণ্ণ', 266: 'ণ্ম', 267: 'ণ্ব', 268: 'ণ্র', 269: 'ণ্ড্র', 270: 'ত্ব', 271: 'ত্ম', 272: 'ত্ন', 273: 'ত্থ', 274: 'ত্ত্ব', 275: 'ত্ত', 276: 'ত্র', 277: 'থ্র', 278: 'থ্ব', 279: 'দ্দ', 280: 'দ্ভ', 281: 'দ্র', 282: 'দ্ম', 283: 'দ্ব', 284: 'দ্ধ', 285: 'দ্ধ্ব', 286: 'দ্দ্ব', 287: 'ধ্র', 288: 'ধ্ব', 289: 'ধ্ন', 290: 'ন্ত', 291: 'ন্থ', 292: 'ন্দ', 293: 'ন্ম', 294: 'ন্ধ', 295: 'ন্দ্র', 296: 'ন্ন', 297: 'ন্স', 298: 'ন্ব', 299: 'ন্ত্ব', 300: 'ন্ধ্র', 301: 'ন্দ্ব', 302: 'ন্ত্র', 303: 'ন্য', 304: 'প্ত', 305: 'প্ল', 306: 'প্প', 307: 'প্ন', 308: 'প্র', 309: 'প্ট', 310: 'প্স', 311: 'ফ্র', 312: 'ফ্ল', 313: 'ব্জ', 314: 'ব্দ', 315: 'ব্ধ', 316: 'ব্ব', 317: 'ব্র', 318: 'ব্ল', 319: 'ব্দ্র', 320: 'ভ্র', 321: 'ম্ন', 322: 'ম্প', 323: 'ম্ফ', 324: 'ম্ব', 325: 'ম্ভ', 326: 'ম্র', 327: 'ম্ম', 328: 'ম্ল', 329: 'ম্প্র', 330: 'ম্ভ্র', 331: 'ল্ট', 332: 'ল্ল', 333: 'ল্ক', 334: 'ল্গ', 335: 'ল্ড', 336: 'ল্প', 337: 'ল্ফ', 338: 'ল্ম', 339: 'ল্ব', 340: 'শ্চ', 341: 'শ্ছ', 342: 'শ্ন', 343: 'শ্ম', 344: 'শ্র', 345: 'শ্য', 346: 'শ্ল', 347: 'শ্ব', 348: 'ষ্ক', 349: 'ষ্ণ', 350: 'ষ্ট', 351: 'ষ্ঠ', 352: 'ষ্ম', 353: 'ষ্প', 354: 'ষ্ট্র', 355: 'ষ্য', 356: 'ষ্ক্র', 357: 'ষ্ফ', 358: 'স্ক', 359: 'স্খ', 360: 'স্ট', 361: 'স্ত', 362: 'স্থ', 363: 'স্ন', 364: 'স্প', 365: 'স্ফ', 366: 'স্ব', 367: 'স্ম', 368: 'স্র', 369: 'স্ত্র', 370: 'স্ক্র', 371: 'স্য', 372: 'স্ট্র', 373: 'স্ল', 374: 'হ্ন', 375: 'হ্র', 376: 'হ্ম', 377: 'হ্ল', 378: 'হ্ব', 379: 'হ্ণ', 380: 'হ্য', 381: 'গু', 382: 'ন্তু', 383: 'নু', 384: 'সু', 385: 'রু', 386: 'রূ', 387: 'দু', 388: 'শু', 389: 'হৃ', 390: 'হু', 391: 'গ্রু', 392: 'গ্রূ', 393: 'ব্রু', 394: 'ভ্রু', 395: 'ভ্রূ', 396: 'শ্রু', 397: 'শ্রূ', 398: 'স্তু', 399: 'ন্দু', 400: 'ত্রু', 401: 'থ্রু', 402: 'দ্রু', 403: 'দ্রূ', 404: 'ধ্রু', 405: 'ধ্রূ', 406: '�', 407: 'চ্ন', 408: 'ট্ম', 409: 'ট্ব', 410: 'ড্ম', 411: 'ভ্ল', 412: 'ম্ত', 413: 'ম্থ', 414: 'ম্দ', 415: 'ল্ত', 416: 'ল্ত্ত', 417: 'ল্ধ', 418: 'শ্ত', 419: 'কু', 420: 'কূ', 421: '½', 422: '⅓', 423: '⅔', 424: '¼', 425: '¾'}

HAS = '\u09cd'
SENT = '\x01'
REPH_GID = 206
PRE = '\u09bf\u09c7\u09c8'
CONS = set('\u0995\u0996\u0997\u0998\u0999\u099a\u099b\u099c\u099d\u099e'
           '\u099f\u09a0\u09a1\u09a2\u09a3\u09a4\u09a5\u09a6\u09a7\u09a8'
           '\u09aa\u09ab\u09ac\u09ad\u09ae\u09af\u09b0\u09b2\u09b6\u09b7'
           '\u09b8\u09b9\u09dc\u09dd\u09df\u09ce')
BN = '০১২৩৪৫৬৭৮৯'
BN2EN = str.maketrans(BN, '0123456789')
ANCHORS = [70.3, 306.9, 543.5]
RE_SERIAL = re.compile(r'^([০-৯]+)\.\s*নাম:\s*(.*)$')
RE_SERIAL_ONLY = re.compile(r'^([০-৯]+)\.\s*$')
RE_VOTER = re.compile(r'^ভোটার\s*নং:\s*(.*)$')
RE_FATHER = re.compile(r'^পিতা:\s*(.*)$')
RE_MOTHER = re.compile(r'^মাতা:\s*(.*)$')
RE_OCC = re.compile(r'^পেশা:\s*(.*?)(?:,\s*জন্ম\s*তারিখ:\s*(.*))?$')
RE_ADDR = re.compile(r'^ঠিকানা:\s*(.*)$')
RE_META = re.compile(r'^([^:]+?)\s*:\s*(.*)$')
LABELS = {
    'অঞ্চল': 'region', 'জেলা': 'district', 'উপজেলা/থানা': 'upazila', 'উপজেলা': 'upazila',
    'ইউনিয়ন': 'union', 'ডাকঘর': 'post_office', 'ভোটার এলাকার কোড': 'area_code',
    'ভোটার এলাকার নাম': 'area_name', 'ভোটার এলাকার নম্বর': 'area_no', 'পোষ্টকোড': 'postcode',
    'ওয়ার্ড নম্বর (ইউনিয়ন পরিষদের জন্য)': 'ward_no', 'সর্বমোট ভোটার সংখ্যা': 'total_voters',
    'মোট পুরুষ ভোটার সংখ্যা': 'male_voters', 'মোট মহিলা ভোটার সংখ্যা': 'female_voters',
    'প্রকাশের তারিখ': 'publish_date', 'ভোটার তালিকা প্রকাশের তারিখ': 'publish_date',
    'সিটি কর্পোরেশন/ পৌরসভা': 'city_corp_or_pourasabha',
    'ইউনিয়ন/ওয়ার্ড/ক্যাঃ বোঃ': 'union_ward_cantonment',
    'ইউনিয়ন/ পৌর ওয়ার্ড/': 'union_ward',
}
TITLES = ('ফরম-১', 'ছবি ছাড়া', 'চূড়ান্ত ভোটার তালিকা', 'পুরুষ', 'মহিলা', 'বাংলাদেশ নির্বাচন কমিশন')


def clean(s):
    s = (s or '').replace('\u00a0', ' ')
    return re.sub(r'[ \t]+', ' ', s).strip()


def is_cons(ch):
    return ch in CONS


def cids_of(it):
    if isinstance(it, TextStringObject):
        b = it.original_bytes
    elif isinstance(it, ByteStringObject):
        b = bytes(it)
    elif isinstance(it, (bytes, bytearray)):
        b = bytes(it)
    else:
        return []
    return [(b[i] << 8) | b[i + 1] for i in range(0, len(b) - 1, 2)]


def _cluster_start(out):
    i = len(out) - 1
    while i >= 0:
        if not is_cons(out[i]):
            break
        if i >= 2 and out[i - 1] == HAS and is_cons(out[i - 2]):
            i -= 2
        else:
            break
    return i


def reorder(s):
    out = []
    for ch in s:
        if ch == SENT:
            start = _cluster_start(out)
            if start < 0:
                start = len(out)
            out[start:start] = ['\u09b0', HAS]
        else:
            out.append(ch)
    s = ''.join(out)
    res = []
    while s:
        ch = s[0]
        if ch in PRE and len(s) > 1 and is_cons(s[1]):
            k = 1
            while k + 2 < len(s) and s[k + 1] == HAS and is_cons(s[k + 2]):
                k += 2
            base = s[1:k + 1]
            rest = s[k + 1:]
            if ch == '\u09c7' and rest[:1] == '\u09be':
                res.append(base + '\u09cb'); s = rest[1:]; continue
            if ch == '\u09c7' and rest[:1] == '\u09d7':
                res.append(base + '\u09cc'); s = rest[1:]; continue
            res.append(base + ch); s = rest; continue
        res.append(ch); s = s[1:]
    return ''.join(res)


def decode_cids(cids):
    return reorder(''.join(SENT if c == REPH_GID else GM.get(c, '\ufffd') for c in cids))


def page_positioned(pdf, pageno):
    r = PdfReader(pdf)
    p = r.pages[pageno]
    ops = ContentStream(p.get_contents(), r)
    tm = [1, 0, 0, 1, 0, 0]
    tlm = tm[:]
    leading = 0.0
    rows = []
    for operands, op in ops.operations:
        op = op.decode() if isinstance(op, bytes) else op
        if op == 'BT':
            tm = [1, 0, 0, 1, 0, 0]; tlm = tm[:]
        elif op == 'Tm':
            tm = [float(v) for v in operands]; tlm = tm[:]
        elif op == 'Td':
            tx, ty = float(operands[0]), float(operands[1])
            tlm = [tlm[0], tlm[1], tlm[2], tlm[3],
                   tlm[4] + tx * tlm[0] + ty * tlm[2],
                   tlm[5] + tx * tlm[1] + ty * tlm[3]]
            tm = tlm[:]
        elif op == 'TD':
            tx, ty = float(operands[0]), float(operands[1]); leading = -ty
            tlm = [tlm[0], tlm[1], tlm[2], tlm[3],
                   tlm[4] + tx * tlm[0] + ty * tlm[2],
                   tlm[5] + tx * tlm[1] + ty * tlm[3]]
            tm = tlm[:]
        elif op == 'TL':
            leading = float(operands[0])
        elif op == 'T*':
            tlm = [tlm[0], tlm[1], tlm[2], tlm[3],
                   tlm[4] - leading * tlm[2], tlm[5] - leading * tlm[3]]
            tm = tlm[:]
        elif op in ('Tj', 'TJ', "'", '"'):
            if op in ("'", '"'):
                tlm = [tlm[0], tlm[1], tlm[2], tlm[3],
                       tlm[4] - leading * tlm[2], tlm[5] - leading * tlm[3]]
                tm = tlm[:]
            arr = operands[0] if op == 'TJ' else [operands[0]]
            cids = []
            for it in arr:
                cids += cids_of(it)
            if cids:
                rows.append((round(tm[4], 1), round(tm[5], 1), decode_cids(cids)))
    return rows


def parse_meta(pdf):
    meta = {}
    for pg in (0, 2):
        try:
            rows = page_positioned(pdf, pg)
        except Exception:
            continue
        byy = {}
        for x, y, t in rows:
            t = clean(t)
            if t:
                byy.setdefault(round(y, 1), []).append((x, t))
        for y in sorted(byy, reverse=True):
            pending = None
            for x, t in sorted(byy[y]):
                if t in TITLES:
                    continue
                m = RE_META.match(t)
                if m:
                    label = clean(m.group(1)); val = clean(m.group(2))
                    key = LABELS.get(label)
                    if key:
                        if val:
                            meta.setdefault(key, val)
                        else:
                            pending = (key, x)
                    continue
                key = LABELS.get(t)
                if key:
                    pending = (key, x); continue
                if pending and x > pending[1]:
                    meta.setdefault(pending[0], t); pending = None
    return meta


def extract_pdf(pdf):
    total = len(PdfReader(pdf).pages)
    meta = parse_meta(pdf)
    records = []
    cancelled = []
    for pg in range(1, total):
        rows = page_positioned(pdf, pg)
        if not rows:
            continue
        cols = {0: [], 1: [], 2: []}
        for x, y, t in rows:
            t = clean(t)
            if not t:
                continue
            if (RE_SERIAL.match(t) or RE_SERIAL_ONLY.match(t) or RE_VOTER.match(t)
                    or RE_FATHER.match(t) or RE_MOTHER.match(t) or RE_OCC.match(t)
                    or RE_ADDR.match(t)):
                ci = min(range(3), key=lambda i: abs(x - ANCHORS[i]))
                cols[ci].append((y, x, t))
        for ci in range(3):
            cur = None
            for y, x, t in sorted(cols[ci], key=lambda z: (-z[0], z[1])):
                m = RE_SERIAL.match(t)
                if m:
                    if cur:
                        records.append(cur)
                    sn = m.group(1)
                    cur = {'serial': int(sn.translate(BN2EN)), 'serial_bn': sn, 'name': clean(m.group(2)),
                           'voter_no': None, 'voter_no_digits': None, 'father': None, 'mother': None,
                           'occupation': None, 'dob': None, 'address': None,
                           'page': pg + 1, 'column': ci + 1, 'status': 'ok'}
                    continue
                mo = RE_SERIAL_ONLY.match(t)
                if mo:
                    if cur:
                        records.append(cur); cur = None
                    sn = mo.group(1)
                    records.append({'serial': int(sn.translate(BN2EN)), 'serial_bn': sn, 'name': None,
                                    'voter_no': None, 'voter_no_digits': None, 'father': None, 'mother': None,
                                    'occupation': None, 'dob': None, 'address': None,
                                    'page': pg + 1, 'column': ci + 1, 'status': 'cancelled'})
                    cancelled.append(int(sn.translate(BN2EN)))
                    continue
                if cur is None:
                    continue
                m = RE_VOTER.match(t)
                if m:
                    v = clean(m.group(1)); cur['voter_no'] = v
                    cur['voter_no_digits'] = v.translate(BN2EN) if all(ch in BN + '-' for ch in v) else None
                    continue
                m = RE_FATHER.match(t)
                if m:
                    cur['father'] = clean(m.group(1)); continue
                m = RE_MOTHER.match(t)
                if m:
                    cur['mother'] = clean(m.group(1)); continue
                m = RE_OCC.match(t)
                if m:
                    cur['occupation'] = clean(m.group(1))
                    cur['dob'] = clean(m.group(2)) if m.group(2) else None
                    continue
                m = RE_ADDR.match(t)
                if m:
                    cur['address'] = clean(m.group(1)); continue
            if cur:
                records.append(cur)
    records.sort(key=lambda r: r['serial'])
    serials = [r['serial'] for r in records]
    dups = sorted({s for s in serials if serials.count(s) > 1})
    have = set(serials)
    missing = [s for s in range(1, max(serials) + 1) if s not in have] if serials else []
    return {'file': os.path.basename(pdf), 'pages': total, 'meta': meta, 'records': records,
            'stats': {'records': len(records),
                      'active': sum(1 for r in records if r['status'] == 'ok'),
                      'first_serial': min(serials) if serials else None,
                      'last_serial': max(serials) if serials else None,
                      'cancelled': sorted(set(cancelled)), 'duplicates': dups,
                      'missing_serials': missing,
                      'incomplete': [r['serial'] for r in records if r['status'] != 'ok']}}


def bn_to_int(s):
    if not s:
        return None
    return int(s.translate(BN2EN))


def expected_active(meta, name):
    title = meta.get('title') or ''
    key = 'male_voters' if ('পুরুষ' in title or 'male' in name.lower()) else 'female_voters'
    return bn_to_int(meta.get(key))


def filename_active(name):
    m = re.search(r'_com_(\d+)_', name)
    return int(m.group(1)) if m else None


def make_entry(pdf, out, d):
    stats = d.get('stats') or {}
    records = d.get('records') or []
    active = stats.get('active')
    if active is None:
        active = sum(1 for r in records if r.get('status') == 'ok')
    cancelled = stats.get('cancelled')
    if cancelled is None:
        cancelled = sorted({r['serial'] for r in records if r.get('status') != 'ok'})
    exp = expected_active(d.get('meta') or {}, pdf.name)
    fn = filename_active(pdf.name)
    warnings = []
    if exp is not None and exp != active:
        warnings.append(f'active {active} != meta total {exp}')
    if fn is not None and fn != active:
        warnings.append(f'active {active} != filename total {fn}')
    if not records:
        warnings.append('no records parsed (not a voter list?)')
    return {'file': pdf.name, 'source': str(pdf), 'json': str(out),
            'records': stats.get('records', len(records)), 'active': active,
            'cancelled': cancelled, 'meta_total': exp, 'filename_total': fn,
            'warnings': warnings}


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
            base = (Path(outdir).expanduser() if outdir else root / 'json')
            base = base.resolve()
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
        prog='voterlist',
        description='Convert BUP voter-list PDFs to JSON. Directories are searched recursively.')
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
            d.setdefault('source_path', str(pdf))
            entry = make_entry(pdf, out, d)
            results.append((base, d, entry))
            skipped += 1
            if not args.quiet:
                print(f'[{i}/{total}] skip existing: {out} ({entry["records"]} records, {entry["active"]} active)')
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
        entry = make_entry(pdf, out, d)
        results.append((base, d, entry))
        converted += 1
        if not args.quiet:
            tail = '' if not entry['warnings'] else '  WARN: ' + '; '.join(entry['warnings'])
            print(f'[{i}/{total}] {pdf.name} -> {out} ({entry["records"]} records, {entry["active"]} active){tail}')
    groups = defaultdict(list)
    for base, d, entry in results:
        groups[base].append((d, entry))
    for base, items in groups.items():
        base.mkdir(parents=True, exist_ok=True)
        manifest = {'generated_at': time.strftime('%Y-%m-%d %H:%M:%S'), 'base': str(base),
                    'pdfs': [e for _, e in items],
                    'totals': {'pdfs': len(items),
                               'records': sum(e['records'] for _, e in items),
                               'active': sum(e['active'] for _, e in items),
                               'cancelled': sum(len(e['cancelled']) for _, e in items)}}
        json.dump(manifest, open(base / '_manifest.json', 'w'), ensure_ascii=False, indent=1)
        if args.combined:
            recs = []
            for d, entry in items:
                for r in d['records']:
                    rr = {'source_file': entry['file'], 'source_path': entry['source']}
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
