#!/usr/bin/env python3
"""Voter search — build the flat search model from json/ into find/data/parts."""
import glob
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
JSON_DIR = os.path.join(ROOT, 'json')
OUT_DIR = os.path.join(ROOT, 'find', 'data')
PARTS_DIR = os.path.join(OUT_DIR, 'parts')
PART_LIMIT = 8 * 1024 * 1024

BN = str.maketrans('0123456789', '০১২৩৪৫৬৭৮৯')
BN_REV = str.maketrans('০১২৩৪৫৬৭৮৯', '0123456789')


def bn(value):
    return str(value).translate(BN)


def nid_of(dob, voter_no_digits):
    match = re.fullmatch(r'(\d{1,2})/(\d{1,2})/(\d{4})', str(dob or '').translate(BN_REV).strip())
    tail = str(voter_no_digits or '')[-6:]
    if not match or len(tail) != 6:
        return ''
    return match.group(3) + '1019510' + tail


def load():
    files = sorted(glob.glob(os.path.join(JSON_DIR, '*.json')))
    if not files:
        sys.exit('no json files found in ' + JSON_DIR)
    return files


def flatten(files):
    records = []
    sources = []
    for path in files:
        with open(path, encoding='utf-8') as fh:
            doc = json.load(fh)
        meta = doc.get('meta') or {}
        name = os.path.basename(path)
        gender = (meta.get('gender') or '').lower()
        gender_bn = meta.get('gender_bn') or ('পুরুষ' if gender == 'male' else 'মহিলা')
        source = {
            'file': name,
            'records': 0,
            'male': 0,
            'female': 0,
            'pages': int(doc.get('pages') or 0),
            'meta': meta,
        }
        for row in doc.get('records') or []:
            if not isinstance(row, dict) or not row.get('name'):
                continue
            rec = {
                'name': row.get('name', ''),
                'voter_no': row.get('voter_no', ''),
                'voter_no_en': row.get('voter_no_digits', ''),
                'nid': nid_of(row.get('dob', ''), row.get('voter_no_digits', '')),
                'father': row.get('father', ''),
                'mother': row.get('mother', ''),
                'occupation': row.get('occupation', ''),
                'dob': row.get('dob', ''),
                'address': row.get('address', ''),
                'gender': gender.upper(),
                'gender_bn': gender_bn,
                'serial': int(row.get('serial') or 0),
                'serial_bn': row.get('serial_bn') or bn(row.get('serial') or ''),
                'page': int(row.get('page') or 0),
                'column': int(row.get('column') or 0),
                'status': row.get('status', ''),
                'photo': row.get('photo', ''),
                'ward': meta.get('ward_no', ''),
                'area': meta.get('area_name', ''),
                'area_no': meta.get('area_no', ''),
                'area_code': meta.get('area_code', ''),
                'union': meta.get('union', ''),
                'upazila': meta.get('upazila', ''),
                'district': meta.get('district', ''),
                'publish_date': meta.get('publish_date', ''),
                'source_file': name,
            }
            records.append(rec)
            source['records'] += 1
            if gender == 'male':
                source['male'] += 1
            elif gender == 'female':
                source['female'] += 1
        sources.append(source)
    return records, sources


def write_parts(records):
    os.makedirs(PARTS_DIR, exist_ok=True)
    for old in glob.glob(os.path.join(PARTS_DIR, 'all_records_part_*.json')):
        os.unlink(old)
    parts = []
    chunk = []
    size = 0
    index = 1

    def flush():
        nonlocal chunk, size, index
        if not chunk:
            return
        target = os.path.join(PARTS_DIR, 'all_records_part_%03d.json' % index)
        with open(target, 'w', encoding='utf-8') as fh:
            json.dump(chunk, fh, ensure_ascii=False, separators=(',', ':'))
        parts.append({'file': os.path.basename(target), 'records': len(chunk), 'bytes': os.path.getsize(target)})
        index += 1
        chunk = []
        size = 0

    for rec in records:
        blob = json.dumps(rec, ensure_ascii=False, separators=(',', ':'))
        if chunk and size + len(blob.encode('utf-8')) > PART_LIMIT:
            flush()
        chunk.append(rec)
        size += len(blob.encode('utf-8')) + 1
    flush()
    return parts


def main():
    files = load()
    records, sources = flatten(files)
    parts = write_parts(records)
    manifest = {
        'generated_at': __import__('datetime').datetime.now().strftime('%Y-%m-%d %H:%M:%S'),
        'base': JSON_DIR,
        'totals': {
            'files': len(sources),
            'records': len(records),
            'male': sum(1 for r in records if r['gender'] == 'MALE'),
            'female': sum(1 for r in records if r['gender'] == 'FEMALE'),
            'pages': sum(s['pages'] for s in sources),
            'areas': len({r['area_code'] for r in records if r['area_code']}),
            'wards': len({(r['ward'], r['area_code']) for r in records}),
        },
        'parts': parts,
        'sources': sources,
    }
    os.makedirs(OUT_DIR, exist_ok=True)
    with open(os.path.join(OUT_DIR, '_manifest.json'), 'w', encoding='utf-8') as fh:
        json.dump(manifest, fh, ensure_ascii=False, indent=1)
    total_bytes = sum(p['bytes'] for p in parts)
    print('records: %d' % len(records))
    print('parts: %d (%.1f MB)' % (len(parts), total_bytes / 1048576))


if __name__ == '__main__':
    main()
