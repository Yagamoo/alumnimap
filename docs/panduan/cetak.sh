#!/bin/bash
# Cetak panduan menjadi PDF dengan Edge atau Chrome yang sudah terpasang. Jalankan dari Git Bash: bash docs/panduan/cetak.sh
cd "$(dirname "$0")" || exit 1
for b in "/c/Program Files/Google/Chrome/Application/chrome.exe" "/c/Program Files (x86)/Microsoft/Edge/Application/msedge.exe"; do [ -f "$b" ] && break; done
[ -f "$b" ] || { echo "Chrome atau Edge tidak ditemukan"; exit 1; }
sumber="file:///$(pwd -W | sed 's/ /%20/g')/panduan.html"; profil="$(mktemp -d)"; mkdir -p ../../public/panduan
cetak() { "$b" --headless=new --disable-gpu --no-first-run --user-data-dir="$(cygpath -w "$profil")" --no-pdf-header-footer --virtual-time-budget=10000 --print-to-pdf="$(cygpath -w "$(realpath -m "$2")")" "$1" 2>/dev/null; }
cetak "$sumber" ../PANDUAN-PENGGUNA.pdf
cetak "$sumber?umum" ../../public/panduan/panduan-alumnimap.pdf
rm -rf "$profil"; ls -l ../PANDUAN-PENGGUNA.pdf ../../public/panduan/panduan-alumnimap.pdf
