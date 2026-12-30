# Cover library
After pulling, run from the project root:

    php8.3 bin/install-cover-library.php

This creates only the blog_pinterest_cover_usage table and is safe to run again. If the application's database user cannot create tables, import database/cover-library.sql into the Sophia database as the database administrator instead.

Open Administration → Covers. The page discovers matching Pinterest cover manifests for published articles and includes each article's main image when it is not already one of the variants. New published posts and new manifest covers are discovered automatically. Cover identity is the original image path within its article; different articles can track the same artwork independently. Used state and timestamp persist in the database. The state is manually reversible and opening a Save on Pinterest link does not change it. Neither status action publishes a Pin.

Filter by article, usage status or text. Each thumbnail opens the original image; the article link goes to the post, and Save on Pinterest uses the per-cover title, description and destination with UTM attribution. Pending covers are listed before used ones. An administrator can mark a cover used or pending from the list; malformed keys or unpublished posts cannot be updated.
