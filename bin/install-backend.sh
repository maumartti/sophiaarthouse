#!/usr/bin/env bash
set -euo pipefail
ROOT=/var/www/sophiaarthouse
PHP_VERSION="${PHP_VERSION:-8.3}"
[[ "$PHP_VERSION" =~ ^[0-9]+\.[0-9]+$ ]] || { echo 'Invalid PHP_VERSION'; exit 1; }
PHP_BIN="php$PHP_VERSION"
SOCKET="/run/php/php$PHP_VERSION-fpm.sock"
[[ $EUID -eq 0 ]] || { echo 'Run as root or sudo.'; exit 1; }
[[ -f "$ROOT/dist/index.html" && -f "$ROOT/app/bootstrap.php" ]] || { echo "Project missing at $ROOT. Run git pull first."; exit 1; }
command -v "$PHP_BIN" >/dev/null || { echo "Install PHP $PHP_VERSION and extensions: apt install php$PHP_VERSION-cli php$PHP_VERSION-fpm php$PHP_VERSION-mysql php$PHP_VERSION-curl php$PHP_VERSION-mbstring"; exit 1; }
"$PHP_BIN" -r 'foreach(["pdo_mysql","curl","mbstring","fileinfo","iconv"] as $e){if(!extension_loaded($e)){fwrite(STDERR,"Missing PHP extension: $e\n");exit(1);}}'
find "$ROOT/app" "$ROOT/bin" "$ROOT/dist/account" "$ROOT/dist/admin" "$ROOT/dist/newsletter" "$ROOT/dist/journal" "$ROOT/dist/blog-api" "$ROOT/dist/art" "$ROOT/dist/catalog-api" -type f -name '*.php' -print0 | xargs -0 -n1 "$PHP_BIN" -l
"$PHP_BIN" -l "$ROOT/dist/sitemap-blog.php"
"$PHP_BIN" -l "$ROOT/dist/sitemap-products.php"
systemctl enable --now "php$PHP_VERSION-fpm"
[[ -S "$SOCKET" ]] || { echo "Missing PHP-FPM socket: $SOCKET"; exit 1; }
install -d -m 0750 -o root -g www-data /etc/sophiaarthouse
if [[ ! -e /etc/sophiaarthouse/config.php ]]; then
  "$PHP_BIN" "$ROOT/bin/configure.php"
fi
chown root:www-data /etc/sophiaarthouse/config.php
chmod 640 /etc/sophiaarthouse/config.php
install -d -m 0755 -o root -g root "$ROOT/dist/uploads"
install -d -m 0755 -o www-data -g www-data "$ROOT/dist/uploads/blog"
install -d -m 0750 -o root -g www-data "$ROOT/private-downloads"
# Only Sophia's virtual hosts receive this include. Other sites retain their PHP handlers.
INCLUDE=/etc/apache2/sophiaarthouse-backend.inc
BACKUP=$(mktemp -d /root/sophia-apache-backup.XXXXXX)
if [[ -f "$INCLUDE" ]]; then cp -p "$INCLUDE" "$BACKUP/backend.inc"; fi
cat > "$INCLUDE" <<APACHE
<Directory "$ROOT/dist">
    Options -Indexes +FollowSymLinks
    AllowOverride None
    Require all granted
    DirectoryIndex disabled
    DirectoryIndex index.php index.html
    <FilesMatch "\.php\$">
        SetHandler "proxy:unix:$SOCKET|fcgi://localhost/"
    </FilesMatch>
    RewriteEngine On
    RewriteRule ^(?:(es|it|fr|de|pt)/)?journal/post/([a-z0-9-]+)/?\$ journal/article.php?lang=\$1&slug=\$2 [END]
</Directory>
<Directory "$ROOT/dist/uploads">
    Options -Indexes -ExecCGI
    AllowOverride None
    <FilesMatch "(?i)\.(php[0-9]?|phtml|phar|cgi|pl|sh|shtml)\$">
        Require all denied
    </FilesMatch>
</Directory>
APACHE
# Insert the include only into enabled vhosts whose server name and DocumentRoot match Sophia.
python3 - "$BACKUP" "$ROOT" <<'PY'
import re,sys,pathlib,shutil
backup,root=pathlib.Path(sys.argv[1]),sys.argv[2]
include='    IncludeOptional /etc/apache2/sophiaarthouse-backend.inc\n'
files={p.resolve() for p in pathlib.Path('/etc/apache2/sites-enabled').glob('*.conf')}
matched=0
for p in sorted(files):
    original=p.read_text()
    def replace(m):
        global matched
        v=m.group(0)
        if not re.search(r'^\s*ServerName\s+sophiaarthouse\.com\s*$',v,re.M|re.I):
            return v
        if not re.search(r'^\s*DocumentRoot\s+"?'+re.escape(root+'/dist')+r'"?\s*$',v,re.M):
            return v
        matched+=1
        if include.strip() in v: return v
        return re.sub(r'(?i)</VirtualHost>',include+'</VirtualHost>',v,count=1)
    changed=re.sub(r'<VirtualHost\b[^>]*>.*?</VirtualHost>',replace,original,flags=re.S|re.I)
    if changed!=original:
        shutil.copy2(p,backup/p.name)
        p.write_text(changed)
if not matched:
    raise SystemExit('No Sophia Art House virtual host with the expected DocumentRoot found; stop.')
print(f'Matched Sophia virtual hosts: {matched}')
PY
a2enmod proxy proxy_fcgi rewrite >/dev/null
if ! apache2ctl configtest; then
  echo "Apache configuration invalid. Restoring matching vhosts from $BACKUP."
  for f in "$BACKUP"/*.conf; do [[ -f "$f" ]] && cp -p "$f" "/etc/apache2/sites-available/$(basename "$f")"; done
  if [[ -f "$BACKUP/backend.inc" ]]; then cp -p "$BACKUP/backend.inc" "$INCLUDE"; else rm -f "$INCLUDE"; fi
  apache2ctl configtest
  exit 1
fi
systemctl reload apache2
echo 'Backend installed. Create your admin:'
echo "  $PHP_BIN $ROOT/bin/admin.php your-email@example.com"
echo 'Google OAuth redirect URI: https://sophiaarthouse.com/account/google-callback.php'
echo 'Admin: https://sophiaarthouse.com/admin/'
