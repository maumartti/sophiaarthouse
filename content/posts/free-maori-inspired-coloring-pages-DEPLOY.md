# 20 Free Māori-Inspired Coloring Pages to Print

This post contains 20 original AI-assisted nature-inspired designs, 5 promotional covers, and unique Pinterest metadata. The manifest uses the existing blog editor's individual image download syntax.

From the deployed project root:

    php8.3 -l app/blog-promotions.php
    php8.3 -l dist/journal/article.php
    php8.3 -l bin/publish-maori-coloring-pages.php
    php8.3 bin/publish-maori-coloring-pages.php

The publisher inserts the English Freebies article only if no post with the same slug exists; it never overwrites an edited article. It generates the ZIP of the 20 committed WebP files if needed (requires php8.3-zip). The logged-in administrator sees five small promotional previews below the post, each with a Pinterest Save link and distinct UTM content value; Pinterest still requires the user to review and save the Pin. Visitors see individual downloads and the complete pack, but not the admin-only promo area.

For another English article, add a matching manifest under content/posts with its slug, optional pack_path and pack_count, plus pinterest_covers entries (id, image, title, description, alt). Images must be valid public static assets allowed by cover_url(). Existing posts without promotional metadata are unaffected. No database migration is required. Automatic cover composition in the web editor is not included in this change.
