---
name: review-checklist
description: Use when reviewing a change to the NetLicensing PHP client (NetLicensingClient-php) - lists its risk areas, compatibility promises and recurring defects to check in every review.
---

# Review checklist: NetLicensing PHP client

The source of truth for the API is the OpenAPI spec:
https://netlicensing.io/NetLicensing-API/v2.x/netlicensing.yaml. Check names, paths, enum values, roles and error
ids against it, not against memory or another client.

## Security model

- `Context` security mode decides the credentials: `BASIC_AUTHENTICATION` (vendor username and password, full
  access), `APIKEY_IDENTIFICATION` (user `apiKey`, the key as password) or `ANONYMOUS_IDENTIFICATION` (none).
  The curl object is a shared singleton: every request must set or remove `Authorization`, `Accept` and the timeout.
- Signatures: NetLicensing signs only XML validation responses, and only for an API key with a `privateKey`.
  `ValidationService::validate` checks them when the context has a public key and uses API key identification;
  `validateOffline` always checks and refuses a context without a public key. A change that widens or narrows this scope is a security
  decision.
- `SignatureUtils` accepts only RSA signature methods (an HMAC keyed with the public key would otherwise verify on
  xmlseclibs < 5) and only a reference to the whole document (`URI=""`). It widens xmlseclibs 5's SHA-2 default
  allowlist to SHA-1, which NetLicensing uses. Keep all three.
- XML is loaded with `LIBXML_NONET`; never enable entity loading.
- Never commit private keys or real API keys.

## Compatibility promises

- PHP 8.2 to 8.6; xmlseclibs `^3.1.5 || ^4.0.2 || ^5.0.0` (3.x stays, so projects whose other packages pin it can still install the client); php-curl-class
  11 to 13. CI tests the newest and the lowest allowed versions.
- Public methods are static, take the `Context` first and keep their names (`getList`, not `list`). New API follows it.
- Lists return `Page`. Single entities return the entity or null.
- Every exception extends `NetLicensingException`. Network errors and non-JSON answers become `RestException`;
  nothing else may escape (no `TypeError` from a missing response, no PHP warning).
- Any change a caller can observe goes into the GitHub release notes under "Behaviour change".

## API contracts that are easy to get wrong

- A missing entity is HTTP 400 with `NotFoundException`, not 404. Some errors are HTML (pricing table): error id null.
- Lists return at most 100 items; paging is in the filter (`page`, `items`).
- Every unknown form field becomes a custom property on the server: a typo in a property name is stored silently.
- Bundles and notifications have no `forceCascade`; transactions cannot be deleted.

## Release

- The version is `Constants::NETLICENSING_VERSION` (sent in the User-Agent). Packagist takes versions from tags.
- Releases: bump the version on master, then run `netlicensing-php-release.yml` by hand; it creates the tag and a
  GitHub release with generated notes. Edit the notes into "New", "Fixed", "Behaviour change". No CHANGELOG.md.

## Recurring defects

- Typed properties read before initialisation (`ValidationParameters::$productNumber`, `ValidationResults::$ttl`
  were such bugs): give nullable properties a default.
- `trigger_error(E_USER_ERROR)` is deprecated since PHP 8.4: throw instead.
- Mixed line endings: the repository is LF (`.gitattributes`).
