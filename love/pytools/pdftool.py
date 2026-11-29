#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
pdftool.py - Repdoc public Pdf Tools engine (Phase 1).

CLI contract (called by the PHP layer):
  python3 pdftool.py <tool> --out <outdir> [--options '<json-object>'] <input> [more inputs...]

On success: result file(s) are written into <outdir> and exactly one JSON
line is printed to stdout:
  {"ok": true, "outputs": ["name1", ...], "info": {...}}
On failure: {"ok": false, "error": "<short english message>"} and a
non-zero exit code. Nothing else is ever printed to stdout.

Compatibility: Python 3.6 + PyMuPDF 1.18 (the live host). Only long-stable
fitz APIs are used; where constants or methods moved between versions
(encryption constants, Document.update_image, insert_text opacity), the
code probes with getattr / try-except and falls back gracefully.
"""

import json
import math
import os
import sys
import warnings

warnings.filterwarnings("ignore")

import fitz  # PyMuPDF


class ToolError(Exception):
    """Expected, user-facing failure (bad spec, wrong password, ...)."""


# --------------------------------------------------------------------------
# small helpers
# --------------------------------------------------------------------------

def _basename(path):
    return os.path.basename(path)


def _enc_const(*names):
    """First existing fitz encryption constant, else 0 (PDF_ENCRYPT_NONE)."""
    for name in names:
        val = getattr(fitz, name, None)
        if val is not None:
            return val
    return 0


def _perm_const(name, fallback):
    val = getattr(fitz, name, None)
    return val if isinstance(val, int) else fallback


def _text_length(text, fontsize):
    """Width of `text` in the built-in Helvetica font at `fontsize`."""
    try:
        return fitz.Font(fontname="helv").text_length(text, fontsize=fontsize)
    except Exception:
        return fitz.get_text_length(text, fontname="helv", fontsize=fontsize)


def _rotation_matrix(degrees):
    """fitz.Matrix rotating by `degrees` (counterclockwise in fitz space)."""
    try:
        return fitz.Matrix(1, 0, 0, 1, 0, 0).prerotate(degrees)
    except Exception:
        rad = math.radians(degrees)
        c = math.cos(rad)
        s = math.sin(rad)
        return fitz.Matrix(c, s, -s, c, 0, 0)


# --------------------------------------------------------------------------
# page-spec parsing (1-based: "1-3,5,8-", "all"; ranges may be open-ended)
# --------------------------------------------------------------------------

def _expand_token(tok, total, spec):
    """Expand one token ('5', '2-4', '8-', '-3') to 0-based indices."""
    tok = tok.strip()
    if not tok:
        raise ToolError("invalid page spec: " + spec)
    if "-" in tok:
        a, _, b = tok.partition("-")
        a = a.strip()
        b = b.strip()
        if not a and not b:
            raise ToolError("invalid page spec: " + spec)
        try:
            start = int(a) if a else 1
            end = int(b) if b else total
        except ValueError:
            raise ToolError("invalid page spec: " + spec)
        if start < 1 or end < 1 or start > total or end > total:
            raise ToolError("page out of range: " + spec)
        if start <= end:
            return list(range(start - 1, end))
        return list(range(start - 1, end - 2, -1))
    try:
        n = int(tok)
    except ValueError:
        raise ToolError("invalid page spec: " + spec)
    if n < 1 or n > total:
        raise ToolError("page out of range: " + spec)
    return [n - 1]


def parse_pages(spec, total):
    """Parse a page spec into sorted unique 0-based indices."""
    if spec is None:
        raise ToolError("missing page spec")
    spec = str(spec).strip()
    if total <= 0:
        raise ToolError("document has no pages")
    if spec.lower() == "all":
        return list(range(total))
    if not spec:
        raise ToolError("invalid page spec: empty")
    pages = set()
    for tok in spec.split(","):
        for idx in _expand_token(tok, total, spec):
            pages.add(idx)
    if not pages:
        raise ToolError("invalid page spec: " + spec)
    return sorted(pages)


def parse_order(spec, total):
    """Parse an organize order: like parse_pages but keeps order/duplicates."""
    if spec is None or not str(spec).strip():
        raise ToolError("missing page order")
    spec = str(spec).strip()
    if total <= 0:
        raise ToolError("document has no pages")
    out = []
    for tok in spec.split(","):
        out.extend(_expand_token(tok, total, spec))
    if not out:
        raise ToolError("invalid page order: " + spec)
    return out


# --------------------------------------------------------------------------
# document open / save helpers
# --------------------------------------------------------------------------

def open_pdf(path):
    if not os.path.isfile(path):
        raise ToolError("input not found: " + _basename(path))
    try:
        return fitz.open(path)
    except Exception:
        raise ToolError("cannot open pdf: " + _basename(path))


def open_pdf_ready(path):
    """Open a PDF and unlock it with an empty password if possible."""
    doc = open_pdf(path)
    if doc.needs_pass:
        try:
            rc = doc.authenticate("")
        except Exception:
            rc = 0
        if not rc:
            doc.close()
            raise ToolError("password-protected input: " + _basename(path))
    return doc


def require_pages(doc):
    if doc.page_count == 0:
        raise ToolError("document has no pages")


def save_doc(doc, outdir, name, **kwargs):
    kwargs.setdefault("garbage", 3)
    kwargs.setdefault("deflate", True)
    doc.save(os.path.join(outdir, name), **kwargs)
    doc.close()
    return name


def doc_from_pages(src, indices):
    """New document holding the given pages of `src`, in order."""
    out = fitz.open()
    for idx in indices:
        out.insert_pdf(src, from_page=idx, to_page=idx)
    return out


# --------------------------------------------------------------------------
# tools: organize a document
# --------------------------------------------------------------------------

def tool_merge(inputs, opts, outdir):
    if len(inputs) < 2:
        raise ToolError("merge needs at least 2 files")
    out = fitz.open()
    total = 0
    for path in inputs:
        doc = open_pdf_ready(path)
        out.insert_pdf(doc)
        total += doc.page_count
        doc.close()
    if total == 0:
        out.close()
        raise ToolError("no pages to merge")
    name = save_doc(out, outdir, "merged.pdf")
    return [name], {"pages": total}


def tool_split(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    total = doc.page_count
    mode = str(opts.get("mode", "each")).lower()
    outputs = []
    if mode == "each":
        groups = [[i] for i in range(total)]
        prefix = "page"
    elif mode == "ranges":
        spec = opts.get("ranges")
        if not spec or not str(spec).strip():
            doc.close()
            raise ToolError("missing ranges")
        groups = []
        for tok in str(spec).split(","):
            groups.append(_expand_token(tok, total, str(spec)))
        prefix = "part"
    else:
        doc.close()
        raise ToolError("unknown split mode: " + mode)
    for num, idxs in enumerate(groups):
        part = doc_from_pages(doc, idxs)
        outputs.append(save_doc(part, outdir, "%s-%d.pdf" % (prefix, num + 1)))
    doc.close()
    return outputs, {"pages": total, "parts": len(outputs)}


def tool_extract_pages(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    idxs = parse_pages(opts.get("pages"), doc.page_count)
    out = doc_from_pages(doc, idxs)
    doc.close()
    name = save_doc(out, outdir, "extracted.pdf")
    return [name], {"pages": len(idxs)}


def tool_remove_pages(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    total = doc.page_count
    remove = set(parse_pages(opts.get("pages"), total))
    keep = [i for i in range(total) if i not in remove]
    if not keep:
        doc.close()
        raise ToolError("cannot remove all pages")
    out = doc_from_pages(doc, keep)
    doc.close()
    name = save_doc(out, outdir, "result.pdf")
    return [name], {"pages": len(keep), "removed": len(remove)}


def tool_organize(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    idxs = parse_order(opts.get("order"), doc.page_count)
    out = doc_from_pages(doc, idxs)
    doc.close()
    name = save_doc(out, outdir, "organized.pdf")
    return [name], {"pages": len(idxs)}


def tool_rotate(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    try:
        degrees = int(opts.get("degrees", 90))
    except (TypeError, ValueError):
        doc.close()
        raise ToolError("degrees must be 90, 180 or 270")
    degrees = degrees % 360
    if degrees not in (90, 180, 270):
        doc.close()
        raise ToolError("degrees must be 90, 180 or 270")
    idxs = parse_pages(opts.get("pages", "all"), doc.page_count)
    for idx in idxs:
        page = doc.load_page(idx)
        page.set_rotation((page.rotation + degrees) % 360)
    total = doc.page_count
    name = save_doc(doc, outdir, "rotated.pdf")
    return [name], {"pages": total, "rotated": len(idxs)}


# --------------------------------------------------------------------------
# tools: compress / repair
# --------------------------------------------------------------------------

def _pix_jpeg_bytes(pix, quality):
    """Encode a pixmap as JPEG bytes (several API spellings across versions)."""
    for fmt in ("jpeg", "jpg"):
        try:
            data = pix.tobytes(fmt, jpg_quality=quality)
            if data:
                return data
        except Exception:
            pass
    # last resort: go through a temp file
    import tempfile
    fd, tmp = tempfile.mkstemp(suffix=".jpg")
    os.close(fd)
    try:
        pix.save(tmp)
        with open(tmp, "rb") as fh:
            return fh.read()
    except Exception:
        return None
    finally:
        try:
            os.remove(tmp)
        except OSError:
            pass


def _xref_set_key(doc, xref, key, value):
    try:
        doc.xref_set_key(xref, key, value)
    except Exception:
        pass


def _recompress_image(doc, xref, cap_width, quality):
    """Re-encode one embedded image as a (possibly downscaled) JPEG.

    Uses Document.update_image where it exists (PyMuPDF 1.18 host); on
    newer builds where that method was removed, the image stream is
    replaced directly through the xref APIs, which exist in both.
    Only replaces when the new encoding is actually smaller.
    """
    pix = fitz.Pixmap(doc, xref)
    if pix.width == 0 or pix.height == 0:
        return
    # JPEG has no alpha and no CMYK: normalize to RGB / gray without alpha.
    cs_name = ""
    try:
        cs_name = pix.colorspace.name if pix.colorspace is not None else ""
    except Exception:
        cs_name = ""
    if cs_name == "DeviceCMYK":
        pix = fitz.Pixmap(fitz.csRGB, pix)
        cs_name = "DeviceRGB"
    if pix.alpha:
        pix = fitz.Pixmap(pix, 0)
    if pix.width > cap_width:
        factor = int(math.ceil(pix.width / float(cap_width)))
        if factor > 1 and hasattr(pix, "shrink"):
            try:
                pix.shrink(factor)
            except Exception:
                pass
    data = _pix_jpeg_bytes(pix, quality)
    if not data:
        return
    try:
        old = doc.extract_image(xref)
        old_bytes = old.get("image") or b""
    except Exception:
        old_bytes = b""
    if old_bytes and len(data) >= len(old_bytes):
        return
    if hasattr(doc, "update_image"):
        doc.update_image(xref, stream=data)
        return
    # Manual stream replacement (PyMuPDF >= 1.24 removed update_image).
    # compress=0 is essential: update_stream defaults to compress=1, which
    # Flate-compresses the bytes and rewrites Filter to /FlateDecode; the
    # keys below then label the stream /DCTDecode, so the data must be the
    # raw JPEG bytes, stored untouched.
    try:
        doc.update_stream(xref, data, compress=0)
    except TypeError:
        doc.update_stream(xref, data)
    _xref_set_key(doc, xref, "Filter", "/DCTDecode")
    _xref_set_key(doc, xref, "Width", str(pix.width))
    _xref_set_key(doc, xref, "Height", str(pix.height))
    _xref_set_key(doc, xref, "BitsPerComponent", "8")
    if cs_name == "DeviceRGB":
        _xref_set_key(doc, xref, "ColorSpace", "/DeviceRGB")
    elif cs_name == "DeviceGray":
        _xref_set_key(doc, xref, "ColorSpace", "/DeviceGray")
    _xref_set_key(doc, xref, "DecodeParms", "null")
    _xref_set_key(doc, xref, "Interpolate", "null")


def tool_compress(inputs, opts, outdir):
    level = str(opts.get("level", "medium")).lower()
    if level not in ("low", "medium", "high"):
        raise ToolError("level must be low, medium or high")
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    total = doc.page_count
    size_in = os.path.getsize(inputs[0])
    reencoded = 0
    if level in ("medium", "high"):
        cap_width, quality = (1500, 70) if level == "medium" else (1100, 55)
        seen = set()
        for pno in range(total):
            page = doc.load_page(pno)
            for img in page.get_images(full=True):
                xref = img[0]
                if xref in seen:
                    continue
                seen.add(xref)
                try:
                    _recompress_image(doc, xref, cap_width, quality)
                    reencoded += 1
                except Exception:
                    pass
    name = save_doc(doc, outdir, "compressed.pdf")
    size_out = os.path.getsize(os.path.join(outdir, name))
    return [name], {
        "pages": total,
        "level": level,
        "images_reencoded": reencoded,
        "size_in": size_in,
        "size_out": size_out,
    }


def tool_repair(inputs, opts, outdir):
    path = inputs[0]
    if not os.path.isfile(path):
        raise ToolError("input not found: " + _basename(path))
    doc = None
    try:
        doc = fitz.open(path)
    except Exception:
        try:
            with open(path, "rb") as fh:
                data = fh.read()
            doc = fitz.open(stream=data, filetype="pdf")
        except Exception:
            doc = None
    if doc is None:
        raise ToolError("cannot repair: file is unrecoverable")
    if doc.page_count == 0:
        doc.close()
        raise ToolError("cannot repair: no pages recovered")
    total = doc.page_count
    name = save_doc(doc, outdir, "repaired.pdf")
    return [name], {"pages": total}


# --------------------------------------------------------------------------
# tools: conversions
# --------------------------------------------------------------------------

def tool_pdf_to_jpg(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    try:
        dpi = float(opts.get("dpi", 150))
    except (TypeError, ValueError):
        doc.close()
        raise ToolError("invalid dpi")
    if dpi < 36 or dpi > 600:
        doc.close()
        raise ToolError("dpi out of range")
    zoom = dpi / 72.0
    mat = fitz.Matrix(zoom, zoom)
    outputs = []
    for i in range(doc.page_count):
        page = doc.load_page(i)
        pix = page.get_pixmap(matrix=mat, alpha=False)
        name = "page-%d.jpg" % (i + 1)
        pix.save(os.path.join(outdir, name))
        outputs.append(name)
    total = doc.page_count
    doc.close()
    return outputs, {"pages": total, "dpi": int(dpi)}


def tool_extract_images(inputs, opts, outdir):
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    seen = set()
    outputs = []
    for pno in range(doc.page_count):
        page = doc.load_page(pno)
        for img in page.get_images(full=True):
            xref = img[0]
            if xref in seen:
                continue
            seen.add(xref)
            try:
                info = doc.extract_image(xref)
            except Exception:
                continue
            data = info.get("image")
            if not data:
                continue
            ext = str(info.get("ext") or "png").lower()
            name = "img-%d.%s" % (len(outputs) + 1, ext)
            with open(os.path.join(outdir, name), "wb") as fh:
                fh.write(data)
            outputs.append(name)
    total = doc.page_count
    doc.close()
    if not outputs:
        raise ToolError("no images")
    return outputs, {"pages": total, "images": len(outputs)}


def _image_size(path):
    """Pixel size of an image file, via fitz's image-document header."""
    try:
        doc = fitz.open(path)
    except Exception:
        raise ToolError("cannot read image: " + _basename(path))
    try:
        rect = doc.load_page(0).rect
        return rect.width, rect.height
    except Exception:
        raise ToolError("cannot read image: " + _basename(path))
    finally:
        doc.close()


