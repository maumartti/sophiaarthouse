# Pinterest 2 — Drawing tutorial studio

The Coloring Collection studio remains at /admin/pinterest.php. Drawing tutorials use /admin/pinterest2.php and an independent job table. Existing OpenAI credentials, model selection, image storage, drawing categories and the existing Covers schedule are reused.

## Update the existing Ubuntu deployment

From the Sophia Art House project:

```sh
cd /var/www/sophiaarthouse
git pull --ff-only
php8.3 -l app/pinterest-tutorials.php
php8.3 -l dist/admin/pinterest2.php
php8.3 bin/test-pinterest-tutorials.php
php8.3 bin/install-pinterest-tutorials.php
```

If the database account does not have CREATE permission, import `database/pinterest-tutorials.sql` into the existing `sophiaarthouse` database as an authorized administrator (e.g. phpMyAdmin). The migration creates a new table only, leaving the original collections, posts and cover usage intact. No extra API key or package installation should be necessary when the existing collection studio is working.

## Workflow
- Enter the topic in any language. Output text is generated in English. Pick an illustration style, category, 4/6/8/10 illustrations, quality and optional cover CTA/border.
- One text planning request and one image request generate the full sheet. Each cell is saved separately, and a local SVG renderer composes three varied 1000×1500 paper-style Pinterest covers from the actual drawings. No extra image API calls are required for the three covers.
- Review the sheet and every drawing. Automatic blank-panel detection is only a basic sanity check; it does not establish anatomy quality or accurate progression. Regeneration is explicitly billable.
- Choose the main cover, create the draft, review/edit the tutorial and pin copy, and publish. The two alternate cover thumbnails are combined side by side so the existing public blog image CSS cannot enlarge them individually.
- All three full-size pins enter Covers after publishing, with existing UTM and used/pending scheduling. No pins are published automatically.

Unfinished jobs can be reloaded from the history list. Existing artwork remains intact if a regeneration fails. This initial version intentionally generates one drawing sequence per article; complex reference sheets may need a manually reviewed retry.
