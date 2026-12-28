#!/usr/bin/env python3
"""Build the private, free Valentine coloring-page download from the committed PNGs."""
import json
import re
from pathlib import Path
import tempfile
import zipfile
import os

root = Path(__file__).resolve().parent.parent
data = json.loads((root / "content/posts/valentine-coloring-pages.json").read_text(encoding="utf-8"))
paths = re.findall(r"^!\[[^\]\n]+\]\((/assets/blog/valentine-coloring-pages/[a-z-]+\.png)\)$", data["content"], re.M)
if len(paths) != 10 or len(set(paths)) != 10:
    raise SystemExit("Expected exactly 10 distinct coloring pages")
directory = root / "private-downloads"
directory.mkdir(mode=0o755, exist_ok=True)
destination = directory / "valentine-coloring-pages.zip"
with tempfile.NamedTemporaryFile(dir=directory, prefix=".valentine-", suffix=".zip", delete=False) as temp:
    temporary = Path(temp.name)
try:
    with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        for i, path in enumerate(paths, 1):
            file = root / "dist" / path.lstrip("/")
            if not file.is_file():
                raise FileNotFoundError(file)
            archive.write(file, f"{i:02d}-{file.name}")
        archive.writestr("READ-ME.txt", "Sophia Art House - 10 free Valentine coloring pages\nFor personal and classroom use only. Please do not resell or redistribute the original files.\nPrint on A4 or US Letter in portrait orientation using Fit to page.\nhttps://sophiaarthouse.com/\n")
    with zipfile.ZipFile(temporary) as archive:
        if archive.testzip() is not None or len([p for p in archive.namelist() if p.endswith(".png")]) != 10:
            raise RuntimeError("Pack validation failed")
    os.chmod(temporary, 0o644)
    os.replace(temporary, destination)
finally:
    if temporary.exists():
        temporary.unlink()
print(f"Ready: {destination} ({destination.stat().st_size:,} bytes)")