def tool_jpg_to_pdf(inputs, opts, outdir):
    # Page layout choice: an image's natural size is taken at 96 dpi
    # (px * 72/96 points). If that is wider than A4 width (595 pt) minus
    # margins, the image is scaled down (aspect kept) to fit the content
    # width; the page is then exactly image + margin on every side, so
    # small images get small pages and big photos get an A4-width page.
    try:
        margin = float(opts.get("margin", 36))
    except (TypeError, ValueError):
        raise ToolError("invalid margin")
    if margin < 0 or margin > 200:
        raise ToolError("margin out of range")
    out = fitz.open()
    for path in inputs:
        if not os.path.isfile(path):
            out.close()
            raise ToolError("input not found: " + _basename(path))
        iw, ih = _image_size(path)
        if iw <= 0 or ih <= 0:
            out.close()
            raise ToolError("cannot read image: " + _basename(path))
        w_pt = iw * 72.0 / 96.0
        h_pt = ih * 72.0 / 96.0
        avail = 595.0 - 2.0 * margin
        if w_pt > avail:
            scale = avail / w_pt
            w_pt *= scale
            h_pt *= scale
        page = out.new_page(width=w_pt + 2.0 * margin, height=h_pt + 2.0 * margin)
        rect = fitz.Rect(margin, margin, margin + w_pt, margin + h_pt)
        page.insert_image(rect, filename=path)
    count = out.page_count
    name = save_doc(out, outdir, "images.pdf")
    return [name], {"pages": count, "images": len(inputs)}


