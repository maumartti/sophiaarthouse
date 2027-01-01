#!/usr/bin/env python3
"""Build the public gallery from the explicitly approved cozy drawing manifest."""
import html
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
URL = "https://sophiaarthouse.com/freebies/cozy-bold-coloring-pages/"
IMG_PREFIX = "/assets/freebies/cozy-bold-coloring-pages/drawings/"
TITLE = "Cozy Bold Coloring Pages"
DESC = "Relax with free printable cozy coloring pages featuring cute everyday spaces and bold, easy-to-color outlines. Download each drawing individually."
esc = html.escape
items = json.loads((ROOT / "content/drawings/cozy-bold-coloring-pages.json").read_text(encoding="utf-8"))
if not items:
    raise ValueError("The gallery needs at least one approved drawing.")
cards = []
images = []
editor_drawings = []
seen = set()
for item in items:
    path = item["path"]
    if (not isinstance(path, str) or not re.fullmatch(re.escape(IMG_PREFIX) + r"[a-z0-9-]+\.webp", path)
            or path in seen or not (DIST / path.lstrip("/")).is_file()
            or item["category"] != TITLE):
        raise ValueError(f"Invalid or missing cozy gallery image: {path}")
    seen.add(path)
    identifier = Path(path).stem
    editor_drawings.append({"id": identifier, "path": path, "title": item["title"], "alt": item["alt"]})
    label = esc(item["title"])
    alt = esc(item["alt"])
    size = ""
    if all(isinstance(item.get(k), int) and item[k] > 0 for k in ("width", "height")):
        size = f' width="{item["width"]}" height="{item["height"]}"'
    cards.append(f'<article class="cozy-drawing">\n'
                 f'  <a class="cozy-image-link" href="{esc(path)}" target="_blank" rel="noopener" aria-label="View full-size {label}"><img src="{esc(path)}" alt="{alt}"{size} decoding="async"></a>\n'
                 f'  <div class="cozy-drawing-info"><h2>{label}</h2><div class="cozy-drawing-actions"><a class="button" href="{esc(path)}" download data-coloring-action="download" data-coloring-post="0" data-coloring-image="{esc(path)}">Download coloring page</a>' 
                 f'<a class="button cozy-color-button" href="/freebies/cozy-bold-coloring-pages/color/?drawing={identifier}" data-coloring-action="color" data-coloring-post="0" data-coloring-image="{esc(path)}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4-1 12-12-3-3L5 16l-1 4ZM14 7l3 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg> Color Here</a></div></div>\n' 
                 f'</article>')
    images.append({"@type": "ImageObject", "name": item["title"], "description": item["alt"],
                   "contentUrl": "https://sophiaarthouse.com" + path,
                   "encodingFormat": "image/webp"})
template = (DIST / "journal/index.html").read_text(encoding="utf-8")
parts = re.fullmatch(r".*?</head>(.*?<main id=\"main\">).*?</main>(.*)", template, flags=re.S)
if not parts:
    raise ValueError("The English Journal layout could not be loaded.")
header, footer = parts.groups()
header = re.sub(r'<details class="language-switch">.*?</details>', "", header, count=1, flags=re.S)
# The public gallery is English only.
header = header.replace('<a href="/freebies/cozy-bold-coloring-pages/">Cozy Coloring</a>',
                        '<a href="/freebies/cozy-bold-coloring-pages/" aria-current="page">Cozy Coloring</a>')
analytics = re.search(r'<!-- Google Tag Manager -->.*?<!-- End Google Tag Manager -->', template, flags=re.S)
schema = {"@context": "https://schema.org", "@type": "CollectionPage", "name": TITLE, "url": URL,
          "description": DESC, "inLanguage": "en", "mainEntity": {"@type": "ItemList",
          "itemListElement": [{"@type": "ListItem", "position": i, "item": image}
                              for i, image in enumerate(images, 1)]}}
schema_json = json.dumps(schema, ensure_ascii=False).replace("<", "\\u003c")
body = f'''<!doctype html>
<html lang="en"><head>{analytics.group(0) if analytics else ''}
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{TITLE} | Sophia Art House</title>
<meta name="description" content="{esc(DESC)}">
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="{URL}"><link rel="icon" href="/assets/favicon.svg">
<meta property="og:type" content="website"><meta property="og:title" content="{TITLE}">
<meta property="og:description" content="{esc(DESC)}"><meta property="og:url" content="{URL}">
<meta property="og:image" content="{images[0]['contentUrl']}"><meta property="og:site_name" content="Sophia Art House">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{TITLE}">
<meta name="twitter:description" content="{esc(DESC)}"><meta name="twitter:image" content="{images[0]['contentUrl']}">
<link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/freebies/cozy-bold-coloring-pages/gallery.css?v=2"><script src="/assets/coloring-clicks.js?v=1" defer></script>
<script type="application/ld+json">{schema_json}</script>
</head>{header}
<div class="main-width page-intro cozy-intro">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><a href="/freebies/">Freebies</a><span aria-hidden="true">/</span><span aria-current="page">{TITLE}</span></nav>
  <h1>{TITLE}</h1>
  <p>Take a creative break with our cute, bold and easy coloring pages. Pick a drawing, download it, and color it your way.</p>
</div>
<section class="main-width cozy-gallery" aria-label="Free cozy coloring pages">
{chr(10).join(cards)}
</section>
</main>{footer}'''
out = DIST / "freebies/cozy-bold-coloring-pages/index.html"
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(body, encoding="utf-8")
print(f"Built {out.relative_to(ROOT)} with {len(cards)} illustrations.")

# One shared editor, with an allowlisted drawing catalog from the same manifest.
editor_template = (ROOT / "bin/cozy-color-editor-template.html").read_text(encoding="utf-8")
editor_json = json.dumps(editor_drawings, ensure_ascii=False).replace("<", "\\u003c")
editor = editor_template.replace("{{ANALYTICS}}", analytics.group(0) if analytics else "").replace("{{DRAWINGS}}", editor_json)
editor_out = out.parent / "color/index.html"
editor_out.parent.mkdir(parents=True, exist_ok=True)
editor_out.write_text(editor, encoding="utf-8")
print(f"Built {editor_out.relative_to(ROOT)}.")
