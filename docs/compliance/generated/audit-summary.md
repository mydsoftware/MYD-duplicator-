# Generated upstream inventory

- Generated UTC: 2027-01-01T15:08:11Z
- Upstream: Duplicator Lite 5.3.1
- Third-party package roots identified: 19/19
- Package licenses verified from local evidence: 0/19
- Static assets inventoried: 167
- Assets with license evidence from bundled header: 10/167

## Interpretation

This is a reproducible filesystem baseline, not a complete legal clearance. The snapshot contains no reliable package lock/manifest with exact versions for the prefixed packages. Versions are therefore not guessed. Missing LICENSE files do not mean a package has no license; they mean its exact source version and license must be matched against the corresponding upstream release.

The main plugin declares GPL-2.0-or-later. The bundled Font Awesome header declares code MIT, icons CC BY 4.0 and fonts SIL OFL 1.1. The inventory maps CSS files under its CSS folder to MIT and webfont files to OFL-1.1; this evidence is not generalized to other graphics or bundles.

## Remaining compliance work

1. Resolve exact upstream version/commit for every vendored package.
2. Verify package licenses against the exact resolved versions and retain notices.
3. Decompose minified bundles and identify all embedded third-party assets.
4. Generate and compare SBOM from the final release archive.
5. Obtain legal review of distribution obligations before commercial release.
