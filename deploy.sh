#!/bin/bash
# cPanel "Deploy HEAD Commit" tarafından .cpanel.yml üzerinden çalıştırılır.
#  1) Depodaki dosyaları canlı siteye kopyalar (data/, .env, görseller, PDF, video'ya dokunmaz).
#  2) Canlı .htaccess'i EZMEZ: hosting'in eklediği satırlar (PHP sürümü vb.) korunsun diye
#     önce yedeğini alır, sonra yalnızca eksikse /en ve /ar kurallarını ekler (tekrar çalışsa da güvenli).
set -e
cd "$(dirname "$0")"
DEPLOYPATH="${DEPLOYPATH:-/home/defnemicgiyim/public_html}"
BACKUPDIR="${BACKUPDIR:-/home/defnemicgiyim}"

if [ -z "$SKIP_COPY" ]; then
  # -a DEĞİL: -a, public_html'in izin/sahip/grup bilgisini depo klasörününkiyle değiştirip siteyi 403'e düşürüyordu.
  rsync -rlt --chmod=D755,F644 --exclude='.git' --exclude='.gitignore' --exclude='.cpanel.yml' \
    --exclude='deploy.sh' --exclude='.htaccess' --exclude='htaccess-lang-rules.txt' ./ "$DEPLOYPATH/"
fi

HT="$DEPLOYPATH/.htaccess"
if [ -f "$HT" ]; then
  cp "$HT" "$BACKUPDIR/htaccess-yedek-$(date +%Y%m%d-%H%M%S)"
  # lang/ klasörü web'den okunamasın
  if ! grep -qF '|views|lang)' "$HT"; then
    perl -0pi -e 's/\(data\|lib\|middleware\|views\)/(data|lib|middleware|views|lang)/' "$HT"
  fi
  # /en ve /ar yönlendirmeleri: RewriteEngine On satırının hemen altına
  if ! grep -qF '(en|ar)/?$' "$HT"; then
    RULES="$(cat htaccess-lang-rules.txt)" perl -0pi -e 's/(RewriteEngine On[ \t]*\r?\n)/$1$ENV{RULES}\n/' "$HT"
  fi
else
  cp .htaccess "$HT"
fi

# Web sunucusunun okuyabilmesi için izinleri düzelt (403 "unable to read htaccess" olmasın)
chmod 755 "$DEPLOYPATH"
[ -f "$HT" ] && chmod 644 "$HT"
exit 0