# --------------------------------------------------------------------------
# tools: edit / security
# --------------------------------------------------------------------------

def tool_watermark(inputs, opts, outdir):
    text = str(opts.get("text", "") or "").strip()
    if not text:
        raise ToolError("missing watermark text")
    try:
        opacity = float(opts.get("opacity", 0.15))
        angle = float(opts.get("angle", 45))
        size = float(opts.get("size", 48))
    except (TypeError, ValueError):
        raise ToolError("invalid watermark options")
    if opacity < 0.05:
        opacity = 0.05
    if opacity > 1.0:
        opacity = 1.0
    if size <= 0:
        raise ToolError("invalid watermark size")
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    width = _text_length(text, size)
    mat = _rotation_matrix(angle)
    for pno in range(doc.page_count):
        page = doc.load_page(pno)
        rect = page.rect
        cx = (rect.x0 + rect.x1) / 2.0
        cy = (rect.y0 + rect.y1) / 2.0
        # Baseline start so the text block is centered on the page; the
        # morph then rotates it around the page center by `angle`.
        point = fitz.Point(cx - width / 2.0, cy + size * 0.35)
        fix = fitz.Point(cx, cy)
        try:
            page.insert_text(
                point, text, fontsize=size, fontname="helv",
                color=(0.35, 0.35, 0.35), fill_opacity=opacity,
                morph=(fix, mat), overlay=True,
            )
        except TypeError:
            # Older fitz without fill_opacity: fake it with a light gray
            # (opacity 0.15 -> ~0.89 gray, opacity 1 -> 0.25 gray).
            gray = 1.0 - 0.75 * opacity
            page.insert_text(
                point, text, fontsize=size, fontname="helv",
                color=(gray, gray, gray), morph=(fix, mat), overlay=True,
            )
    total = doc.page_count
    name = save_doc(doc, outdir, "watermarked.pdf")
    return [name], {"pages": total}


