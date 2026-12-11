# Release process

Stable releases use reviewed commits on `master`.

1. Merge tested changes into `master` through a reviewed pull request.
2. Check that every required CI job passes on `master`, that the changelog describes user-facing changes, and that the PHP minimum version and public API are consistent with SemVer.
3. Select **Actions → Release → Run workflow**, choose the `master` branch, and enter a new SemVer version without a `v` prefix (for example, `1.5.0`). Do not reuse a published tag.
4. The workflow runs the entire PHP test matrix and Composer validation before creating a GitHub release and matching Git tag.
5. Git tags are consumed automatically by Packagist when the repository's package hook is enabled. Check Packagist separately after the release: the workflow itself does **not** upload any artifact to Composer.
6. Verify `composer require sdk-generator/typed-array:1.5.0` (substitute the released version) using an isolated consumer project without a local repository override or a version alias. Verify that Composer resolves the same commit as the Git tag.

## Controls to configure in GitHub

Enable branch protection/rulesets for `master`: require pull requests and successful CI checks; restrict force pushes and branch deletion; consider required review. Add a protected GitHub environment called `release` and require reviewer approval for the publish job if your plan supports it.

The workflow requests write access only in the final release job; checks use read-only permissions. A manual release must still not be considered proof of publication on Packagist until the new package version appears there.

## Package identity

The package is published as `sdk-generator/typed-array`. It can satisfy a compatible requirement on the former name `typedarray/typedarray` when the new package is present in the dependency resolution. Update direct requirements to `sdk-generator/typed-array`. Both use the same `TypedArray` namespace.

Additive changes use a new minor release. Incompatible changes require a major release and a migration guide. The stable tag format is `X.Y.Z`, without a version prefix.
