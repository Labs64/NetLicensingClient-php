---
name: data-checks
description: Use when a question about the NetLicensing PHP client needs real API behaviour or data - how to query the NetLicensing API and the public demo account safely.
---

# Data checks: NetLicensing API

## Environments

- Production API: `https://go.netlicensing.io/core/v2/rest`. It is the only environment.
- The public demo account (username `demo`, password `demo`) is shared by everyone, including other clients'
  CI. Use it for live checks. Vendor accounts need the vendor's own credentials: ask the user to run the query,
  never to paste credentials into the chat.
- The schema is the OpenAPI spec: https://netlicensing.io/NetLicensing-API/v2.x/netlicensing.yaml (a local
  checkout may sit at `../NetLicensing-API/v2.x/netlicensing.yaml`). Responses are a generic envelope: items with
  a `type` and name/value `property` lists.

## Rules

- Reads (GET) are free to run. Use `-H 'Accept: application/json'`; the default is XML, which matters for
  signatures (only XML is signed).
- Writes only with numbers you generate (for example `PHP-CHECK-<random>`), and delete them in the same session.
  Never delete or change an entity you did not create. Transactions cannot be deleted: create them only when needed.
- Fixtures other checks rely on; do not change them:
  - product `DEMO-PKJFLJW26`: Discount modules with promo code `aaa`;
  - product module `G36QQNFV-DEMO`: PricingTable licensing model.
- To test signed responses, create an `APIKEY` token whose `privateKey` is a freshly generated PKCS#8 PEM, use it,
  and delete it.

## Pitfalls

- A missing entity answers 400 (`NotFoundException`), not 404.
- The pricing table for a module with another licensing model answers 400 with an HTML page: no error id.
- Lists return at most 100 items: page with `filter=page=<n>;items=100`.
- Entity numbers allow letters, digits and `@ + & $ : . - _`; the client percent-encodes path segments, and the
  server decodes them (checked live with all of these characters).
- Reports return each data series as one JSON array in a `data` property.

## Reporting a result

Say what the query showed and that it holds for the demo account at query time; other users change it
constantly. Name the request (method, path, filter) so it can be repeated.
