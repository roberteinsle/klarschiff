#!/usr/bin/env python3
"""Generate the Klarschiff brand SVGs with all text converted to outlines.

Writes public/favicon.svg, resources/brand/logo-mark.svg, logo.svg, logo-white.svg and
social-preview.svg. The text is outlined so the SVGs render the same everywhere,
without Inter or Inter Tight installed.

Usage: python3 scripts/build-brand.py   (then scripts/build-icons.sh and
       scripts/build-social-preview.sh for the PNG and ICO files)
Needs: npm install (for @fontsource/inter and @fontsource/inter-tight) and
       pip install fonttools brotli uharfbuzz
Colours and fonts follow docs/design.md.
"""
import os
import uharfbuzz as hb
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
ROOT=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FS=os.path.join(ROOT,'node_modules/@fontsource/inter-tight/files/')
FI=os.path.join(ROOT,'node_modules/@fontsource/inter/files/')
FONTS={'tight700':FS+'inter-tight-latin-700-normal.woff2','tight600':FS+'inter-tight-latin-600-normal.woff2',
       'inter400':FI+'inter-latin-400-normal.woff2','inter600':FI+'inter-latin-600-normal.woff2'}
_c={}
def load(k):
    if k not in _c:
        tt=TTFont(FONTS[k]); import io
        buf=io.BytesIO(); tt.flavor=None; tt.save(buf); data=buf.getvalue()
        face=hb.Face(data); font=hb.Font(face)
        _c[k]=(tt,font,tt['head'].unitsPerEm)
    return _c[k]
def text(s,k,size,x,y,fill,track=0.0,anchor='start'):
    tt,font,upm=load(k); buf=hb.Buffer(); buf.add_str(s); buf.guess_segment_properties()
    hb.shape(font,buf,{'kern':True,'liga':True})
    sc=size/upm; gs=tt.getGlyphSet(); order=tt.getGlyphOrder()
    width=sum(p.x_advance for p in buf.glyph_positions)*sc+track*size*(len(s)-1)
    if anchor=='end': x-=width
    if anchor=='middle': x-=width/2
    d=[]; cx=x
    for info,pos in zip(buf.glyph_infos,buf.glyph_positions):
        pen=SVGPathPen(gs, ntos=lambda v: ('%.2f'%v).rstrip('0').rstrip('.'))
        tp=TransformPen(pen,(sc,0,0,-sc,cx+pos.x_offset*sc,y-pos.y_offset*sc))
        gs[order[info.codepoint]].draw(tp); d.append(pen.getCommands())
        cx+=pos.x_advance*sc+track*size
    return f'<path fill="{fill}" d="{"".join(d)}"/>', width
NAVY='#102C40'; LIME='#DBFF00'; MUTED='#5A6B78'; LINE='#E1E7EC'; CANVAS='#F7FAFC'
MARK_INNER=f'<path d="M11 40h42l-6.5 10.5a3 3 0 0 1-2.6 1.5H20.1a3 3 0 0 1-2.6-1.5z" fill="#fff"/><path d="M19 23.5l8 8L45 13" fill="none" stroke="{LIME}" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round"/>'
def mark(x=0,y=0,s=64,bg=NAVY):
    inner=f'<rect width="64" height="64" rx="14" fill="{bg}"/>{MARK_INNER}'
    if (x,y,s)==(0,0,64): return inner
    return f'<g transform="translate({x} {y}) scale({s/64})">{inner}</g>'