def tool_page_numbers(inputs, opts, outdir):
    position = str(opts.get("position", "bottom-center")).lower()
    if position not in ("bottom-center", "bottom-right", "bottom-left"):
        raise ToolError("unknown position: " + position)
    try:
        start = int(opts.get("start", 1))
        size = float(opts.get("size", 11))
    except (TypeError, ValueError):
        raise ToolError("invalid page-number options")
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    for i in range(doc.page_count):
        page = doc.load_page(i)
        label = str(start + i)
        width = _text_length(label, size)
        rect = page.rect
        if position == "bottom-right":
            x = rect.x1 - 36.0 - width
        elif position == "bottom-left":
            x = rect.x0 + 36.0
        else:
            x = rect.x0 + (rect.width - width) / 2.0
        y = rect.y1 - 24.0
        page.insert_text(
            fitz.Point(x, y), label, fontsize=size, fontname="helv",
            color=(0.25, 0.25, 0.25), overlay=True,
        )
    total = doc.page_count
    name = save_doc(doc, outdir, "numbered.pdf")
    return [name], {"pages": total, "start": start}


def tool_crop(inputs, opts, outdir):
    pct = {}
    for key in ("left", "top", "right", "bottom"):
        try:
            val = float(opts.get(key, 0))
        except (TypeError, ValueError):
            raise ToolError("invalid crop value: " + key)
        if val < 0 or val > 40:
            raise ToolError("crop percentage out of range: " + key)
        pct[key] = val
    if pct["left"] + pct["right"] >= 90 or pct["top"] + pct["bottom"] >= 90:
        raise ToolError("crop too large")
    doc = open_pdf_ready(inputs[0])
    require_pages(doc)
    for i in range(doc.page_count):
        page = doc.load_page(i)
        box = page.mediabox
        w = box.width
        h = box.height
        new = fitz.Rect(
            box.x0 + w * pct["left"] / 100.0,
            box.y0 + h * pct["top"] / 100.0,
            box.x1 - w * pct["right"] / 100.0,
            box.y1 - h * pct["bottom"] / 100.0,
        )
        page.set_cropbox(new)
    total = doc.page_count
    name = save_doc(doc, outdir, "cropped.pdf")
    return [name], {"pages": total}


