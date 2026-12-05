#!/usr/bin/env bash
# Deploy files to the hosting account over FTP/FTPS (GitHub Actions runner).
# Added 2026-12-05 after the hosting move to bdix15 (FlyPanel): the old SFTP
# endpoint no longer exists, deploys now use the deploy@ FTP account whose
# home directory is public_html itself, so repo paths map 1:1.
set -euo pipefail

: "${FTP_HOST:?missing FTP_HOST}"
: "${FTP_USER:?missing FTP_USER}"
: "${FTP_PASS:?missing FTP_PASS}"

if [[ $# -eq 0 ]]; then
  echo "usage: $0 <repo-relative-file> [more-files...]" >&2
  exit 2
fi

for f in "$@"; do
  if [[ ! -f "$f" ]]; then
    echo "missing file: $f" >&2
    exit 2
  fi
  url="ftp://${FTP_HOST}/${f}"
  if curl -sS --fail --ftp-pasv --ftp-create-dirs --ssl-reqd \
        --connect-timeout 20 --max-time 180 \
        -T "$f" --user "${FTP_USER}:${FTP_PASS}" "$url"; then
    echo "FTPS uploaded: $f"
  else
    echo "FTPS failed, retrying plain FTP: $f"
    curl -sS --fail --ftp-pasv --ftp-create-dirs \
          --connect-timeout 20 --max-time 180 \
          -T "$f" --user "${FTP_USER}:${FTP_PASS}" "$url"
    echo "FTP uploaded: $f"
  fi
done