out=ROOT; os.makedirs(out+'/resources/brand',exist_ok=True); os.makedirs(out+'/public/images',exist_ok=True)
W=lambda p,c: open(out+'/'+p,'w').write(c)
mark_svg=f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><title>Klarschiff</title>{mark()}</svg>\n'
W('public/favicon.svg',mark_svg); W('resources/brand/logo-mark.svg',mark_svg)
# horizontal logo: mark 64 + gap 16 + wordmark 44px
for name,col,bg in (('logo.svg',NAVY,NAVY),('logo-white.svg','#fff','#2D4557')):
    p,w=text('Klarschiff','tight700',44,80,48,col,-0.02)
    tw=80+w+2
    W('resources/brand/'+name,f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {tw:.0f} 64" width="{tw*2:.0f}" height="128"><title>Klarschiff</title>{mark(bg=bg)}{p}</svg>\n')
# social preview 1280x640
S=[f'<rect width="1280" height="640" fill="{CANVAS}"/>']
S.append(mark(80,72,72)); p,_=text('Klarschiff','tight700',46,170,124,NAVY,-0.02); S.append(p)
y=250
for line in ('Klar Schiff für','den nächsten Gast.'):
    p,_=text(line,'tight700',68,80,y,NAVY,-0.02); S.append(p); y+=80
y=420
for line in ('Putzschichten für Ferienwohnungen digital','annehmen und Checklisten am Handy abhaken.'):
    p,_=text(line,'inter400',27,80,y,MUTED); S.append(p); y+=40
# chips
cx=80; cy=530
for lab in ('Mobil zuerst','Mehrere Vermieter','Open Source'):
    p,w=text(lab,'inter600',20,cx+20,cy+30,NAVY)
    S.append(f'<rect x="{cx}" y="{cy}" width="{w+40:.0f}" height="46" rx="23" fill="#fff" stroke="{NAVY}" stroke-width="1.5"/>'); S.append(p); cx+=w+56
# phone
px,py,pw=850,40,350
S.append(f'<rect x="{px-10}" y="{py-10}" width="{pw+20}" height="620" rx="54" fill="{NAVY}"/>')
S.append(f'<clipPath id="scr"><rect x="{px}" y="{py}" width="{pw}" height="600" rx="44"/></clipPath><g clip-path="url(#scr)">')
S.append(f'<rect x="{px}" y="{py}" width="{pw}" height="600" fill="{CANVAS}"/><rect x="{px}" y="{py}" width="{pw}" height="150" fill="{NAVY}"/>')
p,_=text('Klarschiff','tight700',26,px+24,py+72,'#fff',-0.02); S.append(p)
p,_=text('Moin, Erika. Heute zwei Wohnungen.','inter400',15,px+24,py+102,'#fff'); S.append(p.replace('fill="#fff"','fill="#fff" fill-opacity=".85"'))
# progress in header
S.append(f'<rect x="{px+24}" y="{py+120}" width="{pw-48}" height="10" rx="5" fill="#2D4557"/><rect x="{px+24}" y="{py+120}" width="{(pw-48)*0.6:.0f}" height="10" rx="5" fill="{LIME}"/>')
# card
cx0,cy0,cw=px+18,py+172,pw-36
S.append(f'<rect x="{cx0}" y="{cy0}" width="{cw}" height="340" rx="18" fill="#fff" stroke="{LINE}"/>')
p,_=text('Seeblick','tight700',19,cx0+16,cy0+36,NAVY,-0.01); S.append(p)
p,_=text('3 von 5 erledigt','inter400',14,cx0+cw-16,cy0+35,MUTED,anchor='end'); S.append(p)
items=[('Betten beziehen',1),('Bad putzen',1),('Böden wischen',1),('Küche prüfen',0),('Foto Wohnzimmer',0)]
ry=cy0+60
for i,(lab,done) in enumerate(items):
    if i: S.append(f'<rect x="{cx0+16}" y="{ry}" width="{cw-32}" height="1" fill="{LINE}"/>')
    bx,by=cx0+16,ry+14
    if done:
        S.append(f'<rect x="{bx}" y="{by}" width="28" height="28" rx="9" fill="{LIME}" stroke="{NAVY}" stroke-width="2"/><path d="M{bx+7} {by+14.5}l4.5 4.5 9-9.5" fill="none" stroke="{NAVY}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>')
        p,w=text(lab,'inter400',16,bx+44,by+20,MUTED); S.append(p); S.append(f'<rect x="{bx+44}" y="{by+14}" width="{w:.0f}" height="1.5" fill="{MUTED}"/>')
    else:
        S.append(f'<rect x="{bx+1}" y="{by+1}" width="26" height="26" rx="8" fill="#fff" stroke="{MUTED}" stroke-width="2"/>')
        p,w=text(lab,'inter400',16,bx+44,by+20,NAVY); S.append(p)
    if lab.startswith('Foto'):
        kx,ky=cx0+cw-44,by+6
        S.append(f'<g fill="none" stroke="{NAVY}" stroke-width="2" stroke-linejoin="round" transform="translate({kx} {ky})"><path d="M2 5h4l2-3h8l2 3h4v13H2z"/><circle cx="12" cy="11" r="3.5"/></g>')
    ry+=56
# bottom action
S.append(f'<rect x="{px+18}" y="{py+600-80}" width="{pw-36}" height="56" rx="16" fill="{NAVY}"/>')
p,_=text('Wohnung ist bereit','tight700',17,px+pw/2,py+600-46,'#fff',anchor='middle'); S.append(p)
S.append('</g>')
W('resources/brand/social-preview.svg','<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 640" width="1280" height="640"><title>Klarschiff: Klar Schiff für den nächsten Gast</title>'+''.join(S)+'</svg>\n')
print('ok')
