<a href="https://netlicensing.io"><img src="https://netlicensing.io/img/netlicensing-stage-twitter.jpg" alt="Innovative License Management Solution"></a>

# [Labs64 NetLicensing](https://netlicensing.io) Client (PHP)

[![PHP Client - CI](https://github.com/Labs64/NetLicensingClient-php/actions/workflows/netlicensing-php-ci.yml/badge.svg)](https://github.com/Labs64/NetLicensingClient-php/actions/workflows/netlicensing-php-ci.yml)
[![Latest Stable Version](https://poser.pugx.org/labs64/netlicensingclient-php/v/stable)](https://packagist.org/packages/labs64/netlicensingclient-php)
[![Total Downloads](https://poser.pugx.org/labs64/netlicensingclient-php/downloads)](https://packagist.org/packages/labs64/netlicensingclient-php)
[![Apache License 2.0](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](https://github.com/Labs64/NetLicensingClient-php/blob/master/LICENSE)
[![Documentation](https://img.shields.io/badge/Documentation-Wiki-AB6543.svg)](https://netlicensing.io/wiki/restful-api)

PHP client for the [NetLicensing REST API](https://netlicensing.io/wiki/restful-api). Use it to check licenses
from your PHP application, and to manage products, licensees, licenses, the shop and webhooks from your backend.

- [Requirements](#requirements)
- [Installation](#installation)
- [Validate a license](#validate-a-license)
- [Authentication](#authentication)
- [Validation in detail](#validation-in-detail)
- [Manage products, licensees and licenses](#manage-products-licensees-and-licenses)
- [Lists and paging](#lists-and-paging)
- [Errors](#errors)
- [Shop, customer portal and other features](#shop-customer-portal-and-other-features)
- [Services and API operations](#services-and-api-operations)
- [Development](#development)

## Requirements

- PHP 8.2, 8.3, 8.4, 8.5 or 8.6, with the `curl`, `dom`, `json`, `libxml`, `mbstring` and `openssl` extensions.
- Keep PHP on the latest patch release of its branch. PHP 8.2 gets security fixes until 31 December 2026;
  see [supported PHP versions](https://www.php.net/supported-versions.php).

## Installation

```
composer require labs64/netlicensingclient-php
```

Without Composer, load [php-curl-class](https://github.com/php-curl-class/php-curl-class) and
[xmlseclibs](https://github.com/robrichards/xmlseclibs) yourself, then `require_once 'path/to/netlicensing.php';`.

## Validate a license

Validation asks NetLicensing whether a licensee (your customer) may use your product right now. Call it from your
application, for example at start-up or before a paid feature.

```php
use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\NetLicensingException;
use NetLicensing\ValidationParameters;
use NetLicensing\ValidationService;

$context = (new Context())
    ->setSecurityMode(Constants::APIKEY_IDENTIFICATION)
    ->setApiKey('your-api-key');

$parameters = (new ValidationParameters())->setProductNumber('P001');

try {
    $result = ValidationService::validate($context, 'customer-42', $parameters);
    $module = $result->getProductModuleValidation('M001');

    if ($module !== null && $module['valid'] === 'true') {
        // licensed
    }
} catch (NetLicensingException $e) {
    // NetLicensing could not be reached or answered with an error: decide whether to allow use offline
}
```

`getProductModuleValidation()` returns the properties of one product module as an array. Values are strings,
so compare `valid` with `'true'`. Each licensing model adds its own properties, for example `expires` for
Subscription. `getValidations()` returns all product modules; `getTtl()` says how long you may cache the result.

The product number lets NetLicensing create the licensee at first validation, when the product has
`licenseeAutoCreate` enabled.

## Authentication

The `Context` holds the server URL, the credentials and, optionally, a public key and a timeout.

| Security mode | Set | Use it for |
|---|---|---|
| `Constants::APIKEY_IDENTIFICATION` | `setApiKey()` | Code that runs at your customers'. Use an API key with the role `ROLE_APIKEY_LICENSEE`: it can validate, transfer licenses, read products, licensees and licenses, resolve promo codes and create shop and customer portal tokens, but not change your setup. |
| `Constants::BASIC_AUTHENTICATION` (default) | `setUsername()`, `setPassword()` | Your backend. These are your vendor account credentials, with full access. Never ship them. |
| `Constants::ANONYMOUS_IDENTIFICATION` | nothing | Reading a token by its number (`TokenService::get`), the only operation open without credentials. |

API keys are tokens: create one in the [NetLicensing Console](https://ui.netlicensing.io) or with `TokenService`
(type `APIKEY`). Roles from lowest to highest: `ROLE_APIKEY_LICENSEE`, `ROLE_APIKEY_ANALYTICS`,
`ROLE_APIKEY_OPERATION`, `ROLE_APIKEY_MAINTENANCE`, `ROLE_APIKEY_ADMIN`. A role that may not call an operation
gets HTTP 403.

Other context settings:

```php
$context
    ->setBaseUrl('https://go.netlicensing.io/core/v2/rest') // the default
    ->setTimeout(10)                                         // seconds, default 30
    ->setVendorNumber('V001');                               // only for accounts that act for several vendors
```

## Validation in detail

### Parameters of the licensing models

Some licensing models need input from your application. Set it per product module:

```php
$parameters = (new ValidationParameters())->setProductNumber('P001');

// Floating: take a session from the pool (checkIn returns it)
$parameters->setProductModuleValidationParameters('M-FLOATING', [
    Constants::VALIDATION_SESSION_ID => 'session-7f3a',
    Constants::VALIDATION_ACTION => Constants::VALIDATION_ACTION_CHECK_OUT,
]);

// NodeLocked: bind the license to this machine
$parameters->setProductModuleValidationParameters('M-NODELOCKED', [
    Constants::VALIDATION_NODE_SECRET => $machineFingerprint,
]);

// PayPerUse: record one use
$parameters->setProductModuleValidationParameters('M-PAYPERUSE', [
    Constants::VALIDATION_USED_QUANTITY => 1,
]);
```

See the wiki for each model: [Floating](https://netlicensing.io/wiki/floating),
[Node-Locked](https://netlicensing.io/wiki/node-locked), [Pay-per-Use](https://netlicensing.io/wiki/pay-per-use),
and [all licensing models](https://netlicensing.io/wiki/licensing-models).

### Dry run

`setDryRun(true)` runs the validation without saving changes on the server.

### Signed responses

NetLicensing signs validation responses when the request uses an API key that has a private key registered (the
token property `privateKey`). Put the matching public key into the context, and `validate()` checks the signature:

```php
$context = (new Context())
    ->setSecurityMode(Constants::APIKEY_IDENTIFICATION)
    ->setApiKey('your-api-key')
    ->setPublicKey(file_get_contents('netlicensing-public.pem'));
```

A missing or wrong signature throws `BadSignatureException`. The check runs only with API key identification,
because NetLicensing signs nothing else.

### Offline validation

For a machine that is not always online, fetch a validation file while online, store it, and validate from it later:

```php
// online
$file = ValidationService::retrieveValidationFile($context, 'customer-42', $parameters);
file_put_contents('license.xml', $file);

// later, offline: only the public key is needed
$offline = (new Context())->setPublicKey(file_get_contents('netlicensing-public.pem'));
$result = ValidationService::validateOffline($offline, file_get_contents('license.xml'));
```

Always set the public key for offline validation. Without it the file is not checked, and anyone can edit it.
See [offline validation](https://netlicensing.io/wiki/offline-validation).

## Manage products, licensees and licenses

These calls use your vendor credentials or an API key with a higher role.

```php
use NetLicensing\License;
use NetLicensing\Licensee;
use NetLicensing\LicenseeService;
use NetLicensing\LicenseService;
use NetLicensing\LicenseTemplate;
use NetLicensing\LicenseTemplateService;
use NetLicensing\Product;
use NetLicensing\ProductModule;
use NetLicensing\ProductModuleService;
use NetLicensing\ProductService;

$vendor = (new Context())->setUsername('your-username')->setPassword('your-password');

$product = ProductService::create($vendor, (new Product())
    ->setNumber('P001')->setName('My App')->setLicenseeAutoCreate(true));

ProductModuleService::create($vendor, 'P001', (new ProductModule())
    ->setNumber('M001')->setName('Subscription')->setLicensingModel(Constants::LICENSING_MODEL_SUBSCRIPTION));

LicenseTemplateService::create($vendor, 'M001', (new LicenseTemplate())
    ->setNumber('T-30D')->setName('30 days')
    ->setLicenseType(Constants::LICENSE_TYPE_TIMEVOLUME)->setTimeVolume(30)
    ->setPrice(9.99)->setCurrency(Constants::CURRENCY_EUR));

LicenseeService::create($vendor, 'P001', (new Licensee())->setNumber('customer-42')->setName('ACME Ltd'));

LicenseService::create($vendor, 'customer-42', 'T-30D', (new License())->setStartDate('now'));
```

- Entities have a getter and setter for every property, for example `getName()` and `setName()`. Properties the
  API does not know are stored as custom properties: `$licensee->setProperty('crmId', '4711')`.
- `update()` sends the properties the entity object holds:
  `LicenseeService::update($vendor, 'customer-42', (new Licensee())->setName('ACME Inc'))`.
- `delete($context, $number, true)` also deletes what depends on the entity, for example a product's licensees.
- `LicenseeService::transfer($vendor, 'new-licensee', 'old-licensee')` moves licenses. Mark the old licensee
  with `setMarkedForTransfer(true)` first.

## Lists and paging

`getList()` returns a `Page`. Iterate over it like an array; it also tells you where you are:

```php
$page = LicenseeService::getList($vendor, 'page=0;items=50');

foreach ($page as $licensee) {
    echo $licensee->getNumber(), PHP_EOL;
}

$page->getTotalItems();
$page->hasNext();
```

A page holds at most 100 items. The filter takes `;`-separated `key=value` pairs: `page` (from 0), `items`,
`sortorder`, `sortdirection` (`ASC` or `DESC`), and keys of the entity, such as `productNumber=P001`.

## Errors

Every exception the library throws extends `NetLicensingException`.

| Exception | When |
|---|---|
| `RestException` | NetLicensing answered with an error, the answer was not readable, or the server was not reachable. |
| `MalformedArgumentsException` | An argument was missing or invalid. Nothing was sent. |
| `BadSignatureException` | A validation response or file has no valid signature. |

`RestException` tells you what happened:

```php
use NetLicensing\RestException;

try {
    LicenseeService::get($vendor, 'customer-42');
} catch (RestException $e) {
    $e->getHttpStatus(); // 400, 401, 403 ...; null when no response arrived (network error, timeout)
    $e->getErrorId();    // for example "NotFoundException"; null when the answer named none
    $e->getInfos();      // all messages of the response
}
```

A missing entity is HTTP 400 with the error id `NotFoundException`, not 404. Wrong credentials are 401; a role
that may not call the operation is 403. To see the raw request and response of the last call, use
`NetLicensingService::getInstance()->lastCurlInfo()`.

## Shop, customer portal and other features

**Shop link.** A `SHOP` token gives a URL where a licensee buys licenses:

```php
use NetLicensing\Token;
use NetLicensing\TokenService;

$token = TokenService::create($vendor, (new Token())
    ->setTokenType(Constants::TOKEN_TYPE_SHOP)
    ->setLicenseeNumber('customer-42')
    ->setSuccessURL('https://example.com/thanks'));

$token->getShopURL();
```

**Customer portal.** An `ACTION` token with the action `licenseeLogin` gives `getCustomerPortalURL()`, where the
licensee sees their licenses.

**Bundles** sell several license templates at one price: `BundleService` creates them, and
`BundleService::obtain()` gives a licensee the licenses of a bundle.

**Notifications** call your webhook on events such as `LICENSE_CREATED`:

```php
use NetLicensing\Notification;
use NetLicensing\NotificationService;

NotificationService::create($vendor, (new Notification())
    ->setName('Sync CRM')
    ->setProtocol(Constants::NOTIFICATION_PROTOCOL_WEBHOOK)
    ->setEndpoint('https://example.com/netlicensing-webhook')
    ->setEvents([Constants::NOTIFICATION_EVENT_LICENSEE_CREATED, Constants::NOTIFICATION_EVENT_LICENSE_CREATED]));
```

**Promo codes.** `ProductService::resolveDiscount($context, 'P001', 'SPRING25', '49.90')` returns the discount
license template of a promo code, or throws `RestException` (`NotFoundException`) for an unknown or expired code.

**Pricing table.** `LicensingModelService::renderPricingTable($context, 'M001')` returns the HTML pricing table of
a product module with the PricingTable licensing model.

**Reports.** `ReportingService::getReport($context, Constants::REPORT_REQUESTS_DAY, 'start=...;end=...')` returns
a report as an array; `start` and `end` are milliseconds since 1970. Each data series is an array of
`[time, value]` points, for example `$report['RequestsPerDay'][0]['data']`.

## Services and API operations

All methods are static and take the `Context` first.

| Service | Methods | API |
|---|---|---|
| `ProductService` | `create`, `get`, `getList`, `update`, `delete`, `resolveDiscount` | [Product](https://netlicensing.io/wiki/product-services) |
| `ProductModuleService` | `create`, `get`, `getList`, `update`, `delete` | [Product module](https://netlicensing.io/wiki/product-module-services) |
| `LicenseTemplateService` | `create`, `get`, `getList`, `update`, `delete` | [License template](https://netlicensing.io/wiki/license-template-services) |
| `LicenseeService` | `create`, `get`, `getList`, `update`, `delete`, `validate`, `transfer` | [Licensee](https://netlicensing.io/wiki/licensee-services) |
| `LicenseService` | `create`, `get`, `getList`, `update`, `delete` | [License](https://netlicensing.io/wiki/license-services) |
| `ValidationService` | `validate`, `retrieveValidationFile`, `validateOffline` | [Validate licensee](https://netlicensing.io/wiki/licensee-services#validate-licensee) |
| `TransactionService` | `create`, `get`, `getList`, `update`, `sendOrderConfirmation` | [Transaction](https://netlicensing.io/wiki/transaction-services) |
| `TokenService` | `create`, `get`, `getList`, `delete` | [Token](https://netlicensing.io/wiki/token-services) |
| `PaymentMethodService` | `get`, `getList`, `update` | [Payment method](https://netlicensing.io/wiki/payment-method-services) |
| `BundleService` | `create`, `get`, `getList`, `update`, `delete`, `obtain` | [Bundle](https://netlicensing.io/wiki/bundle-services) |
| `NotificationService` | `create`, `get`, `getList`, `update`, `delete` | [Notification](https://netlicensing.io/wiki/notifications) |
| `UtilityService` | `listLicenseTypes`, `listLicensingModels`, `listCountries`, `listCurrencies` | [Utility](https://netlicensing.io/wiki/utility-services) |
| `LicensingModelService` | `renderPricingTable` | [Pricing table](https://netlicensing.io/wiki/pricing-table) |
| `ReportingService` | `getReport` | |

The full API reference is the [OpenAPI specification](https://netlicensing.io/NetLicensing-API/v2.x/netlicensing.yaml).
`Constants` holds the names and allowed values: licensing models, license types, token types, API key roles,
transaction states, notification events and report names.

## Development

```
composer install
composer test
```

The tests run against a local fake server and need neither network nor credentials. `composer demo` runs
`demo/NetLicensingDemo.php` against the public demo account (user `demo`, password `demo`): it creates entities with
random numbers and deletes them at the end.

Report bugs and request features in [GitHub issues](https://github.com/Labs64/NetLicensingClient-php/issues).
Pull requests are welcome: keep them to one change, with tests, and update this README when behaviour changes.
Releases and their notes are on the [releases page](https://github.com/Labs64/NetLicensingClient-php/releases).

## License

Apache License 2.0, see [LICENSE](LICENSE).
