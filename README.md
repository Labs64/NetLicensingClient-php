<a href="https://netlicensing.io"><img src="https://netlicensing.io/img/netlicensing-stage-twitter.jpg" alt="Labs64 NetLicensing"></a>

# NetLicensing Client for PHP

Official PHP client, built for [Labs64 NetLicensing](https://netlicensing.io).

[![CI](https://github.com/Labs64/NetLicensingClient-php/actions/workflows/netlicensing-php-ci.yml/badge.svg?branch=master)](https://github.com/Labs64/NetLicensingClient-php/actions/workflows/netlicensing-php-ci.yml)
[![Packagist](https://img.shields.io/packagist/v/labs64/netlicensingclient-php)](https://packagist.org/packages/labs64/netlicensingclient-php)
[![Downloads](https://img.shields.io/packagist/dt/labs64/netlicensingclient-php)](https://packagist.org/packages/labs64/netlicensingclient-php)
[![License](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](https://github.com/Labs64/NetLicensingClient-php/blob/master/LICENSE)
[![Wiki](https://img.shields.io/badge/Documentation-Wiki-AB6543.svg)](https://netlicensing.io/wiki/)

Validate licenses in your application, and manage products, customers and licenses from your backend. Requires PHP 8.2 or newer.

## Install

```sh
composer require labs64/netlicensingclient-php
```

## Quickstart

Check whether a customer may use your product:

```php
<?php
require 'vendor/autoload.php';

use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\ValidationParameters;
use NetLicensing\ValidationService;

$context = (new Context())
    ->setSecurityMode(Constants::APIKEY_IDENTIFICATION)
    ->setApiKey('YOUR_API_KEY');

$parameters = (new ValidationParameters())->setProductNumber('P001');
$result = ValidationService::validate($context, 'customer-42', $parameters);

$module = $result->getProductModuleValidation('M001');
$licensed = $module !== null && $module['valid'] === 'true';
echo 'licensed: ', $licensed ? 'yes' : 'no', PHP_EOL;
```

Replace `YOUR_API_KEY` with an [API key](https://netlicensing.io/wiki/security) (use the role `ROLE_APIKEY_LICENSEE` in software you ship), `P001` with your product number and `M001` with your product module number. `customer-42` is your own ID for the customer.

## Documentation

| Read | For |
|---|---|
| [PHP guide](https://netlicensing.io/wiki/php-software-licensing) | setup, model parameters, errors, signed responses |
| [Licensing models](https://netlicensing.io/wiki/licensing-models) | Try & Buy, Subscription, Floating, Node-Locked and more |
| [Security](https://netlicensing.io/wiki/security) | API keys and roles |
| [Offline validation](https://netlicensing.io/wiki/offline-license-validation) | keep licensing without a connection |
| [REST API](https://netlicensing.io/wiki/restful-api) | every operation and field |
| [Demo script](https://github.com/Labs64/NetLicensingClient-php/blob/master/demo/NetLicensingDemo.php) | a full round trip |

Found a bug or missing something? [Open an issue](https://github.com/Labs64/NetLicensingClient-php/issues). Pull requests are welcome.

## License

[Apache License 2.0](https://github.com/Labs64/NetLicensingClient-php/blob/master/LICENSE)
