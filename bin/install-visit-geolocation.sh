#!/usr/bin/env bash
# Install/update a local IP-to-country database. No visitor IPs leave the server.
set -euo pipefail
[[ $EUID -eq 0 ]] || { echo 'Run as root or sudo.' >&2; exit 1; }
if ! command -v mmdblookup >/dev/null || ! command -v curl >/dev/null || ! command -v gzip >/dev/null; then
  apt-get update
  apt-get install -y mmdb-bin curl ca-certificates gzip
fi
dest=/usr/local/share/sophiaarthouse/geoip
install -d -o root -g root -m 0755 "$dest"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
downloaded=0
for month in "$(date -u +%Y-%m)" "$(date -u -d "$(date -u +%Y-%m-01) -1 day" +%Y-%m)"; do
  url="https://download.db-ip.com/free/dbip-country-lite-${month}.mmdb.gz"
  if curl --fail --location --silent --show-error --connect-timeout 15 --max-time 180 "$url" -o "$tmp/country.gz" \
    && gzip -t "$tmp/country.gz" \
    && gzip -dc "$tmp/country.gz" > "$tmp/country.mmdb" \
    && mmdblookup --file "$tmp/country.mmdb" --ip 8.8.8.8 country iso_code | grep -Eq '"[A-Z]{2}"'; then
    downloaded=1
    break
  fi
done
[[ "$downloaded" == 1 ]] || { echo 'Could not obtain a valid DB-IP country database; existing database left unchanged.' >&2; exit 1; }
# Replace atomically so active PHP requests never open a partial file.
install -o root -g root -m 0644 "$tmp/country.mmdb" "$dest/.dbip-country-lite.mmdb.new"
mv -f "$dest/.dbip-country-lite.mmdb.new" "$dest/dbip-country-lite.mmdb"
echo 'Country lookup database ready:'
mmdblookup --file "$dest/dbip-country-lite.mmdb" --ip 8.8.8.8 country iso_code
echo 'Re-run this script periodically (e.g. monthly) to keep country data current.'
