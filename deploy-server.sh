#!/usr/bin/env bash
set -euo pipefail
DOMAIN=sophiaarthouse.com
ROOT=/var/www/sophiaarthouse/dist
CONF=/etc/apache2/sites-available/sophiaarthouse.com.conf
[[ $EUID -eq 0 ]] || { echo "Run with sudo or as root."; exit 1; }
[[ -s "$ROOT/index.html" ]] || { echo "Missing $ROOT/index.html. Clone the project in /var/www/sophiaarthouse first."; exit 1; }
apt-get update
apt-get install -y apache2 certbot python3-certbot-apache
if [[ ! -e "$CONF" ]]; then
cat > "$CONF" <<'APACHE'
<VirtualHost *:80>
    ServerName sophiaarthouse.com
    DocumentRoot /var/www/sophiaarthouse/dist
    <Directory /var/www/sophiaarthouse/dist>
        Options -Indexes +FollowSymLinks
        AllowOverride None
        Require all granted
        DirectoryIndex index.html
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/sophiaarthouse-error.log
    CustomLog ${APACHE_LOG_DIR}/sophiaarthouse-access.log combined
</VirtualHost>
APACHE
else
    echo "Existing virtual host retained: $CONF"
fi
a2ensite sophiaarthouse.com.conf
apache2ctl configtest
systemctl enable --now apache2
systemctl reload apache2
certbot --apache -d "$DOMAIN" --redirect
apache2ctl configtest
systemctl reload apache2
curl --fail --silent --show-error --head "https://$DOMAIN/"
echo "Installed: https://$DOMAIN/"
