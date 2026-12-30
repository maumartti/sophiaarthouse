# Sophia Art House

English-language art gallery storefront preview. Static HTML, CSS and JavaScript with 9 collections, 24 sample artworks and an editorial journal. All artwork and displayed prices are illustrative, not actual artist listings or offers. No orders or payments are processed. Shopping bag and favorites stay in the visitor's browser. Contact, artist submissions and store policies remain informational placeholders.

## Ubuntu / Apache deployment

```sh
sudo -i
apt-get update
apt-get install -y git curl
cd /var/www
git clone https://github.com/maumartti/sophiaarthouse.git sophiaarthouse
bash /var/www/sophiaarthouse/deploy-server.sh
```

The domain's DNS A/AAAA records must point to the server and ports 80/443 must be reachable. The installer preserves any existing matching virtual host, creates an initial HTTP vhost when absent and obtains a Let's Encrypt certificate for the apex domain. It does not change other virtual hosts or install PHP or databases. For updates use `git -C /var/www/sophiaarthouse pull --ff-only`.

## Editing

The public website is in `dist/`. Use `catalog.json` to edit the catalog and run `python3 build.py` to regenerate the static HTML and data. Artwork assets are in `dist/assets/prints/`. The static output is committed so no build is necessary on the server.

## Before a commercial launch

Replace sample inventory with authorized artist listings and production-resolution artwork; confirm actual prices, sizes, shipping, taxes and returns; implement a real checkout, order system and contact workflow; review legal policies. Pages intentionally include noindex,nofollow until the catalog is ready for public indexing. Then update the generator, set canonical URLs, create a production sitemap and revise the robots directives.

### Multilingual & SEO build

The static site defaults to English at `/`. Spanish, Italian, French, German
and Portuguese have equivalent routes under `/es/`, `/it/`, `/fr/`,
`/de/` and `/pt/`. Each page contains its own language, localized metadata,
canonical URL and a language switcher; indexable pages contain reciprocal
hreflang, including x-default. Build using:

```sh
python3 -m venv .venv
. .venv/bin/activate
pip install -r requirements.txt
python3 build.py
```

Edit `catalog.json`, `seo_content.json` and the `*_locales.tsv` /
`translations.tsv` files, then rebuild. Artwork names are preserved across
languages; translated editorial and informational copy may be adapted rather
than literal. The committed `dist/` files are ready for Apache; no Python is
required on the live server. The sitemap intentionally includes the home,
collection, journal and about pages, but excludes preview product listings,
shop, cart, checkout, searches, favorites and other nonindex pages. Only
publish real offer/product structured data when actual authorized works,
price, availability and checkout are confirmed. Review translations and
legal policies before accepting orders.

### Botanical Archive

The home page now features the Vintage Botanical Prints collection at
`/collections/vintage-botanical-prints/` (all six locales). New artwork is
AI-generated and provided as web-resolution previews, not print-ready masters
or historical originals. Print samples and production-resolution artwork,
supplier, materials and delivery must be confirmed before enabling sales.
The lavender plate uses portrait 2:3 sizing; the other new prints are square.

### Digital botanical series
Six original AI-generated botanical illustrations now have localized, indexable gallery preview pages. The preview pages show a digital download concept, priced at USD 6.99 each, without an active offer, checkout or downloadable master. WebP previews are 640 × 960 pixels. The /products/ paths used in Pinterest redirect to the canonical /art/ pages. The full-resolution digital files and commerce must be prepared separately before accepting orders.

## PHP backend: installation (blog, accounts and newsletter)

The original static storefront remains in dist/. The PHP backend adds new database-backed Journal posts without replacing the existing three guides, an admin dashboard, user accounts, Google sign-in and opt-in newsletter. The database also prepares digital products, packs, carts, orders, payments, private download grants, and optional paid subscriptions. **Paid checkout, billing and download fulfillment are not active** until a provider and real printable masters are configured. Six existing digital previews are seeded as drafts at USD 6.99.

### First installation

