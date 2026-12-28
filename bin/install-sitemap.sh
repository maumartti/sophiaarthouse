#!/usr/bin/env bash
set -euo pipefail
ROOT=/var/www/sophiaarthouse/dist
CONF=/etc/apache2/conf-available/sophia-sitemap.conf
[[ $EUID -eq 0 ]] || { echo 'Run as root or sudo.'; exit 1; }
[[ -s "$ROOT/sitemap" && -s "$ROOT/sitemap-index.xml" ]] || { echo 'Pull the project updates first.'; exit 1; }
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
cat > "$tmp" <<'APACHE'
<Directory "/var/www/sophiaarthouse/dist">
    <Files "sitemap">
        ForceType application/xml
    </Files>
</Directory>
APACHE
created=0
if [[ -e "$CONF" ]]; then
    cmp -s "$tmp" "$CONF" || { echo "Existing custom config at $CONF; review it before continuing."; exit 1; }
else
    install -m 0644 "$tmp" "$CONF"
    created=1
fi
enabled=0
if [[ ! -L /etc/apache2/conf-enabled/sophia-sitemap.conf ]]; then
    a2enconf sophia-sitemap
    enabled=1
fi
if ! apache2ctl configtest; then
    if [[ $enabled -eq 1 ]]; then a2disconf sophia-sitemap; fi
    if [[ $created -eq 1 ]]; then rm -f "$CONF"; fi
    exit 1
fi
systemctl reload apache2
curl --fail --silent --show-error --head https://sophiaarthouse.com/sitemap
echo 'Submit https://sophiaarthouse.com/sitemap in Google Search Console.'
