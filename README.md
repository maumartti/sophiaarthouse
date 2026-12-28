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



### Pinterest planner (five Pins per day)

Open `/admin/pinterest.php` after signing in as an administrator. Select existing
catalogue previews and English published articles with real image covers, or
upload original JPEG, PNG or WebP images. Each Pin has an editable title, board,
description, destination and keywords. Review the text and ensure the
destination is ready before sharing. Do not advertise products or checkout that
are not available.

Choose a start date (tomorrow or later). Up to 150 distinct image URLs can be
scheduled per batch, at 09:00, 12:00, 15:00, 18:00 and 21:00 Cancún time.
The CSV includes the official Pinterest columns and UTC publication timestamps.
The browser converts WebP previews to JPEG for bulk import, using the existing
authenticated image-upload handler and writable public blog image directory.
Only upload images you can publish publicly. JPEGs are intentionally retained
after the draft is cleared or downloaded so scheduled Pins can fetch them.
The draft is stored in this browser, not in MySQL; no additional SQL import or
Pinterest API credentials are necessary.

Download the CSV and import it once in Pinterest Business → Settings →
Import content → Upload CSV. Confirm that Pinterest accepted the scheduled
Pins, then clear the draft and choose the next start date. Downloading a CSV
does not publish the Pins or confirm that Pinterest accepted them. The planner
does not track publication history across batches or generate new artwork.

Official format: https://help.pinterest.com/en/business/article/bulk-upload-video-pins
Run planner JavaScript tests with `node tests/pinterest-planner.test.cjs`.
On the real host validate PHP with `php8.3 -l dist/admin/pinterest.php` and
test a small batch before importing a full month.