1. Import `database/sophiaarthouse.sql` into the existing MySQL/MariaDB database `sophiaarthouse` (e.g. select the database in phpMyAdmin and import). It does not drop tables or create default passwords. Alternatively, as a database operator: `mysql -u YOUR_EXISTING_DB_USER -p sophiaarthouse < database/sophiaarthouse.sql`.
2. From the project directory run `sudo bash bin/install-backend.sh`. The default PHP version is 8.3; set `PHP_VERSION=8.4` if your matching CLI/FPM and socket are installed. The installer validates PHP syntax, scopes its PHP-FPM/rewrite configuration to Sophia's matching Apache virtual hosts, and prompts for the existing database username/password on the first run. It stores credentials outside the document root in `/etc/sophiaarthouse/config.php`; never commit credentials. It checks database connectivity and the users table. If the existing DB user lacks grants to the new database, a privileged database operator must grant this database's required privileges or use a dedicated MySQL user.
3. Create an initial admin without default credentials: `sudo php8.3 bin/admin.php YOUR_EMAIL`. It prompts for a password or promotes an existing active, verified account after confirmation. Never pass a password as a command-line argument.
4. Open https://sophiaarthouse.com/admin/ to manage posts and see user/newsletter lists. Public posts are at `/journal/post/slug/`, or localized under `/es/journal/post/slug/`, etc. The dashboard uses an English UI. Posts independently support six languages, and translation group UUIDs connect translated articles via hreflang. The existing static site remains in six languages.

### Google and email configuration

- In Google Cloud Console, configure an OAuth Web application with the authorized redirect URI exactly `https://sophiaarthouse.com/account/google-callback.php`. Add its client ID and secret to `/etc/sophiaarthouse/config.php` (the installer prompts for them). Google uses email/profile/OpenID scopes only. An existing password account must be signed into before connecting its matching Google email. No credentials are stored in Git.
- To enable email/password registration, password resets and newsletter double opt-in, configure the PHP-FPM host's sendmail-compatible transport and a verified sender. Then set `mail_enabled` to true and `mail_from` to the sender in the private config. Test actual email delivery. Do not enable the setting until the transport works.
- Links: `/account/`, `/newsletter/`, `/admin/`, `/sitemap-blog.php`. Keep public previews separate from future print masters in `private-downloads/` outside the web root. Change the account/privacy notice and store terms as needed before commercial launch.

### Publishing

Write a draft from Admin → New post; choose a language, title, slug, cover image, excerpt, category, content and SEO fields. The editor supports plain paragraphs, ## headings, ### subheadings, **bold** and bullet lines. Publish to make it visible in the Journal, home page and blog sitemap. A later static rebuild with `python3 build.py` retains the PHP files and the existing JS/CSS integration. New posts do not require rebuilding or Git commits.

### Smoke checks on the actual server

After import and setup, verify the admin password login, draft vs published post in Journal, localized post URL, sitemap, image upload, account email verification/reset, Google callback, and newsletter confirmation/unsubscribe. Ensure only the actual site's PHP handler is changed. Existing catalog previews are not automatically sold; their live static storefront remains unchanged.



### Pinterest planner (seven Pins per day)

Open `/admin/pinterest.php` as an administrator. Select catalogue previews,
published English articles, uploaded original artwork, or images from the AI
gallery. Each Pin has an editable title, board, description, destination and
keywords. Review the image and text before publishing. Never advertise products
or checkout that are not available.

Choose a start date (tomorrow or later). Schedule **196 Pins over 28 days**
at 08:00, 10:00, 12:00, 15:00, 17:00, 19:00 and 21:00 Cancún time, keeping
each CSV below Pinterest's 200-Pin bulk upload limit. The timestamps in the
CSV are UTC. The browser converts WebP artwork previews to public JPEGs;
only upload images you are permitted to publish. The draft is stored in the
current browser. Public JPEGs are retained so scheduled Pins can fetch them.

Download and upload the CSV once via Pinterest Business → Settings →
Import content → Upload CSV. Confirm that Pinterest accepted the schedule,
then clear the draft and choose the next batch's start date. The system does
not publish until Pinterest accepts the CSV. It does not automatically track
publication history across batches.

#### Optional AI image generation

OpenAI API charges separately from a ChatGPT subscription. The generator
uses `gpt-image-2.6-flare`, 1024 × 1536 JPEG output, one image per request.
Configure a restricted, funded OpenAI API project and run interactively:

```sh
cd /var/www/sophiaarthouse
sudo php8.3 bin/configure-pinterest-ai.php
```

