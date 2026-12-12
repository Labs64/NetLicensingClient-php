<?php

/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

use cli\Table;
use NetLicensing\RestException;
use NetLicensing\BadSignatureException;
use NetLicensing\Bundle;
use NetLicensing\BundleService;
use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\Country;
use NetLicensing\License;
use NetLicensing\Licensee;
use NetLicensing\LicenseeService;
use NetLicensing\LicenseService;
use NetLicensing\LicenseTemplate;
use NetLicensing\LicenseTemplateService;
use NetLicensing\Notification;
use NetLicensing\NotificationService;
use NetLicensing\PaymentMethod;
use NetLicensing\PaymentMethodService;
use NetLicensing\Product;
use NetLicensing\ProductDiscount;
use NetLicensing\ProductModule;
use NetLicensing\ProductModuleService;
use NetLicensing\ProductService;
use NetLicensing\Token;
use NetLicensing\TokenService;
use NetLicensing\Transaction;
use NetLicensing\TransactionService;
use NetLicensing\UtilityService;
use NetLicensing\ValidationParameters;
use NetLicensing\ValidationService;
use function cli\err;
use function cli\line;

require_once '../vendor/autoload.php';


class NetLicensingDemo
{
    const BASE_URL = 'https://go.netlicensing.io/core/v2/rest';
    const SECURITY_MODE = \NetLicensing\Constants::BASIC_AUTHENTICATION;
    const USERNAME = 'demo';
    const PASSWORD = 'demo';

    private \Faker\Generator $faker;

    private ?Context $context;
    private ?Product $product;
    private ?ProductModule $productModule;
    private ?LicenseTemplate $licenseeTemplate;
    private ?Licensee $licensee;
    private ?License $license;
    private ?Transaction $transaction;
    private ?Token $token;

    protected array $statuses = [];

    /**
     * How to delete what the run created and has not deleted yet, oldest first.
     *
     * @var array<string, Closure>
     */
    private array $cleanups = [];

    private bool $failed = false;

    public static function run(): NetLicensingDemo
    {
        return new NetLicensingDemo();
    }


    public function __construct()
    {
        $this->faker = Faker\Factory::create();

        $this->setUpContext();

        try {
            $this->runSteps();
        } catch (Throwable $exception) {
            $this->failed = true;
            err('The demo failed: ' . $exception->getMessage());
        } finally {
            $this->cleanUpLeftovers();
        }

        line('---------------------------- Statuses ----------------------------');
        $this->statuses();

        if ($this->failed) {
            exit(1);
        }
    }

    private function runSteps(): void
    {
        //UtilityService
        line('---------------------------- UtilityService ----------------------------');
        $this->listLicenseTypes();
        $this->listLicenseModels();
        $this->listCountries();
        $this->listCurrencies();

        //ProductService
        line('---------------------------- ProductService ----------------------------');
        $this->createProduct();
        $this->getProduct();
        $this->updateProduct();
        $this->listProduct();

        //ProductService
        line('---------------------------- ProductModuleService ----------------------------');
        $this->createProductModule();
        $this->getProductModule();
        $this->updateProductModule();
        $this->listProductModule();

        //LicenseTemplateService
        line('---------------------------- LicenseTemplateService ----------------------------');
        $this->createLicenseTemplate();
        $this->getLicenseTemplate();
        $this->updateLicenseTemplate();
        $this->listLicenseTemplate();

        //LicenseeService
        line('---------------------------- LicenseeService ----------------------------');
        $this->createLicensee();
        $this->getLicensee();
        $this->updateLicensee();
        $this->listLicensee();

        //LicenseService
        line('---------------------------- LicenseService ----------------------------');
        $this->createLicense();
        $this->getLicense();
        $this->updateLicense();
        $this->listLicense();

        //LicenseeService
        line('---------------------------- VALIDATE ----------------------------');
        $this->validate();
        $this->validateDryRun();
        $this->validateSignedAndOffline();

        //LicenseeService
        line('---------------------------- TRANSFER ----------------------------');
        $this->transfer();

        //BundleService
        line('---------------------------- BundleService ----------------------------');
        $this->bundle();

        //NotificationService
        line('---------------------------- NotificationService ----------------------------');
        $this->notification();

        //TransactionService
        line('---------------------------- TransactionService ----------------------------');
        $this->createTransaction();
        $this->getTransaction();
        $this->updateTransaction();
        $this->listTransaction();

        //TokenService
        line('---------------------------- TokenService ----------------------------');
        $this->createToken();
        $this->getToken();
        $this->listToken();

        //PaymentMethodService
        line('---------------------------- PaymentMethodService ----------------------------');
        $this->getPaymentMethod();
        $this->listPaymentMethod();

        //Cleanup
        line('---------------------------- Cleanup ----------------------------');
        $this->deleteToken();
        $this->deleteLicense();
        $this->deleteLicensee();
        $this->deleteLicenseTemplate();
        $this->deleteProductModule();
        $this->deleteProduct();
    }

    /**
     * Called again after an update, which may give the product a new number.
     */
    private function cleanUpProductLater(string $number): void
    {
        $this->cleanups['product'] = fn() => $this->retryThrottled(fn() => ProductService::delete($this->context, $number, true));
    }

