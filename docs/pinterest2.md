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
php8.3 bin/test-pinterest2-ai-covers.php
php8.3 bin/install-pinterest-tutorials.php
```

If the database account does not have CREATE permission, import `database/pinterest-tutorials.sql` into the existing `sophiaarthouse` database as an authorized administrator (e.g. phpMyAdmin). The migration creates a new table only, leaving the original collections, posts and cover usage intact. No extra API key or package installation should be necessary when the existing collection studio is working.

## Workflow
- Enter the topic in any language. Output text is generated in English. Pick an illustration style, category, 4/6/8/10/15/20 illustrations, quality and optional cover CTA/border.
- One text planning request and one image request generate the full sheet. Each cell is saved separately. Local covers use a local SVG renderer with no extra image API calls. Choose AI-designed covers for three independent image-edit requests using the saved tutorial sheet as reference. Each request outputs a 1024×1536 portrait and the site saves a 1000×1500 compressed JPEG, with independent low/medium/high quality. Medium is the recommended balance, and low minimizes output cost. The optional red CTA and border are applied locally. No additional API key or database migration is needed.
- Review the sheet and every drawing. Automatic blank-panel detection is only a basic sanity check; it does not establish anatomy quality or accurate progression. Regeneration is explicitly billable.
- Choose the main cover, create the draft, review/edit the tutorial and pin copy, and publish. The two alternate cover thumbnails are combined side by side so the existing public blog image CSS cannot enlarge them individually.
- All three full-size pins enter Covers after publishing, with existing UTM and used/pending scheduling. No pins are published automatically.

Unfinished jobs can be reloaded from the history list. Existing artwork remains intact if a regeneration fails. This initial version intentionally generates one drawing sequence per article; complex reference sheets may need a manually reviewed retry.


For an unfinished tutorial, select a preferred layout and cover quality, then click **Generate 3 covers with AI** in the review area. Previous covers remain until all three replacements finish. AI generation persists each completed image in the job manifest; if the operation stops, load the tutorial from history and select Continue generation to finish the remaining covers. Switching to local covers discards the pending AI cover batch. API requests that fail or time out may still be billed. Always verify AI spelling, drawing fidelity, and layout before publishing.

The 15-step sheet is 1536×2560 (3 columns × 5 rows), and the 20-step sheet is 2048×2560 (4 columns × 5 rows). Both preserve 512×512 pixels per stage and use one image call; the larger output may cost more or take longer. All 15 or 20 steps appear in the article. For longer lessons, AI covers use a compact reference containing six representative stages (first through final), while the cover advertises the true count and remains a 1000×1500 JPEG. Review the actual AI artwork for skipped or repeated stages before publishing.

### Multi Formas (AI)
Choose **Multi Formas · AI** as the preferred main cover, or select it in AI recomposition. It uses the same single 1024×1536 image request and optional red CTA as the other AI layouts. The large finished drawing appears beneath the headline, followed by irregular groups of smaller, mostly unfinished construction sketches. The existing first-cover selection and three-cover review are retained. Choose **Drawing ideas / varied studies** for separate views, details and variations rather than a single step-by-step lesson. This format uses AI covers and a truthful headline with the actual number of ideas. Existing tutorials remain unchanged.