Enter the OpenAI key at the hidden prompt. The key is kept at
`/etc/sophiaarthouse/pinterest-ai.php` with root:www-data permissions, and private
gallery records live in `/var/lib/sophiaarthouse/pinterest-ai`. There is no local
daily generation limit; existing configuration keys named `daily_limit` are
ignored. The existing `rate_limits` database table atomically counts each API
attempt, including failed or timed-out requests, for current-day usage tracking.
No schema migration is needed. Provider rate limits, billing and credits still
apply. Never commit or share keys.

In the admin, select an art theme and Pinterest search focus, propose seven
subjects or write your own, choose a public destination URL and quality,
then explicitly confirm generation. The artwork is saved as a public JPEG and recorded privately. Select whether the artwork, mockup, or both are added to the draft with editable English metadata.
The latest 300 generated images are available in the library. If a request
times out, check the gallery and OpenAI usage before trying again; there are
no automatic retries. If the PHP-FPM/Apache request times out too early,
review the Sophia-specific proxy and execution timeouts before increasing
them. Generation can take considerably longer than a normal page load.

Search focus choices use the owner-supplied Pinterest search research:
wall art (1.3M), wall art prints (109K), wall art living room (98K),
wall art painting (41K), wall art above bed (7.4K), wall art funky (4.1K),
and wall art living room decor ideas (3.1K). These are unverified directional
search estimates, not guaranteed traffic. The 3D Warehouse query was excluded
because it is unrelated to Sophia Art House. Room-related terms are used on the living-room mockup when relevant; standalone art uses relevant artwork keywords.

Official CSV format: https://help.pinterest.com/en/business/article/bulk-upload-video-pins
Image API docs: https://developers.openai.com/api/docs/guides/image-generation

Run offline checks (no billable calls):

```sh
node tests/pinterest-planner.test.cjs
php8.3 -l app/pinterest-ai.php
php8.3 -l dist/admin/pinterest.php
php8.3 -l bin/configure-pinterest-ai.php
php8.3 tests/pinterest-ai.test.php
```

Before generating larger batches, test one image with your actual OpenAI
credentials, verify the JPEG is publicly reachable, review the metadata, and
import a small scheduled CSV in Pinterest Business.


### Pinterest artwork and mockup options

In /admin/pinterest.php, select Artwork + mockup (default), Artwork only, or Mockup only.
One artwork is created by one paid API request at the selected quality. The browser
composites the saved artwork in an original living-room template at 1024 × 1536 and
stores the result with the artwork in the library. No extra image API request is made.
The planner supports a living room and a bedroom. Standalone art uses relevant print keywords; room mockups use terms appropriate to their visual setting.
Use Create / add mockup on a saved standalone artwork if composition is interrupted.
The pair schedule keeps both variants on separate days, with at most seven Pins per
day and 196 Pins per 28-day CSV. Existing API settings and database tables are unchanged.
Review all Pins, follow Pinterest's applicable labeling requirements, and import the
CSV manually in Pinterest Business. No publishing happens merely by creating images.

### Subject suggestions, automatic boards, permissions and analytics

Select Auto to mix suitable artwork themes and classify each subject into a relevant
Pinterest board, or set a single theme manually. Generate 7 subjects fills the text
box locally and consumes no API credit. The artwork button shows the exact request
and Pin count before confirmation. Botanical drawing and black-and-white botanical
illustration are separate themes. Room mockups use related living-room or bedroom decoration boards.
Only target keywords that describe the image; unrelated wedding, tattoo, or fashion
keywords are not added. The generated CSV includes the board and scheduled UTC date.

To repair storage permissions without changing your API key:

```sh
cd /var/www/sophiaarthouse
sudo php8.3 bin/configure-pinterest-ai.php --repair-storage
```

The public image folder and private gallery are validated before billable requests.
The planner still requires manual CSV import in Pinterest Business. Start with a
single Medium test artwork and review actual OpenAI usage before generating batches.

Google Tag Manager container GTM-T52Z7N5G is included once in the head of public
static pages and dynamic journal articles. Configure and publish a GA4 tag inside
the container, then verify with Tag Assistant and Analytics real-time reports.
Private authenticated pages do not get analytics tracking by default.

### Publish selected Pinterest art as a catalog preview

