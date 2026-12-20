# Releasing

Template changes are copied into newly created sites; they do not update existing sites.

1. Update `CHANGELOG.md` and select a strict semantic version. Changes requiring
   consumer code changes are major releases.
2. After the kit and shared CI tags exist, replace the development kit constraint
   with `^0.1.0`, update its Composer lock entry, and use the exact `@v0.1.0` CI tag.
3. Run Composer install, audit, Pint, Pest, and the pnpm production build.
4. Verify the shared CI workflow passes on this revision and a fresh template copy.
5. Commit the changelog, then create and push the version tag. Never move a tag.

The initial release target is v0.1.0. Tags are cut only after consumer validation.