    /**
     * Deletes what is left after a failure, newest first. On a successful run nothing is left.
     */
    private function cleanUpLeftovers(): void
    {
        foreach (array_reverse($this->cleanups, true) as $what => $delete) {
            try {
                $delete();
                line('Cleaned up ' . $what);
            } catch (Throwable $exception) {
                $this->failed = true;
                err('Could not delete ' . $what . ': ' . $exception->getMessage());
            }
        }

        $this->cleanups = [];
    }

    /**
     * A 403 without a NetLicensing message is taken to come from the gateway in front of NetLicensing, which
     * throttles frequent writes to the shared demo account. The assumption, not verified, is that the gateway
     * rejects such a request before NetLicensing handles it, so that repeating it duplicates nothing.
     * A permission error carries a message and is not retried. The waits add up to eleven and a half minutes.
     */
    private function retryThrottled(callable $call): mixed
    {
        $waits = [30, 60, 120, 240, 240];
        for ($attempt = 0; ; $attempt++) {
            try {
                return $call();
            } catch (RestException $exception) {
                if ($exception->getCode() !== 403 || $exception->getErrorId() !== null || $attempt >= count($waits)) {
                    throw $exception;
                }
                line(sprintf('Throttled by the gateway, retrying in %d s', $waits[$attempt]));
                sleep($waits[$attempt]);
            }
        }
    }

    /**
     * Your own vendor account from the environment, or the public demo account
     */
    private function setting(string $name, string $fallback): string
    {
        return getenv($name) ?: $fallback;
    }

    /**
     * Determines the vendor on whose behalf the call is performed
     *
     * @return Context
     */
    public function setUpContext(): Context
    {
        return $this->context = (new Context())
            ->setBaseUrl($this->setting('NETLICENSING_BASE_URL', self::BASE_URL))
            ->setSecurityMode(self::SECURITY_MODE)
            ->setUsername($this->setting('NETLICENSING_USERNAME', self::USERNAME))
            ->setPassword($this->setting('NETLICENSING_PASSWORD', self::PASSWORD));
    }

    public function listLicenseTypes()
    {
        try {
            $licenseTypes = $this->retryThrottled(fn() => UtilityService::listLicenseTypes($this->context));

            $headers = ['License Types'];

            $rows = [];

            foreach ($licenseTypes as $licenseType) {
                $rows[] = [$licenseType['name']];
            }

            $this->success('UtilityService::listLicenseTypes');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('UtilityService::listLicenseTypes', $exception);
        }
    }

    public function listLicenseModels()
    {
        try {

            $licensingModels = $this->retryThrottled(fn() => UtilityService::listLicensingModels($this->context));

            $headers = ['Licensing Models'];

            $rows = [];

            foreach ($licensingModels as $licensingModel) {
                $rows[] = [$licensingModel['name']];
            }

            $this->success('UtilityService::listLicensingModels');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('UtilityService::listLicensingModels', $exception);
        }
    }

    public function listCountries()
    {
        try {

            $countries = $this->retryThrottled(fn() => UtilityService::listCountries($this->context));

            $headers = ['Code', 'Name', 'Vat Percent', 'Is Eu'];

            $rows = [];
            /** @var  $country Country */
            foreach ($countries as $country) {
                $rows[] = [
                    $country->getCode(),
                    $country->getName(),
                    $country->getVatPercent(),
                    $country->getIsEu(),
                ];
            }

            $this->success('UtilityService::listCountries');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('UtilityService::listCountries', $exception);
        }
    }


    public function listCurrencies()
    {
        try {
            $currencies = $this->retryThrottled(fn() => UtilityService::listCurrencies($this->context));

            $rows = [];
            foreach ($currencies as $currency) {
                $rows[] = [$currency['name']];
            }

            $this->success('UtilityService::listCurrencies');
            $this->table(['Currencies'], $rows);

        } catch (Exception $exception) {
            $this->error('UtilityService::listCurrencies', $exception);
        }
    }

    public function createProduct()
    {
        try {
            $product = new Product();

            $product->setNumber($this->faker->bothify('P-########'));
            $product->setName($this->faker->sentence(6, true));
            $product->setActive(true);
            $product->setVersion($this->faker->randomFloat(2));
            $product->setLicenseeAutoCreate($this->faker->boolean(70));

            $discount = new ProductDiscount();
            $discount->setTotalPrice($this->faker->randomFloat(2, 10, 50));
            $discount->setCurrency('EUR');
            $discount->setAmountPercent($this->faker->numberBetween(0, 90));

            $product->addDiscount($discount);

            $this->product = $this->retryThrottled(fn() => ProductService::create($this->context, $product));
            $this->cleanUpProductLater($this->product->getNumber());

            //output
            $headers = ['Number', 'Name', 'Active', 'Licensee Auto Create', 'Discounts'];
            $rows[] = [
                $this->product->getNumber(),
                $this->product->getName(),
                ($this->product->getActive()) ? 'true' : 'false',
                ($this->product->getLicenseeAutoCreate()) ? 'true' : 'false',
                $this->discountsOutput($this->product->getProductDiscounts())
            ];

            $this->success('ProductService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductService::create', $exception);
        }
    }

