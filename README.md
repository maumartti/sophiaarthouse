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
