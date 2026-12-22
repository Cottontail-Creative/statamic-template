# Releasing

Template changes are copied into newly created sites; they do not update existing sites.

1. Update `CHANGELOG.md` and select a strict semantic version. Changes requiring
   consumer code changes are major releases.
2. Use published kit releases (`^1.0.0`) with their Composer lock entry and an
   exact shared CI release tag (`@v1.0.0`). Validate dependency updates before release.
3. Run Composer install, audit, Pint, Pest, and the pnpm production build.
4. Verify the shared CI workflow passes on this revision and a fresh template copy.
5. Commit the changelog, then create and push the version tag. Never move a tag.

Tags are cut only after consumer validation.