    public function getProduct()
    {
        try {

            if (!$this->product) throw new Exception('Product not found');

            $this->product = $this->retryThrottled(fn() => ProductService::get($this->context, $this->product->getNumber()));

            //output
            $headers = ['Number', 'Name', 'Active', 'Licensee Auto Create', 'Discounts'];

            $rows[] = [
                $this->product->getNumber(),
                $this->product->getName(),
                ($this->product->getActive()) ? 'true' : 'false',
                ($this->product->getLicenseeAutoCreate()) ? 'true' : 'false',
                $this->discountsOutput($this->product->getProductDiscounts())
            ];

            $this->success('ProductService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductService::get', $exception);
        }
    }

    public function listProduct()
    {
        try {

            $products = $this->retryThrottled(fn() => ProductService::getList($this->context));

            $headers = ['Number', 'Name', 'Active', 'Licensee Auto Create', 'Discounts'];

            $rows = [];

            /** @var  $product Product */
            foreach ($products as $product) {

                $rows[] = [
                    $product->getNumber(),
                    $product->getName(),
                    ($product->getActive()) ? 'true' : 'false',
                    ($product->getLicenseeAutoCreate()) ? 'true' : 'false',
                    $this->discountsOutput($product->getProductDiscounts())
                ];
            }

            $this->success('ProductService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductService::getList', $exception);
        }
    }

    public function updateProduct()
    {
        try {

            if (!$this->product) throw new Exception('Product not found');

            $number = $this->product->getNumber();

            $this->product->setNumber($this->faker->bothify('P-########'));
            $this->product->setName($this->faker->sentence(6, true));
            $this->product->setVersion($this->faker->randomFloat(2));
            $this->product->setLicenseeAutoCreate($this->faker->boolean(70));

            $this->product = $this->retryThrottled(fn() => ProductService::update($this->context, $number, $this->product));
            $this->cleanUpProductLater($this->product->getNumber());

            //output
            $headers = ['Number', 'Name', 'Active', 'Licensee Auto Create', 'Discounts'];
            $rows[] = [
                $this->product->getNumber(),
                $this->product->getName(),
                ($this->product->getActive()) ? 'true' : 'false',
                ($this->product->getLicenseeAutoCreate()) ? 'true' : 'false',
                $this->discountsOutput($this->product->getProductDiscounts())
            ];

            $this->success('ProductService::update');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductService::update', $exception);
        }
    }

    public function deleteProduct()
    {
        try {

            if (!$this->product) throw new Exception('Product not found');

            $this->retryThrottled(fn() => ProductService::delete($this->context, $this->product->getNumber()));
            unset($this->cleanups['product']);

            //output
            $this->success('ProductService::delete');

        } catch (Exception $exception) {
            //output
            $this->error('ProductService::delete', $exception);
        }
    }

    public function createProductModule()
    {
        try {

            if (!$this->product) throw new Exception('Product not found');

            $productModule = new ProductModule();
            $productModule->setNumber($this->faker->bothify('PM-########'));
            $productModule->setName($this->faker->sentence(6, true));
            $productModule->setActive(true);
            $productModule->setLicensingModel('Subscription');

            $this->productModule = $this->retryThrottled(fn() => ProductModuleService::create($this->context, $this->product->getNumber(), $productModule));

            //output
            $headers = ['Number', 'Name', 'Active', 'LicensingModel'];
            $rows[] = [
                $this->productModule->getNumber(),
                $this->productModule->getName(),
                ($this->productModule->getActive()) ? 'true' : 'false',
                $this->productModule->getLicensingModel()
            ];

            $this->success('ProductModuleService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductModuleService::create', $exception);
        }
    }

    public function getProductModule()
    {
        try {

            if (!$this->productModule) throw new Exception('ProductModule not found');

            $this->productModule = $this->retryThrottled(fn() => ProductModuleService::get($this->context, $this->productModule->getNumber()));

            //output
            $headers = ['Number', 'Name', 'Active', 'LicensingModel'];

            $rows[] = [
                $this->productModule->getNumber(),
                $this->productModule->getName(),
                ($this->productModule->getActive()) ? 'true' : 'false',
                $this->productModule->getLicensingModel()
            ];

            $this->success('ProductModuleService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductModuleService::get', $exception);
        }
    }

    public function listProductModule()
    {
        try {

            $productModules = $this->retryThrottled(fn() => ProductModuleService::getList($this->context));

            $headers = ['Number', 'Name', 'Active', 'LicensingModel'];

            $rows = [];

            /** @var  $productModule ProductModule */
            foreach ($productModules as $productModule) {

                $rows[] = [
                    $productModule->getNumber(),
                    $productModule->getName(),
                    ($productModule->getActive()) ? 'true' : 'false',
                    $productModule->getLicensingModel()
                ];
            }

            $this->success('ProductModuleService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductModuleService::getList', $exception);
        }
    }

