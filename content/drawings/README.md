# Drawing library

Deploy from the Sophia Art House project root:

    php8.3 bin/install-drawing-library.php

The installation is non-destructive and repeatable. It creates the drawing_library table, imports all content/drawings/*.json manifests without overwriting previously edited classifications, and discovers existing downloadable inline images from database blog posts. Previously unknown images are flagged Unclassified; their real subjects must be classified in the admin. For an existing installation where the database user cannot create tables, import database/drawing-library.sql into the Sophia database as a database administrator, then run the installer.

The initial Māori-inspired catalog classifies 20 existing drawings into Animals (12), Plants (4), Nature (2), and Decorative designs (2). The specific subject is stored separately, and the style is Māori-inspired. Each record points to a single existing public file.

In Administration → Drawing library:
- Filter by category or subcategory, or search title, alt, subject and style.
- Edit classifications or upload/register another drawing, supplying its subject and alt text.
- See the articles in which a drawing appears, including drafts.
- Copy an image's Markdown into a post, or select drawings from a result page and create a new English Freebies draft with individual download links. Review the initial content, SEO title, cover, and any additional promotions before publishing.
- New downloadable inline images introduced by the article editor are registered automatically if the library is installed. Unclassified images are flagged for review rather than assigned invented subjects.

The library stores paths, not duplicate image files. Article usage is derived from current article content, so a reused drawing appears in multiple article usage lists. There is no automatic publication of new selections and no automatic generation of Pinterest covers or ZIP packs for these new drafts.
