#!/usr/bin/env bash
# AI-NOTICE:Schema-Version=0.1
# AI-NOTICE:License=AGPL-3.0-or-later
# AI-NOTICE:Author=pi0n00r
# AI-NOTICE:Scope=file

set -euo pipefail

root=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
version=$(sed -n 's:.*<version>\([^<]*\)</version>.*:\1:p' "$root/appinfo/info.xml")
build_dir="$root/build"
archive="$build_dir/calendar_dashboard-v${version}.tar.gz"

test -n "$version"
mkdir -p "$build_dir"
temp_dir=$(mktemp -d "$build_dir/.stage.XXXXXX")
trap 'find "$temp_dir" -depth -delete' EXIT
stage_dir="$temp_dir/calendar_dashboard"
mkdir -p "$stage_dir"

git -C "$root" archive --format=tar HEAD \
	| tar -xf - -C "$stage_dir"

tar --sort=name \
	--mtime='UTC 2026-01-01' \
	--owner=0 --group=0 --numeric-owner \
	-C "$temp_dir" \
	-czf "$archive" calendar_dashboard

sha256sum "$archive"

if [[ -f "$root/calendar_dashboard.key" && -f "$root/calendar_dashboard.crt" ]]; then
	openssl dgst -sha512 -sign "$root/calendar_dashboard.key" "$archive" \
		| openssl base64 -A > "$archive.sig"
	printf '\n'
	sha256sum "$archive.sig"
fi
