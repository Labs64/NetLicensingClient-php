---
name: build-and-test
description: Use when building or testing the NetLicensing PHP client (NetLicensingClient-php) - toolchain, commands, PHP versions and what needs permission.
---

# Build and test: NetLicensing PHP client

## Toolchain

- PHP 8.2 to 8.6 with curl, dom, json, libxml, mbstring and openssl, plus Composer 2.
- When PHP is not installed locally, use the official images: `php:<version>-cli` with Composer copied from
  `composer:2`. pcov (for coverage) comes from PECL, which the 8.6 image does not have; run coverage on 8.5.

## Commands

Run from the repository root, as CI does (`.github/workflows/netlicensing-php-ci.yml`):

    composer update --prefer-dist
    vendor/bin/phpunit
    vendor/bin/phpunit --filter ValidationTest
    vendor/bin/phpunit --coverage-text --only-summary-for-coverage-text      # needs pcov or xdebug; CI requires 90% lines
    composer update --prefer-lowest && vendor/bin/phpunit                    # oldest allowed dependencies

- There is no composer.lock (a library); every install resolves the newest dependencies the PHP version allows:
  PHPUnit 11 on 8.2, 12 on 8.3, 13 on 8.4+, and xmlseclibs 4 on 8.2, 5 on 8.3+. Test on 8.2 and on the newest PHP.
- phpunit.xml fails on deprecations, notices and warnings. A new PHP version that deprecates something fails CI.
- The tests need no network: `tests/support/FakeServer.php` runs PHP's built-in server with
  `tests/support/router.php`, records each request and answers with queued responses (status, body, content type,
  delay). Signed responses are signed in the test with a key pair made at run time (`tests/support/Signer.php`);
  there is no private key in the repository.
- `netlicensing.php` loads the library without Composer. A new class file must be added there too.

## Ask first

- `composer demo` (`demo/NetLicensingDemo.php`) creates and deletes products, licensees, bundles, notifications
  and tokens on the shared public demo account; CI runs it too. Say so before running it; see the data-checks skill.
- The release workflow (`netlicensing-php-release.yml`) creates a tag, and Packagist publishes every tag.
