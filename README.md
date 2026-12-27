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