def tool_unlock(inputs, opts, outdir):
    password = str(opts.get("password", "") or "")
    doc = open_pdf(inputs[0])
    if doc.needs_pass:
        rc = 0
        try:
            rc = doc.authenticate("")
        except Exception:
            rc = 0
        if not rc and password:
            try:
                rc = doc.authenticate(password)
            except Exception:
                rc = 0
        if not rc:
            doc.close()
            raise ToolError("wrong password")
    total = doc.page_count
    enc_none = _enc_const("PDF_ENCRYPT_NONE")
    name = save_doc(doc, outdir, "unlocked.pdf", encryption=enc_none)
    return [name], {"pages": total}


def tool_protect(inputs, opts, outdir):
    user_pw = str(opts.get("user_password", "") or "")
    owner_pw = str(opts.get("owner_password", "") or "") or user_pw
    doc = open_pdf(inputs[0])
    if doc.needs_pass:
        try:
            rc = doc.authenticate("")
        except Exception:
            rc = 0
        if not rc:
            doc.close()
            raise ToolError("input is password-protected")
    total = doc.page_count
    enc = _enc_const("PDF_ENCRYPT_AES_256", "PDF_ENCRYPT_AES_128",
                     "PDF_ENCRYPT_RC4_128")
    perms = (
        _perm_const("PDF_PERM_PRINT", 4)
        | _perm_const("PDF_PERM_COPY", 16)
        | _perm_const("PDF_PERM_ACCESSIBILITY", 512)
    )
    path = os.path.join(outdir, "protected.pdf")
    try:
        doc.save(path, garbage=3, deflate=True, encryption=enc,
                 owner_pw=owner_pw, user_pw=user_pw, permissions=perms)
    except TypeError:
        doc.save(path, garbage=3, deflate=True, encryption=enc,
                 owner_pw=owner_pw, user_pw=user_pw)
    doc.close()
    return ["protected.pdf"], {"pages": total}


