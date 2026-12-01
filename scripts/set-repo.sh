#!/usr/bin/env bash
# Replaces the GH_OWNER / GH_REPO placeholders in README.md and install.sh.
# Usage: bash scripts/set-repo.sh youruser/yourrepo
set -euo pipefail
slug="${1:-}"
[[ "$slug" =~ ^([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)$ ]] || { echo "Usage: bash scripts/set-repo.sh owner/repo"; exit 1; }
owner="${BASH_REMATCH[1]}"; repo="${BASH_REMATCH[2]}"
sed -i "s#GH_OWNER#$owner#g; s#GH_REPO#$repo#g" README.md install.sh
echo "Updated README.md and install.sh for $owner/$repo"
