#!/usr/bin/env bash
# Run with: bash scripts/verify-git-integration.sh /absolute/disposable/parent
# Only the new temporary checkout and its local bare remote receive Git writes.
set -euo pipefail
source_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
proof_parent="${1:?Provide an absolute scratch directory}"
[[ "$proof_parent" == /* ]] || { echo 'Scratch directory must be absolute.' >&2; exit 1; }
mkdir -p "$proof_parent"
proof_root="$(mktemp -d "$proof_parent/git-proof.XXXXXX")"
git init --bare --initial-branch=main "$proof_root/remote.git"
git clone --no-hardlinks "$source_dir" "$proof_root/site"
cd "$proof_root/site"
git remote set-url origin "$proof_root/remote.git"
git config user.name 'Fixture editor'
git config user.email 'editor@example.invalid'
git config commit.gpgsign false
git config core.hooksPath /dev/null
touch .git/cottontail-git-proof
# Include the candidate proof files when verifying before their release commit.
mkdir -p tests/Integration
cp "$source_dir/tests/Integration/GitIntegrationTest.php" tests/Integration/
cp "$source_dir/config/statamic/git.php" config/statamic/git.php
cp "$source_dir/phpunit.xml" phpunit.xml
cp "$source_dir/composer.json" composer.json
cp "$source_dir/composer.lock" composer.lock
cat > users/editor@example.invalid.yaml <<'YAML'
id: 9eaf5920-d432-4ef6-9798-a38dd21e2128
name: Fixture editor
super: true
YAML
git add tests/Integration/GitIntegrationTest.php config/statamic/git.php phpunit.xml composer.json composer.lock users/editor@example.invalid.yaml
git commit -m 'Prepare disposable CP Git integration fixture'
git push --set-upstream origin main
herd composer install --prefer-dist --no-interaction
export GIT_PROOF_SITE="$proof_root/site" GIT_PROOF_REMOTE="$proof_root/remote.git"
export APP_ENV=testing APP_URL=http://localhost:8000 SITE_ENV=preview
export CP_ENABLED=true STATAMIC_PRO_ENABLED=true STATAMIC_STATIC_CACHING_STRATEGY=null
export STATAMIC_GIT_ENABLED=true STATAMIC_GIT_AUTOMATIC=true STATAMIC_GIT_PUSH=true
export STATAMIC_GIT_DISPATCH_DELAY=0 STATAMIC_GIT_QUEUE_CONNECTION=sync QUEUE_CONNECTION=sync
export STATAMIC_GIT_USER_NAME='Fixture editor' STATAMIC_GIT_USER_EMAIL=editor@example.invalid
herd php vendor/bin/pest tests/Integration/GitIntegrationTest.php --fail-on-warning
printf 'Proof checkout: %s\nBare remote: %s\n' "$proof_root/site" "$proof_root/remote.git"
