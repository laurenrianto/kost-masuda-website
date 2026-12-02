# -*- coding: utf-8 -*-
"""
Membangun deck bagian Dhayfan (Fase 2 & Fase 4) dengan gaya template
"Proposal Bisnis Gradien Modern Biru Hijau" (Canva):
latar putih + sapuan biru, judul kapital bergradasi biru-mint,
kartu membulat, aksen kelopak mint, tipografi Poppins.
"""
import copy
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE
from pptx.oxml.ns import qn
from pptx.oxml import parse_xml

# ---------------------------------------------------------------- palet
INK    = RGBColor(0x0F, 0x17, 0x2A)
MUTED  = RGBColor(0x5A, 0x6B, 0x85)
BLUE   = RGBColor(0x2B, 0x3A, 0xD9)
MINT   = RGBColor(0x14, 0xC4, 0xA6)
LINE   = RGBColor(0xE2, 0xEA, 0xF5)
WASH   = RGBColor(0xF1, 0xF7, 0xFE)
WASH2  = RGBColor(0xF7, 0xFB, 0xFF)
WHITE  = RGBColor(0xFF, 0xFF, 0xFF)
SOFT   = RGBColor(0xEA, 0xF3, 0xFF)
SOFTM  = RGBColor(0xE7, 0xF8, 0xF4)
AMBER  = RGBColor(0xC9, 0x7A, 0x2E)
# warna sesuai format referensi
NAVY   = RGBColor(0x12, 0x23, 0x5C)
TEAL   = RGBColor(0x0F, 0xA5, 0x94)
PURPLE = RGBColor(0x6B, 0x5C, 0xE7)

import os
BG_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "assets", "bg-mesh.png")

FONT = "Poppins"
W, H = 13.333, 7.5
ML = 0.85           # margin kiri
CW = W - 2 * ML     # lebar konten

GRAD_XML = (
    '<a:gradFill xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" rotWithShape="1">'
    '<a:gsLst>'
    '<a:gs pos="0"><a:srgbClr val="{c1}"/></a:gs>'
    '<a:gs pos="52000"><a:srgbClr val="{c2}"/></a:gs>'
    '<a:gs pos="100000"><a:srgbClr val="{c3}"/></a:gs>'
    '</a:gsLst>'
    '<a:lin ang="{ang}" scaled="1"/></a:gradFill>'
)


# ---------------------------------------------------------------- util
def hexof(c):
    return "%02X%02X%02X" % (c[0], c[1], c[2])


def grad_fill(shape, c1=BLUE, c2=RGBColor(0x22, 0x86, 0xE0), c3=MINT, angle=0):
    """Gradien tiga titik pada bentuk."""
    shape.fill.gradient()
    try:
        shape.fill.gradient_angle = angle
    except Exception:
        pass
    stops = shape.fill.gradient_stops
    if len(stops) >= 2:
        stops[0].color.rgb = c1
        stops[0].position = 0.0
        stops[-1].color.rgb = c3
        stops[-1].position = 1.0
        if len(stops) >= 3:
            stops[1].color.rgb = c2
            stops[1].position = 0.52


def grad_text(run, c1=BLUE, c2=RGBColor(0x22, 0x86, 0xE0), c3=MINT, ang=0):
    """Isi teks dengan gradien (PowerPoint tidak punya API-nya)."""
    rPr = run._r.get_or_add_rPr()
    for tag in ("a:solidFill", "a:gradFill", "a:noFill", "a:pattFill"):
        for el in rPr.findall(qn(tag)):
            rPr.remove(el)
    xml = GRAD_XML.format(c1=hexof(c1), c2=hexof(c2), c3=hexof(c3), ang=ang)
    node = parse_xml(xml)
    latin = rPr.find(qn("a:latin"))
    if latin is not None:
        latin.addprevious(node)
    else:
        rPr.append(node)


def tbox(slide, x, y, w, h, anchor=MSO_ANCHOR.TOP, align=PP_ALIGN.LEFT, wrap=True):
    shp = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = shp.text_frame
    tf.word_wrap = wrap
    tf.margin_left = 0
    tf.margin_right = 0
    tf.margin_top = 0
    tf.margin_bottom = 0
    tf.vertical_anchor = anchor
    tf.paragraphs[0].alignment = align
    return tf


def run(p, text, size, bold=False, color=INK, spacing=None, italic=False, font=FONT):
    r = p.add_run()
    r.text = text
    f = r.font
    f.size = Pt(size)
    f.bold = bold
    f.italic = italic
    f.name = font
    f.color.rgb = color
    if spacing is not None:
        r._r.get_or_add_rPr().set("spc", str(int(spacing * 100)))
    return r


def shape(slide, kind, x, y, w, h, fill=WHITE, line=None, adj=None, line_w=1.0):
    s = slide.shapes.add_shape(kind, Inches(x), Inches(y), Inches(w), Inches(h))
    if fill is None:
        s.fill.background()
    else:
        s.fill.solid()
        s.fill.fore_color.rgb = fill
    if line is None:
        s.line.fill.background()
    else:
        s.line.color.rgb = line
        s.line.width = Pt(line_w)
    if adj is not None:
        try:
            s.adjustments[0] = adj
        except Exception:
            pass
    s.text_frame.word_wrap = True
    return s


def card(slide, x, y, w, h, radius=0.06):
    return shape(slide, MSO_SHAPE.ROUNDED_RECTANGLE, x, y, w, h,
                 fill=WHITE, line=LINE, adj=radius, line_w=1.0)


