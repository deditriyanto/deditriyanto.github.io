#!/bin/sh
# Merakit paket untuk server kampus: website statis + bagian PHP.
# Pemakaian: sh server/rakit.sh <folder-tujuan>
set -eu
akar=$(cd "$(dirname "$0")/.." && pwd)
tujuan=${1:?tulis folder tujuan}
[ ! -e "$tujuan" ] || { echo "Folder $tujuan sudah ada."; exit 1; }
mkdir -p "$tujuan/public_html"
cp -R "$akar/server/aplikasi" "$tujuan/aplikasi"
rm -f "$tujuan/aplikasi/konfigurasi.php"
cp "$akar/server/PASANG.md" "$tujuan/"
cd "$akar"
cp -R index.html publikasi.html isi.js aset foto "$tujuan/public_html/"
cp -R server/publik/. "$tujuan/public_html/"
cd "$tujuan/public_html"
rm -f aset/sidik.js foto/BACA.txt
# Data mata kuliah kini di database, jadi dikeluarkan dari isi.js.
node -e '
const fs=require("fs");let s=fs.readFileSync("isi.js","utf8");
const a=s.indexOf("  kuliah: ["),b=s.indexOf("  // jenis: \"jurnal\"");
if(a<0||b<a)throw Error("bagian kuliah tidak ditemukan di isi.js");
fs.writeFileSync("isi.js",s.slice(0,a)+s.slice(b));'
sed -i 's/kuliah\.html/kuliah.php/g; s/obe\.html/obe.php/g' index.html publikasi.html
# Tautan lama kuliah.html#big-data tetap berfungsi.
cat > kuliah.html <<'H'
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Mata kuliah</title>
<noscript><meta http-equiv="refresh" content="0;url=kuliah.php"></noscript>
<script>location.replace('kuliah.php'+(location.hash.length>1?'?mk='+encodeURIComponent(decodeURIComponent(location.hash.slice(1))):''))</script>
</head><body><a href="kuliah.php">Mata kuliah</a></body></html>
H
echo "Paket siap di $tujuan"