Run once after updating the repository:
```sh
cd /var/www/sophiaarthouse
php8.3 bin/install-product-previews.php
```
If the application database user cannot create tables, import
database/pinterest_product_previews.sql into the same database with phpMyAdmin
and reload the Pinterest administrator. Use **Add to shop · $6.99** on a saved
standalone generated artwork. This creates a single draft product in the
existing products table and explicitly publishes only its public preview.
No checkout, paid offer, or digital asset is enabled. Associated living-room and bedroom mockups appear below the original artwork when present. Generated previews appear in
Shop, New Arrivals, their relevant existing collections and the latest
artworks on the homepage. Initially the generated title/description is English;
existing translated static catalog pages remain unchanged.
A published preview has its own indexable URL and is listed in
/sitemap-products.php. In the Pinterest draft, artwork/mockup links pointing
to the home page change to the product URL, but custom destinations and
already exported or published Pins are not changed.

Choose today's date to reveal a delay selector of 3–24 hours (default 3).
The first Pin is scheduled that many hours from CSV download in Cancún time
(rounded up to the next minute). Remaining available time slots follow it,
with seven Pins per day at most. If the delay crosses midnight, the first
Pin will be scheduled after midnight. Import the CSV shortly after downloading.
Future start dates retain the regular fixed-hour schedule.

### Bedroom mockup

In the Pinterest generator select Mockup room: Auto, Living room, Bedroom,
or Both rooms. Auto chooses the bedroom for the wall-art-above-bed search
focus and the living room otherwise. Artwork + both rooms creates three
Pins from one paid artwork request, placing all three on different days.
Use Create bedroom mockup on existing saved artworks without another API
request. Bedroom mockups target Bedroom Wall Art and wall art above bed,
and each room version also appears on the published product preview.
Existing living-room mockups retain their IDs and URLs. No new SQL migration.

### Combined sitemap for Google Search Console

Submit `https://sophiaarthouse.com/sitemap`. This XML sitemap index references
the existing multilingual static page sitemap, published blog posts and
published dynamic product previews. The PHP child sitemaps remain live and
do not need to be rebuilt as posts or products are published. The equivalent
`/sitemap-index.xml` is available as a conventional XML URL.

After pulling the changes, configure Apache to serve the extensionless
URL with the XML content type:

```sh
cd /var/www/sophiaarthouse
git pull --ff-only
sudo bash bin/install-sitemap.sh
```

The installer only adds a content-type directive scoped to the Sophia public
directory; it leaves other virtual hosts and PHP settings untouched.

### Free Valentine coloring page set by email

The English Journal article offers all ten PNG pages together. On the server after pulling, run:

```sh
python3 bin/build-valentine-pack.py
php8.3 tests/blog-inline-images.test.php
php8.3 bin/publish-valentine-coloring-pages.php
```

The ZIP is built under `private-downloads/`, outside the document root, from the committed PNGs. It must be readable by PHP-FPM. The form is disabled until the ZIP exists and `mail_enabled` plus a valid `mail_from` are configured. The configured email transport delivers a signed 30-day link and, for unconfirmed addresses, a separate newsletter confirmation link. Only confirmed newsletter subscribers receive later marketing messages. The publisher updates an unchanged older version of this article without duplicating it; manually edited versions are preserved for admin editing.

### Freebies resource hub

Run `php8.3 bin/install-freebies.php` once after deploying to create the Blog category and link the existing Valentine article. Future English Journal posts published under the **Freebies** category appear automatically at `/freebies/`. The hub is listed in the blog sitemap and links to each article's own download or signup flow. The category does not automatically implement a new email download pack; configure the delivery for each new resource before publishing.

### Pinterest-generated Freebies collections

From `/admin/pinterest.php?mode=planner`, choose a Freebies & printables content type, generate 1–7 original pages and review them. Freebies use one paid request apiece and never create room mockups or paid products. With 1–7 unpublished freebie designs in the batch, enter a collection title and press Create Freebies draft. Review and publish the article in the blog editor; reload the Pinterest planner to replace default Freebies hub URLs with the specific published article. Freebies are collected in the existing `Freebies` category and use the email signup form; each downloadable ZIP contains all selected JPEG pages. This requires PHP's ZipArchive extension (`php8.3-zip` on Ubuntu with PHP 8.3) and configured site email delivery; the download form remains disabled if not available. Existing Valentine and paid-art workflows are unchanged. The generated page sizes are 1024 × 1536, suitable for fit-to-page casual coloring; verify designs before publishing.

## Pinterest collection studio

The Pinterest admin tab now opens the coloring collection studio. The original CSV planner remains at `/admin/pinterest.php?mode=planner`.

Install on an existing server:

