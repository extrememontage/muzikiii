#!/usr/bin/env bash
# Creates the git repository and pushes it. Create an EMPTY repository on GitHub first, then:
#   bash scripts/publish.sh https://github.com/youruser/yourrepo.git
set -euo pipefail
URL="${1:?Usage: bash scripts/publish.sh https://github.com/USER/REPO.git}"
[[ "$URL" =~ github\.com[:/]([^/]+)/([^/]+)$ ]] || { echo "That does not look like a GitHub URL"; exit 1; }
owner="${BASH_REMATCH[1]}"; repo="${BASH_REMATCH[2]%.git}"
bash scripts/set-repo.sh "$owner/$repo"
git init -q -b main 2>/dev/null || { git init -q; git checkout -q -b main; }
git add -A
git update-index --chmod=+x setup.sh install.sh docker/entrypoint.sh scripts/set-repo.sh scripts/publish.sh
git -c user.name="${GIT_AUTHOR_NAME:-$(git config user.name || echo Mziki)}" -c user.email="${GIT_AUTHOR_EMAIL:-$(git config user.email || echo mziki@example.org)}" commit -q -m "Initial commit: Mziki Library"
git remote add origin "$URL" 2>/dev/null || git remote set-url origin "$URL"
git push -u origin main
echo "Pushed. Next: enable GitHub Pages (Settings > Pages > Source: GitHub Actions) and watch the Actions tab."
echo "Live demo (after the Pages workflow runs): https://${owner}.github.io/${repo}/"
