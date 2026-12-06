# Security Policy

## Scope

This policy covers:

* the official extensions, which are the `xExtension-*` directories of this repository;
* the extension list: [`generate.php`](generate.php), [`repositories.json`](repositories.json), and the [`extensions.json`](extensions.json) that it generates, which FreshRSS shows on its extensions page;
* the CI workflows of this repository.

FreshRSS itself, including its core extensions (*Custom CSS*, *Custom JS*) and the extension API (`Minz_Extension`, `p/ext.php`, hooks), is covered by the [security policy of FreshRSS](https://github.com/FreshRSS/FreshRSS/blob/edge/SECURITY.md).

### Third-party extensions

Third-party extensions are listed in the [README](README.md) and in the extension list shown by FreshRSS, but they are not maintained or reviewed here.
Report their vulnerabilities to their authors, following the security policy of their repository if they have one.

Report a third-party extension here (privately, as below) only when it is listed and:

* it is malicious, or
* its vulnerability is serious, and its author does not answer or does not fix it.

The maintainers may then remove the extension from `repositories.json` and from the README.
FreshRSS stops showing it in the extension list within about a day (the list is generated again when `repositories.json` changes, and FreshRSS caches it for 24 hours).
Delisting does not remove the extension from installations where it is already installed.

## Supported versions

Only the latest version of each official extension is supported, as found in its `metadata.json` on the `main` branch.
Official extensions are distributed from the `main` branch, so a fix is released when it is merged, with a new version in `metadata.json`.
Fixes are not backported to older versions.

An extension is supported on the FreshRSS versions that it declares compatible (`compatibility` in its `metadata.json`), preferably the [latest release of FreshRSS](https://github.com/FreshRSS/FreshRSS/releases/latest).
Vulnerabilities that only exist with an older FreshRSS version are fixed in FreshRSS, not in the extension.

## Reporting a vulnerability

Draft a [new security advisory](https://github.com/FreshRSS/Extensions/security/advisories/new) online (private vulnerability reporting is enabled on this repository).

If the vulnerability is in FreshRSS itself (including its core extensions and the extension API), report it to FreshRSS instead:
draft a [new security advisory there](https://github.com/FreshRSS/FreshRSS/security/advisories/new), and see [its security policy](https://github.com/FreshRSS/FreshRSS/blob/edge/SECURITY.md).

The guidance of FreshRSS about [AI-assisted security scanning](https://github.com/FreshRSS/FreshRSS/blob/edge/SECURITY.md#ai-assisted-security-scanning) also applies here.

## Contributing security fixes

As for FreshRSS, see [contributing security fixes](https://github.com/FreshRSS/FreshRSS/blob/edge/SECURITY.md#contributing-security-fixes): please open a public PR rather than using a private fork.

## Threat model

See [`threat_model.md`](threat_model.md) for what an extension is trusted to do, the vulnerabilities considered in scope, and examples of non-findings.