```sh
cd /var/www/sophiaarthouse
sudo apt install php8.3-gd php8.3-zip fonts-dejavu-core librsvg2-bin
sudo php8.3 bin/install-pinterest-collections.php
sudo systemctl restart php8.3-fpm
```

The existing Pinterest OpenAI key is reused. The project needs access to the configured image model and GPT-6.1 Terra (Responses API). The studio uses one text-generation request, plus one image request per sheet. Five promotional layouts and the ZIP are composed locally. Confirm the existing drawing library and Pinterest storage are installed; setup errors are displayed before paid generation. The SQL migration can also be applied directly via phpMyAdmin.

A collection persists after each request. Keep the browser open for automatic progression, or resume from history. Do not retry an apparently interrupted billable request without checking saved progress. Grid slicing is approximate: inspect every drawing, especially with nine per sheet. Upscaling does not restore detail. Draft publication registers a free printable article, with individual downloads, five covers, and the ZIP via an endpoint that only serves published collections. Pins are not automatically posted to Pinterest. Generated source images are publicly accessible by their random-looking URLs even before article publication; drafts and ZIPs are not publicly listed.

### Covers — daily recommendations

The Covers admin tab opens on Recommended today. One unused cover per published article is eligible at a time. The first pin is eligible on the article's publication date; after marking a pin used, the next eligible day is derived from that article's most recent used timestamp: 3–10 days after the first pin, 5–12 after the second, and 10–20 after the third and subsequent pins. The pseudo-random delay and cover choice are stable across reloads; dates use the Cancún time zone. Overdue recommendations remain until marked used. Pending shows future scheduled covers and the next recommended date. The existing cover usage table is reused, including existing historical pins; no new migration is needed. This is a recommendation tool, not an automatic Pinterest publisher.

Run the no-API/no-database scheduling unit tests with `php8.3 bin/test-cover-recommendations.php`.

### Nine Pinterest cover templates

Install the lightweight SVG renderer on the hosting server (no database migration):

```sh
sudo apt install -y librsvg2-bin fonts-dejavu-core
```

PHP must allow `proc_open` and GD PNG decoding. The studio chooses five different templates from nine layouts, with twenty curated color palettes plus a fixed monochrome palette for Aesthetic Ink. By default the first cover cannot repeat a first template from the preceding three generated articles (including existing drafts). The Primary cover design picker can explicitly override that rule for the first cover; the other four remain automatic and unique. Remaining selections prioritize the four layouts absent from the immediately preceding five-cover post; exact color template/palette pairs are excluded from the previous three posts. Aesthetic Ink keeps its fixed black-and-white palette, displays the actual collection count in large rounded outline type above COLORING, PAGES, Aesthetic and the actual subject, without a FREE label, then three real drawings. The Nunito and Caveat fonts are bundled under their SIL Open Font Licenses and loaded via a renderer-specific Fontconfig file; no system font installation is required. Crisp outlines are painted behind the white letter fills to avoid internal join marks. Its render is grayscale and does not receive color enhancements. The generated article's primary cover is always the first selected design. Style and palette IDs are saved inside each collection's existing promotional manifest. Legacy manifests remain valid. Local SVG rendering uses the real drawings and does not make additional paid image API calls.

Run `php8.3 bin/test-pinterest-collections.php` for no-API selection tests.

### Optional cover enhancements

Before generating a collection, the white **Cover enhancements** panel lets you enable a red rounded download button with matching red border, a partially colored example, and a promotional sticker. The download and sticker text can be selected manually or varied automatically. The recommended mix assigns two red CTA covers, one colored-preview cover, one sticker cover and one classic cover to random positions; disabled enhancements leave classic covers. Choose **All color covers** to apply every enabled option to each color design. Aesthetic Ink is intentionally classic black and white; in balanced mode the enhancements are assigned to the other four if it is selected. The CTA replaces the original callout at its template-specific location, and the sticker shares that reserved area when both are enabled.

The color example is produced locally from a real drawing using enclosed-region coloring. The original printable images and ZIP remain black and white. If no drawing on the selected cover has suitable enclosed areas, the preview is skipped and the review screen indicates that. No extra API calls, new software packages, database migrations, or edits to existing published collections are required. Settings and the applied options are persisted using the existing JSON fields.

After pulling the code, run `php8.3 bin/test-pinterest-collections.php` to verify the choices and cover enhancements without API calls.