    public function updateProductModule()
    {
        try {
            if (!$this->productModule) throw new Exception('ProductModule not found');

            $number = $this->productModule->getNumber();

            $this->productModule->setName($this->faker->sentence(6, true));

            $this->productModule = $this->retryThrottled(fn() => ProductModuleService::update($this->context, $number, $this->productModule));

            //output
            $headers = ['Number', 'Name', 'Active', 'LicensingModel'];
            $rows[] = [
                $this->productModule->getNumber(),
                $this->productModule->getName(),
                ($this->productModule->getActive()) ? 'true' : 'false',
                $this->productModule->getLicensingModel()
            ];

            $this->success('ProductModuleService::update');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('ProductModuleService::update', $exception);
        }
    }

    public function deleteProductModule()
    {
        try {

            if (!$this->productModule) throw new Exception('ProductModule not found');

            $this->retryThrottled(fn() => ProductModuleService::delete($this->context, $this->productModule->getNumber()));

            //output
            $this->success('ProductModuleService::delete');

        } catch (Exception $exception) {
            //output
            $this->error('ProductModuleService::delete', $exception);
        }
    }

    public function createLicenseTemplate()
    {
        try {

            $licenseTemplate = new LicenseTemplate();
            $licenseTemplate->setNumber($this->faker->bothify('LT-########'));
            $licenseTemplate->setName($this->faker->sentence(6, true));
            $licenseTemplate->setActive(true);
            $licenseTemplate->setLicenseType('TIMEVOLUME');
            $licenseTemplate->setTimeVolume(30);
            $licenseTemplate->setPrice($this->faker->randomFloat(2, 0, 100));
            $licenseTemplate->setCurrency('EUR');

            $this->licenseeTemplate = $this->retryThrottled(fn() => LicenseTemplateService::create($this->context, $this->productModule->getNumber(), $licenseTemplate));

            //output
            $headers = ['Number', 'Name', 'Active', 'LicenseType', 'Price', 'Currency'];
            $rows[] = [
                $this->licenseeTemplate->getNumber(),
                $this->licenseeTemplate->getName(),
                ($this->licenseeTemplate->getActive()) ? 'true' : 'false',
                $this->licenseeTemplate->getLicenseType(),
                $this->licenseeTemplate->getPrice(),
                $this->licenseeTemplate->getCurrency(),
            ];

            $this->success('LicenseTemplateService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseTemplateService::create', $exception);
        }
    }

    public function getLicenseTemplate()
    {
        try {

            if (!$this->licenseeTemplate) throw new Exception('LicenseeTemplate not found');

            $this->licenseeTemplate = $this->retryThrottled(fn() => LicenseTemplateService::get($this->context, $this->licenseeTemplate->getNumber()));

            //output
            $headers = ['Number', 'Name', 'Active', 'LicenseType', 'Price', 'Currency'];
            $rows[] = [
                $this->licenseeTemplate->getNumber(),
                $this->licenseeTemplate->getName(),
                ($this->licenseeTemplate->getActive()) ? 'true' : 'false',
                $this->licenseeTemplate->getLicenseType(),
                $this->licenseeTemplate->getPrice(),
                $this->licenseeTemplate->getCurrency(),
            ];

            $this->success('LicenseTemplateService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseTemplateService::get', $exception);
        }
    }

    public function listLicenseTemplate()
    {
        try {

            $licenseTemplates = $this->retryThrottled(fn() => LicenseTemplateService::getList($this->context));

            $headers = ['Number', 'Name', 'Active', 'LicenseType', 'Price', 'Currency'];

            $rows = [];

            /** @var  $licenseTemplate LicenseTemplate */
            foreach ($licenseTemplates as $licenseTemplate) {

                $rows[] = [
                    $licenseTemplate->getNumber(),
                    $licenseTemplate->getName(),
                    ($licenseTemplate->getActive()) ? 'true' : 'false',
                    $licenseTemplate->getLicenseType(),
                    $licenseTemplate->getPrice(),
                    $licenseTemplate->getCurrency(),
                ];
            }

            $this->success('LicenseTemplateService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseTemplateService::getList', $exception);
        }
    }

    public function updateLicenseTemplate()
    {
        try {

            if (!$this->licenseeTemplate) throw new Exception('LicenseeTemplate not found');

            $this->licenseeTemplate->setName($this->faker->sentence(6, true));
            $this->licenseeTemplate->setPrice($this->faker->randomFloat(2, 0, 100));

            $this->licenseeTemplate = $this->retryThrottled(fn() => LicenseTemplateService::update($this->context, $this->licenseeTemplate->getNumber(), $this->licenseeTemplate));

            //output
            $headers = ['Number', 'Name', 'Active', 'LicenseType', 'Price', 'Currency'];
            $rows[] = [
                $this->licenseeTemplate->getNumber(),
                $this->licenseeTemplate->getName(),
                ($this->licenseeTemplate->getActive()) ? 'true' : 'false',
                $this->licenseeTemplate->getLicenseType(),
                $this->licenseeTemplate->getPrice(),
                $this->licenseeTemplate->getCurrency(),
            ];

            $this->success('LicenseTemplateService::update');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseTemplateService::update', $exception);
        }
    }