# --------------------------------------------------------------------------
# CLI
# --------------------------------------------------------------------------

TOOLS = {
    "merge": tool_merge,
    "split": tool_split,
    "extract-pages": tool_extract_pages,
    "remove-pages": tool_remove_pages,
    "organize": tool_organize,
    "rotate": tool_rotate,
    "compress": tool_compress,
    "repair": tool_repair,
    "pdf-to-jpg": tool_pdf_to_jpg,
    "extract-images": tool_extract_images,
    "jpg-to-pdf": tool_jpg_to_pdf,
    "watermark": tool_watermark,
    "page-numbers": tool_page_numbers,
    "crop": tool_crop,
    "unlock": tool_unlock,
    "protect": tool_protect,
}


def _fail(message):
    sys.stdout.write(json.dumps({"ok": False, "error": message}) + "\n")
    sys.stdout.flush()
    sys.exit(1)


def main(argv):
    if len(argv) < 2:
        _fail("missing tool name")
    tool = argv[1]
    outdir = None
    options = {}
    inputs = []
    i = 2
    while i < len(argv):
        arg = argv[i]
        if arg == "--out" and i + 1 < len(argv):
            outdir = argv[i + 1]
            i += 2
        elif arg == "--options" and i + 1 < len(argv):
            try:
                options = json.loads(argv[i + 1])
            except Exception:
                _fail("invalid options json")
            if not isinstance(options, dict):
                _fail("invalid options json")
            i += 2
        else:
            inputs.append(arg)
            i += 1
    if tool not in TOOLS:
        _fail("unknown tool: " + tool)
    if not outdir:
        _fail("missing --out")
    if not inputs:
        _fail("no input files")
    try:
        os.makedirs(outdir, exist_ok=True)
    except Exception:
        _fail("cannot create output directory")
    size_in = 0
    for path in inputs:
        if os.path.isfile(path):
            size_in += os.path.getsize(path)
    try:
        outputs, info = TOOLS[tool](inputs, options, outdir)
    except ToolError as exc:
        _fail(str(exc))
    except Exception as exc:  # fitz and OS errors land here
        _fail("failed: " + str(exc)[:200])
    size_out = 0
    for name in outputs:
        fpath = os.path.join(outdir, name)
        if os.path.isfile(fpath):
            size_out += os.path.getsize(fpath)
    info = dict(info or {})
    info.setdefault("size_in", size_in)
    info["size_out"] = size_out
    sys.stdout.write(
        json.dumps({"ok": True, "outputs": outputs, "info": info}) + "\n"
    )
    sys.stdout.flush()
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