def pill(slide, x, y, w, h, label, grad=True, size=8.5, fg=WHITE):
    s = shape(slide, MSO_SHAPE.ROUNDED_RECTANGLE, x, y, w, h, fill=BLUE, adj=0.5)
    if grad:
        grad_fill(s)
    tf = s.text_frame
    tf.margin_left = 0
    tf.margin_right = 0
    tf.margin_top = 0
    tf.margin_bottom = 0
    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    run(p, label, size, bold=True, color=fg, spacing=0.9)
    return s


def dots(slide, x, y, cols, rows, gap=0.115, r=0.019, color=RGBColor(0xC9, 0xDC, 0xF4)):
    for i in range(cols):
        for j in range(rows):
            shape(slide, MSO_SHAPE.OVAL, x + i * gap, y + j * gap, r, r, fill=color, line=None)


def clover(slide, x, y, size=0.30, color=SOFTM):
    """Empat kelopak, aksen khas template."""
    d = size / 2
    for dx, dy in ((0, 0), (d, 0), (0, d), (d, d)):
        shape(slide, MSO_SHAPE.OVAL, x + dx, y + dy, d, d, fill=color, line=None)


# ---------------------------------------------------------------- kerangka
def new_slide(prs, page, total, section):
    s = prs.slides.add_slide(prs.slide_layouts[6])

    # latar mesh gradient
    s.shapes.add_picture(BG_PATH, 0, 0, width=Inches(W), height=Inches(H))

    # bilah atas
    tf = tbox(s, ML, 0.40, 5.6, 0.26)
    run(tf.paragraphs[0], "MASUDA KOST", 9.5, bold=True, color=MUTED, spacing=1.7)
    pill(s, W - ML - 1.62, 0.34, 1.62, 0.34, "PROJEK BASDAT")

    # label bagian kiri atas konten
    if section:
        tf2 = tbox(s, ML, 0.86, 6.0, 0.24)
        run(tf2.paragraphs[0], section, 8.5, bold=True, color=PURPLE, spacing=1.4)

    # garis kaki + nomor
    shape(s, MSO_SHAPE.RECTANGLE, ML, 6.94, CW, 0.012, fill=LINE, line=None)
    tf3 = tbox(s, ML, 7.06, 7.2, 0.24)
    run(tf3.paragraphs[0], "DHAYFAN AKHTAR RIANTO  ·  M0405251048", 8, bold=True, color=MUTED, spacing=0.8)
    tf4 = tbox(s, W - ML - 1.2, 7.06, 1.2, 0.24, align=PP_ALIGN.RIGHT)
    run(tf4.paragraphs[0], "%02d / %02d" % (page, total), 8, bold=True, color=MUTED)
    return s


def judul(s, teks, y=1.16, size=31, w=None, lh=0.95, warna=None):
    """Judul kapital dua warna: baris pertama navy, baris kedua teal."""
    if warna is None:
        warna = [NAVY, TEAL]
    tf = tbox(s, ML, y, w or CW, 1.35)
    tf.word_wrap = True
    for i, baris in enumerate(teks):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.line_spacing = lh
        p.space_after = Pt(0)
        run(p, baris, size, bold=True, color=warna[min(i, len(warna) - 1)], spacing=-0.4)
    return tf


def panah_putus(s, x1, y1, x2, y2, c1=BLUE, c2=MINT, lebar=1.8, bulge=0.32):
    """Panah melengkung putus-putus, seperti pada format referensi."""
    from pptx.enum.dml import MSO_LINE_DASH_STYLE
    pts = []
    n = 26
    for i in range(n + 1):
        t = i / n
        # kurva kuadratik melengkung ke atas
        cx, cy = (x1 + x2) / 2, min(y1, y2) - bulge
        px = (1 - t) ** 2 * x1 + 2 * (1 - t) * t * cx + t ** 2 * x2
        py = (1 - t) ** 2 * y1 + 2 * (1 - t) * t * cy + t ** 2 * y2
        pts.append((px, py))

    fb = s.shapes.build_freeform(Inches(pts[0][0]), Inches(pts[0][1]), scale=1)
    fb.add_line_segments([(Inches(px), Inches(py)) for px, py in pts[1:]], close=False)
    shp = fb.convert_to_shape()
    shp.fill.background()
    shp.line.color.rgb = c1
    shp.line.width = Pt(lebar)
    shp.line.dash_style = MSO_LINE_DASH_STYLE.DASH

    tri = shape(s, MSO_SHAPE.ISOSCELES_TRIANGLE, x2 - 0.10, y2 - 0.06, 0.17, 0.17, fill=c2, line=None)
    tri.rotation = 100
    return shp


def isi(s, teks, x, y, w, size=11.5, color=MUTED, lh=1.45, bold=False):
    tf = tbox(s, x, y, w, 0.9)
    p = tf.paragraphs[0]
    p.line_spacing = lh
    run(p, teks, size, bold=bold, color=color)
    return tf


def butir(s, teks, x, y, w, size=11, color=MUTED, gap=1.4):
    tf = tbox(s, x, y, w, 1.0)
    for i, t in enumerate(teks):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.line_spacing = gap
        p.space_after = Pt(0)
        run(p, "—  ", size, bold=True, color=MINT)
        run(p, t, size, color=color)
    return tf