    public function deleteLicenseTemplate()
    {
        try {

            if (!$this->licenseeTemplate) throw new Exception('LicenseeTemplate not found');

            $this->retryThrottled(fn() => LicenseTemplateService::delete($this->context, $this->licenseeTemplate->getNumber()));

            //output
            $this->success('LicenseTemplateService::delete');

        } catch (Exception $exception) {
            //output
            $this->error('LicenseTemplateService::delete', $exception);
        }
    }

    public function createLicensee()
    {
        try {
            $licensee = new Licensee();
            $licensee->setNumber($this->faker->bothify('L-########'));
            $licensee->setName($this->faker->sentence(6, true));
            $licensee->setActive(true);

            $this->licensee = $this->retryThrottled(fn() => LicenseeService::create($this->context, $this->product->getNumber(), $licensee));

            //output
            $headers = ['Number', 'Name', 'Active'];
            $rows[] = [
                $this->licensee->getNumber(),
                $this->licensee->getName(),
                ($this->licensee->getActive()) ? 'true' : 'false',
            ];

            $this->success('LicenseeService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::create', $exception);
        }
    }

    public function getLicensee()
    {
        try {

            if (!$this->licensee) throw new Exception('Licensee not found');

            $this->licensee = $this->retryThrottled(fn() => LicenseeService::get($this->context, $this->licensee->getNumber()));

            //output
            $headers = ['Number', 'Name', 'Active'];
            $rows[] = [
                $this->licensee->getNumber(),
                $this->licensee->getName(),
                ($this->licensee->getActive()) ? 'true' : 'false',
            ];

            $this->success('LicenseeService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::get', $exception);
        }
    }

    public function listLicensee()
    {
        try {

            $licensees = $this->retryThrottled(fn() => LicenseeService::getList($this->context));

            $headers = ['Number', 'Name', 'Active'];

            $rows = [];

            /** @var  $licensee Licensee */
            foreach ($licensees as $licensee) {

                $rows[] = [
                    $licensee->getNumber(),
                    $licensee->getName(),
                    ($licensee->getActive()) ? 'true' : 'false',
                ];
            }

            $this->success('LicenseeService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::getList', $exception);
        }
    }

    public function updateLicensee()
    {
        try {

            if (!$this->licensee) throw new Exception('Licensee not found');

            $this->licensee->setName($this->faker->sentence(6, true));

            $this->licensee = $this->retryThrottled(fn() => LicenseeService::update($this->context, $this->licensee->getNumber(), $this->licensee));

            //output
            $headers = ['Number', 'Name', 'Active'];
            $rows[] = [
                $this->licensee->getNumber(),
                $this->licensee->getName(),
                ($this->licensee->getActive()) ? 'true' : 'false',
            ];

            $this->success('LicenseeService::update');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::update', $exception);
        }
    }

    public function deleteLicensee()
    {
        try {

            if (!$this->licensee) throw new Exception('Licensee not found');

            $this->retryThrottled(fn() => LicenseeService::delete($this->context, $this->licensee->getNumber()));

            //output
            $this->success('LicenseeService::delete');

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::delete', $exception);
        }
    }

    public function validate()
    {
        try {
            $validationParameters = new ValidationParameters();
            $validationParameters->setLicenseeName($this->faker->uuid);
            $validationParameters->setProductNumber($this->product->getNumber());
            $validationParameters->setLicenseeName($this->licensee->getName());

            $validationResult = $this->retryThrottled(fn() => LicenseeService::validate($this->context, $this->licensee->getNumber(), $validationParameters));

            $validation = $validationResult->getProductModuleValidation($this->productModule->getNumber());

            //output
            $headers = ['Product Module Number', 'Product Module Name', 'Licensing Model', 'Valid'];
            $rows[] = [
                $validation['productModuleNumber'],
                $validation['productModuleName'],
                $validation['licensingModel'],
                $validation['valid'],
            ];

            $this->success('LicenseeService::validate');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::validate', $exception);
        }
    }

    public function validateDryRun()
    {
        try {
            $validationParameters = (new ValidationParameters())
                ->setProductNumber($this->product->getNumber())
                ->setDryRun(true);

            $validationResult = $this->retryThrottled(fn() => ValidationService::validate($this->context, $this->licensee->getNumber(), $validationParameters));
            $validation = $validationResult->getProductModuleValidation($this->productModule->getNumber());

            $this->success('ValidationService::validate (dry run)');
            $this->table(['Product Module Number', 'Valid'], [[$validation['productModuleNumber'], $validation['valid']]]);

        } catch (Exception $exception) {
            $this->error('ValidationService::validate (dry run)', $exception);
        }
    }

