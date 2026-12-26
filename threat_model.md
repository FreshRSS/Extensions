# FreshRSS extensions threat model

This repository contains the official extensions of [FreshRSS](https://github.com/FreshRSS/FreshRSS), and the extension list shown by FreshRSS.
This document complements the [threat model of FreshRSS](https://github.com/FreshRSS/FreshRSS/blob/edge/docs/threat_model.md), which applies to extensions as well: its trust boundaries, attack surfaces, severity guide, testing and reporting rules, and non-findings.
Only what is specific to extensions is described here.
See the [security policy](SECURITY.md) for the scope and how to report.

## What an extension is trusted to do

An extension is PHP and JavaScript code running inside FreshRSS, with the same privileges as FreshRSS itself.
FreshRSS cannot sandbox it: an extension can read and write the database, `data/` (including other users’ data and the configuration), and anything the web server user can access.
It can also add controllers or replace core ones, change articles through hooks, add scripts and styles to every page, change the Content Security Policy (CSP), and make network requests.

| Aspect | System extension | User extension |
| --- | --- | --- |
| Installed by | The operator, by copying it into `./extensions/` (FreshRSS has no upload in its interface) | Same |
| Enabled and configured by | An administrator, for the whole instance | Each user, for themselves |
| Runs for | Every request, including anonymous visitors (e.g. the login page), the APIs, and the CLI | The requests and feed refreshes of the users who enabled it, including the Google Reader API |

So an extension’s code is trusted as much as core, and installing an extension is the operator’s decision.
What is in scope is how the extension handles input that it does not control, listed in [attackers](#attackers), and whether it keeps the guarantees of FreshRSS:

| Area | An extension must |
| --- | --- |
| **Users** | Keep each user’s data private. A user extension runs with the privileges of the server, so it must store per-user data with the user-file API (`saveFile()`, `getFile()`, served by `extension/serve` only to that logged-in user), not in shared directories. |
| **Static files** | Keep `static/` for public assets: `p/ext.php` serves files of allowed types (such as `.js`, `.css`, `.svg`, images) in the `static/` directory of every installed extension, without login, even when the extension is disabled. |
| **Requests** | Not change state on `GET`: FreshRSS checks the CSRF token of `POST` requests, not of `GET` ones. Check access in its controllers and AJAX endpoints (`FreshRSS_Auth::hasAccess()`, admin for system settings). |
| **Output** | Escape for the context of every output. `Minz_Request::paramString()` HTML-encodes by default, database `VARCHAR`/`TEXT` fields are stored HTML-encoded, but JSON `attributes` are not: a value that core prints as HTML (such as the `thumbnail` attribute) must be stored the way core stores it. HTML added to articles by hooks after FreshRSS sanitized them is not sanitized again. In JavaScript, decoded text (`textContent`, `dataset`) must be escaped again, quotes included, before going into `innerHTML` or attributes. |
| **CSP** | Keep the CSP of FreshRSS (no `'unsafe-inline'` or `'unsafe-eval'`), and only allow the hosts it needs, on the pages that need them. Remember that API clients get no CSP from FreshRSS: HTML that an extension adds to articles reaches them as is. |
| **Embeds** | Restrict the hosts of embedded frames to the services it supports, and `sandbox` them like FreshRSS does for iframes in articles. |
| **Network** | Use the HTTP client of FreshRSS (`FreshRSS_http_Util::httpGet()`), which applies the SSRF protections (internal hosts refused unless in `internal_host_allowlist`), the proxy and cURL options of the instance, and limits the protocols. Not use cURL or `file_get_contents()` directly on URLs from feeds or users. |
| **Authentication** | When it changes the login, keep the checks of FreshRSS: disabled users and empty passwords refused, the same failure log message (with IP address) and HTTP status, so that tools like fail2ban still work. |
| **Secrets** | Keep API keys and other secrets out of static files, JavaScript variables, logs, and pages of other users. Ask for reauthentication before showing or changing instance-wide secrets. |
| **Third parties** | Only send data to the services it declares in its README (e.g. an image proxy, a captcha or LLM provider), and only those configured by the user or administrator. |

## Attackers

| Attacker | What they control | Examples |
| --- | --- | --- |
| **Feed authors** | Article content, titles, authors, links, enclosures, thumbnails, feed names | Extensions changing articles (e.g. embedding videos), showing them in another layout (grid, highlighting), or sending them elsewhere (webhook, email, LLM) |
| **Authors of linked pages** | Pages that an extension fetches because a feed links to them | Fetching an Open Graph image, a channel icon, or a page to classify: SSRF, and HTML or URLs coming back from the page |
| **Other users of the instance** | Their own account, settings, and enabled user extensions | Reading another user’s data in shared files or caches, changing what another user sees, reaching system settings |
| **Anonymous visitors** | Requests to public pages and endpoints | Login and registration pages with system extensions, `p/ext.php`, autologin links, AJAX endpoints without access checks |
| **Authors of third-party services** | Responses of APIs, and LLM output (which feed authors can also influence through prompt injection) | Captcha providers, LLM APIs, image proxies |
| **API clients without CSP** | Not an attacker, but a place where the CSP of FreshRSS does not protect the user | HTML added to articles by an extension is rendered by clients of the Google Reader and Fever APIs, without the CSP of FreshRSS |

As for core, HTML injection is in scope even when the CSP blocks scripts.

## The extension list

| Step | Trust |
| --- | --- |
| [`repositories.json`](repositories.json) | The Git repositories of listed extensions. Changes are reviewed by maintainers in pull requests. |
| [`generate.php`](generate.php) | Run daily and on changes by the [generate workflow](.github/workflows/generate.yml), with permission to push to this repository. It clones each listed repository, reads each `metadata.json` (untrusted, controlled by the authors of third-party extensions, and not reviewed again after listing), runs PHPStan on the extensions, and writes the list. |
| [`extensions.json`](extensions.json) | Fetched from the `main` branch by every FreshRSS instance where *Retrieve extension list* is enabled (the default), cached for 24 hours, and shown on the extensions page of FreshRSS. FreshRSS prints its values as HTML, so `generate.php` must HTML-encode every value and only allow safe links in descriptions. |

In scope: a `metadata.json` that injects HTML in the extensions page of FreshRSS, a value that breaks the list for every instance, a way to run code in the generate workflow or to push with its token, and a repository URL or path that escapes the expected directory.
A listed third-party extension being vulnerable or malicious is not a vulnerability of this repository: see [third-party extensions](SECURITY.md#third-party-extensions).
The number of PHPStan errors shown in the list is a quality signal, not a security review.

## Severity

Use the [severity guide of FreshRSS](https://github.com/FreshRSS/FreshRSS/blob/edge/docs/threat_model.md#severity-guide), and state the configuration needed:

- Official extensions are only installed and enabled if chosen, and some features are opt-in in their configuration. This is an attack requirement, which lowers the likelihood, not the impact.
- A user extension only runs for the users who enabled it, but it can still expose other users when it stores data in shared places.
- A system extension affects every user, and sometimes anonymous visitors.
- Anything injected into `extensions.json` affects every instance that retrieves the list.

## Non-findings and exclusions

In addition to the [non-findings of FreshRSS](https://github.com/FreshRSS/FreshRSS/blob/edge/docs/threat_model.md#non-findings-and-exclusions):

- Risks that an extension declares as its purpose, in its name and README, are not vulnerabilities by themselves: e.g. *Unsafe Autologin* puts the password in the URL and allows login CSRF, *Share By Email* lets users send emails from the instance, *Image Proxy* sends image URLs to the configured proxy.
Report the extension doing more than what it declares.
- An administrator choosing an extension, its third-party service, or its system settings (e.g. the proxy of *Image Proxy*, the provider of *Form Captcha*) is not a vulnerability.
Settings that users choose for themselves are in scope when they reach other users or protected destinations (e.g. a webhook URL to an internal host).
- Vulnerabilities of FreshRSS reachable through any extension belong to [FreshRSS](https://github.com/FreshRSS/FreshRSS/security/advisories/new).
- Vulnerabilities that only exist with a FreshRSS version that the extension does not declare compatible.
- Vulnerabilities of third-party extensions, which are reported to their authors.