    public function validateSignedAndOffline()
    {
        try {
            // A key pair for this run. A real application creates it once, keeps the private key secret and
            // ships only the public key.
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $privateKey);
            $publicKey = openssl_pkey_get_details($key)['key'];

            $token = (new Token())
                ->setTokenType(Constants::TOKEN_TYPE_APIKEY)
                ->setPrivateKey($privateKey);
            $apiKey = $this->retryThrottled(fn() => TokenService::create($this->context, $token))->getNumber();
            // the number of an API key is the key itself: do not print it
            $this->cleanups['the API key'] = fn() => $this->retryThrottled(fn() => TokenService::delete($this->context, $apiKey));

            $signed = (new Context())
                ->setBaseUrl($this->setting('NETLICENSING_BASE_URL', self::BASE_URL))
                ->setSecurityMode(Constants::APIKEY_IDENTIFICATION)
                ->setApiKey($apiKey)
                ->setPublicKey($publicKey);
            $parameters = (new ValidationParameters())->setProductNumber($this->product->getNumber());
            $module = $this->productModule->getNumber();
            $licensee = $this->licensee->getNumber();

            $this->retryThrottled(fn() => ValidationService::validate($signed, $licensee, $parameters));
            $this->success('ValidationService::validate (signed)');

            $file = $this->retryThrottled(fn() => ValidationService::retrieveValidationFile($signed, $licensee, $parameters));
            $this->success('ValidationService::retrieveValidationFile');

            $offline = (new Context())->setPublicKey($publicKey);
            if (!$this->retryThrottled(fn() => ValidationService::validateOffline($offline, $file))->getProductModuleValidation($module)) {
                throw new Exception('The offline result has no validation of ' . $module);
            }
            $this->success('ValidationService::validateOffline');

            $otherKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            try {
                $this->retryThrottled(fn() => ValidationService::validateOffline(
                    (new Context())->setPublicKey(openssl_pkey_get_details($otherKey)['key']), $file));
                throw new Exception('A file checked with the wrong public key was accepted');
            } catch (BadSignatureException) {
                $this->success('ValidationService::validateOffline refuses another key');
            }

            $this->cleanups['the API key']();
            unset($this->cleanups['the API key']);

        } catch (Exception $exception) {
            $this->error('Signed and offline validation', $exception);
        }
    }

    public function bundle()
    {
        try {
            $bundle = (new Bundle())
                ->setNumber($this->faker->bothify('B-########'))
                ->setName('Demo bundle')
                ->setPrice(9.99)
                ->setCurrency('EUR')
                ->setLicenseTemplateNumbers([$this->licenseeTemplate->getNumber()]);

            $bundle = $this->retryThrottled(fn() => BundleService::create($this->context, $bundle));
            $number = $bundle->getNumber();
            $this->cleanups["bundle $number"] = fn() => $this->retryThrottled(fn() => BundleService::delete($this->context, $number));
            $this->success('BundleService::create');

            $bundle = $this->retryThrottled(fn() => BundleService::get($this->context, $bundle->getNumber()));
            $this->success('BundleService::get');

            $bundle = $this->retryThrottled(fn() => BundleService::update($this->context, $bundle->getNumber(), (new Bundle())->setDescription('Updated')));
            $this->success('BundleService::update');

            $this->retryThrottled(fn() => BundleService::getList($this->context));
            $this->success('BundleService::getList');

            $licenses = $this->retryThrottled(fn() => BundleService::obtain($this->context, $bundle->getNumber(), $this->licensee->getNumber()));
            $this->success('BundleService::obtain');

            $this->table(['Bundle', 'License Templates', 'Licenses Obtained'], [[
                $bundle->getNumber(),
                implode(', ', $bundle->getLicenseTemplateNumbers()),
                count($licenses),
            ]]);

            foreach ($licenses as $license) {
                $this->retryThrottled(fn() => LicenseService::delete($this->context, $license->getNumber()));
            }

            $this->retryThrottled(fn() => BundleService::delete($this->context, $bundle->getNumber()));
            unset($this->cleanups['bundle ' . $bundle->getNumber()]);
            $this->success('BundleService::delete');

        } catch (Exception $exception) {
            $this->error('BundleService', $exception);
        }
    }

    public function notification()
    {
        try {
            $notification = (new Notification())
                ->setNumber($this->faker->bothify('N-########'))
                ->setName('Demo webhook')
                ->setActive(false)
                ->setProtocol(Constants::NOTIFICATION_PROTOCOL_WEBHOOK)
                ->setEndpoint('https://example.com/netlicensing-webhook')
                ->setEvents([Constants::NOTIFICATION_EVENT_LICENSE_CREATED]);

            $notification = $this->retryThrottled(fn() => NotificationService::create($this->context, $notification));
            $number = $notification->getNumber();
            $this->cleanups["notification $number"] = fn() => $this->retryThrottled(fn() => NotificationService::delete($this->context, $number));
            $this->success('NotificationService::create');

            $notification = $this->retryThrottled(fn() => NotificationService::update($this->context, $notification->getNumber(),
                (new Notification())->setEvents([Constants::NOTIFICATION_EVENT_LICENSEE_CREATED, Constants::NOTIFICATION_EVENT_LICENSE_CREATED])));
            $this->success('NotificationService::update');

            $this->retryThrottled(fn() => NotificationService::get($this->context, $notification->getNumber()));
            $this->success('NotificationService::get');

            $this->retryThrottled(fn() => NotificationService::getList($this->context));
            $this->success('NotificationService::getList');

            $this->table(['Notification', 'Events', 'Endpoint'], [[
                $notification->getNumber(),
                implode(', ', $notification->getEvents()),
                $notification->getEndpoint(),
            ]]);

            $this->retryThrottled(fn() => NotificationService::delete($this->context, $notification->getNumber()));
            unset($this->cleanups['notification ' . $notification->getNumber()]);
            $this->success('NotificationService::delete');

        } catch (Exception $exception) {
            $this->error('NotificationService', $exception);
        }
    }

    public function transfer()
    {
        try {

            $licensee = new Licensee();
            $licensee->setNumber($this->faker->bothify('L-########'));
            $licensee->setName($this->faker->sentence(6, true));
            $licensee->setActive(true);

            $licensee = $this->retryThrottled(fn() => LicenseeService::create($this->context, $this->product->getNumber(), $licensee));

            $this->licensee->setMarkedForTransfer(true);

            $this->licensee = $this->retryThrottled(fn() => LicenseeService::update($this->context, $this->licensee->getNumber(), $this->licensee));

            $this->retryThrottled(fn() => LicenseeService::transfer($this->context, $licensee->getNumber(), $this->licensee->getNumber()));

            // NetLicensing deletes the source licensee once its licenses have moved

            $this->licensee = $licensee;

            //output
            $headers = ['Number', 'Name', 'Active'];
            $rows[] = [
                $this->licensee->getNumber(),
                $this->licensee->getName(),
                ($this->licensee->getActive()) ? 'true' : 'false',
            ];

            $this->success('LicenseeService::transfer');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseeService::transfer', $exception);
        }
    }

    public function createLicense()
    {
        try {
            $license = new License();
            $license->setNumber($this->faker->bothify('LC-########'));
            $license->setName($this->faker->sentence(6, true));
            $license->setStartDate('now');
            $license->setActive(true);

            $this->license = $this->retryThrottled(fn() => LicenseService::create($this->context, $this->licensee->getNumber(), $this->licenseeTemplate->getNumber(), $license));

            //output
            $headers = ['Number', 'Name'];
            $rows[] = [
                $this->license->getNumber(),
                $this->license->getName(),
            ];

            $this->success('LicenseService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseService::create', $exception);
        }
    }

    public function getLicense()
    {
        try {

            if (!$this->license) throw new Exception('License not found');

            $this->license = $this->retryThrottled(fn() => LicenseService::get($this->context, $this->license->getNumber()));

            //output
            $headers = ['Number', 'Name'];
            $rows[] = [
                $this->license->getNumber(),
                $this->license->getName(),
            ];

            $this->success('LicenseService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseService::get', $exception);
        }
    }

    public function listLicense()
    {
        try {

            $licenses = $this->retryThrottled(fn() => LicenseService::getList($this->context));

            $headers = ['Number', 'Name'];

            $rows = [];

            /** @var  $license License */
            foreach ($licenses as $license) {

                $rows[] = [
                    $license->getNumber(),
                    $license->getName(),
                ];
            }

            $this->success('LicenseService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseService::getList', $exception);
        }
    }

    public function updateLicense()
    {
        try {

            if (!$this->license) throw new Exception('License not found');

            $this->license->setName($this->faker->sentence(6, true));

            $this->license = $this->retryThrottled(fn() => LicenseService::update($this->context, $this->license->getNumber(), $this->license));

            //output
            $headers = ['Number', 'Name'];
            $rows[] = [
                $this->license->getNumber(),
                $this->license->getName(),
            ];

            $this->success('LicenseService::update');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('LicenseService::update', $exception);
        }
    }

    public function deleteLicense()
    {
        try {

            if (!$this->license) throw new Exception('License not found');

            $this->retryThrottled(fn() => LicenseService::delete($this->context, $this->license->getNumber()));

            //output
            $this->success('LicenseService::delete');

        } catch (Exception $exception) {
            //output
            $this->error('LicenseService::delete', $exception);
        }
    }

    public function createTransaction()
    {
        try {

            $transaction = new Transaction();
            $transaction->setNumber($this->faker->bothify('TR-########'));
            $transaction->setStatus('PENDING');
            $transaction->setSource('SHOP');

            $this->transaction = $this->retryThrottled(fn() => TransactionService::create($this->context, $transaction));

            //output
            $headers = ['Number', 'Status'];
            $rows[] = [
                $this->transaction->getNumber(),
                $this->transaction->getStatus(),
            ];

            $this->success('TransactionService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TransactionService::create', $exception);
        }
    }

    public function getTransaction()
    {
        try {

            if (!$this->transaction) throw new Exception('Transaction not found');

            $this->transaction = $this->retryThrottled(fn() => NetLicensing\TransactionService::get($this->context, $this->transaction->getNumber()));

            //output
            $headers = ['Number', 'Status'];
            $rows[] = [
                $this->transaction->getNumber(),
                $this->transaction->getStatus(),
            ];

            $this->success('TransactionService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TransactionService::get', $exception);
        }
    }

    public function listTransaction()
    {
        try {

            $transactions = $this->retryThrottled(fn() => TransactionService::getList($this->context));

            $headers = ['Number', 'Status'];

            $rows = [];

            /** @var  $transaction Transaction */
            foreach ($transactions as $transaction) {

                $rows[] = [
                    $transaction->getNumber(),
                    $transaction->getStatus(),
                ];
            }

            $this->success('TransactionService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TransactionService::getList', $exception);
        }
    }

    public function updateTransaction()
    {
        try {

            if (!$this->transaction) throw new Exception('Transaction not found');

            $this->transaction->setStatus('CLOSED');

            $this->transaction = $this->retryThrottled(fn() => TransactionService::update($this->context, $this->transaction->getNumber(), $this->transaction));

            //output
            $headers = ['Number', 'Status'];
            $rows[] = [
                $this->transaction->getNumber(),
                $this->transaction->getStatus(),
            ];

            $this->success('TransactionService::update');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TransactionService::update', $exception);
        }
    }

    public function createToken()
    {
        try {

            $token = new Token();
            $token->setNumber($this->faker->bothify('T-########'));
            $token->setTokenType('SHOP');
            $token->setLicenseeNumber($this->licensee->getNumber());

            $this->token = $this->retryThrottled(fn() => TokenService::create($this->context, $token));
            $number = $this->token->getNumber();
            $this->cleanups["token $number"] = fn() => $this->retryThrottled(fn() => TokenService::delete($this->context, $number));

            //output
            $headers = ['Number', 'Type', 'Expiration Time'];
            $rows[] = [
                $this->token->getNumber(),
                $this->token->getTokenType(),
                $this->token->getExpirationTime(),
            ];

            $this->success('TokenService::create');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TokenService::create', $exception);
        }
    }

    public function getToken()
    {
        try {

            if (!$this->token) throw new Exception('Token not found');

            $this->token = $this->retryThrottled(fn() => TokenService::get($this->context, $this->token->getNumber()));

            //output
            $headers = ['Number', 'Type', 'Expiration Time'];
            $rows[] = [
                $this->token->getNumber(),
                $this->token->getTokenType(),
                $this->token->getExpirationTime(),
            ];

            $this->success('TokenService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TokenService::get', $exception);
        }
    }

    public function listToken()
    {
        try {

            $tokens = $this->retryThrottled(fn() => TokenService::getList($this->context));

            $headers = ['Number', 'Type', 'Expiration Time'];

            $rows = [];

            /** @var  $token Token */
            foreach ($tokens as $token) {

                $rows[] = [
                    $token->getNumber(),
                    $token->getTokenType(),
                    $token->getExpirationTime(),
                ];
            }

            $this->success('TokenService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('TokenService::getList', $exception);
        }
    }

    public function deleteToken()
    {
        try {

            if (!$this->token) throw new Exception('Token not found');

            $this->retryThrottled(fn() => TokenService::delete($this->context, $this->token->getNumber()));
            unset($this->cleanups['token ' . $this->token->getNumber()]);

            //output
            $this->success('TokenService::delete');

        } catch (Exception $exception) {
            //output
            $this->error('TokenService::delete', $exception);
        }
    }

    public function getPaymentMethod()
    {
        try {
            $paymentMethod = $this->retryThrottled(fn() => PaymentMethodService::get($this->context, 'PAYPAL'));

            //output
            $headers = ['Number'];
            $rows[] = [
                $paymentMethod->getNumber(),
            ];

            $this->success('PaymentMethodService::get');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('PaymentMethodService::get', $exception);
        }
    }

    public function listPaymentMethod()
    {
        try {
            $paymentMethods = $this->retryThrottled(fn() => PaymentMethodService::getList($this->context));

            //output
            $headers = ['Number'];

            $rows = [];

            /** @var  $paymentMethod PaymentMethod */
            foreach ($paymentMethods as $paymentMethod) {

                $rows[] = [
                    $paymentMethod->getNumber(),
                ];
            }

            $this->success('PaymentMethodService::getList');
            $this->table($headers, $rows);

        } catch (Exception $exception) {
            //output
            $this->error('PaymentMethodService::getList', $exception);
        }
    }

    private function statuses()
    {

        $headers = ['Operation', 'Status', 'Message'];
        asort($this->statuses);
        $this->table($headers, $this->statuses);
    }

    private function discountsOutput($discounts): string
    {
        $output = '';

        foreach ($discounts as $discount) {
            $output .= $discount . " ";
        }

        return $output;
    }

    private function success($apiMethod)
    {
        line($apiMethod . ' - OK');

        $this->statuses[$apiMethod] = [$apiMethod, 'OK'];
    }

    private function error($apiMethod, Exception $exception)
    {
        err($apiMethod . ' - ERROR');
        line((string)$exception);

        $this->statuses[$apiMethod] = [$apiMethod, 'ERROR', $exception->getMessage()];

        // ends the run; what was created is still deleted
        throw new RuntimeException($apiMethod . ' failed', 0, $exception);
    }

    private function table(array $headers, ?array $rows = null)
    {
        $table = new Table($headers, $rows ?? []);

        $table->display();
    }
}


NetLicensingDemo::run();
