<?php

use NetLicensing\Bundle;
use NetLicensing\BundleService;
use NetLicensing\Constants;
use NetLicensing\Country;
use NetLicensing\License;
use NetLicensing\Licensee;
use NetLicensing\LicenseeService;
use NetLicensing\LicenseService;
use NetLicensing\LicenseTemplate;
use NetLicensing\LicenseTemplateService;
use NetLicensing\LicensingModelService;
use NetLicensing\MalformedArgumentsException;
use NetLicensing\Notification;
use NetLicensing\NotificationService;
use NetLicensing\Page;
use NetLicensing\PaymentMethod;
use NetLicensing\PaymentMethodService;
use NetLicensing\Product;
use NetLicensing\ProductDiscount;
use NetLicensing\ProductModule;
use NetLicensing\ProductModuleService;
use NetLicensing\ProductService;
use NetLicensing\ReportingService;
use NetLicensing\Tests\FakeServer;
use NetLicensing\Token;
use NetLicensing\TokenService;
use NetLicensing\Transaction;
use NetLicensing\TransactionService;
use NetLicensing\UtilityService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ServicesTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        FakeServer::start();
    }

    protected function setUp(): void
    {
        FakeServer::reset();
    }

    private const BASE_PATH = '/core/v2/rest/';

    /**
     * service, entity class, item type, endpoint, create arguments before the entity, parameter create adds
     */
    public static function entityServices(): array
    {
        return [
            'product' => [ProductService::class, Product::class, 'Product', 'product', [], []],
            'product module' => [ProductModuleService::class, ProductModule::class, 'ProductModule', 'productmodule', ['P1'], ['productNumber' => 'P1']],
            'license template' => [LicenseTemplateService::class, LicenseTemplate::class, 'LicenseTemplate', 'licensetemplate', ['M1'], ['productModuleNumber' => 'M1']],
            'licensee' => [LicenseeService::class, Licensee::class, 'Licensee', 'licensee', ['P1'], ['productNumber' => 'P1']],
            'license' => [LicenseService::class, License::class, 'License', 'license', ['L1', 'T1'], ['licenseeNumber' => 'L1', 'licenseTemplateNumber' => 'T1']],
            'transaction' => [TransactionService::class, Transaction::class, 'Transaction', 'transaction', [], []],
            'token' => [TokenService::class, Token::class, 'Token', 'token', [], []],
            'bundle' => [BundleService::class, Bundle::class, 'Bundle', 'bundle', [], []],
            'notification' => [NotificationService::class, Notification::class, 'Notification', 'notification', [], []],
        ];
    }

    #[DataProvider('entityServices')]
    public function testCreate(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respondItems([[$type, ['number' => 'N1', 'name' => 'Created']]]);

        $entity = $service::create(FakeServer::context(), ...[...$args, new $class(['name' => 'New'])]);

        $request = FakeServer::lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame(self::BASE_PATH . $endpoint, $request['path']);
        $this->assertSame('New', $request['params']['name']);
        foreach ($added as $key => $value) {
            $this->assertSame($value, $request['params'][$key]);
        }

        $this->assertInstanceOf($class, $entity);
        $this->assertSame('N1', $entity->getNumber());
        $this->assertTrue($entity->exists);
    }

    #[DataProvider('entityServices')]
    public function testGet(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respondItems([[$type, ['number' => 'N 1', 'active' => 'true']]]);

        $entity = $service::get(FakeServer::context(), 'N 1');

        $request = FakeServer::lastRequest();
        $this->assertSame('GET', $request['method']);
        $this->assertSame(self::BASE_PATH . $endpoint . '/N%201', $request['path']);
        $this->assertSame('Basic ' . base64_encode('vendor:secret'), $request['headers']['AUTHORIZATION']);
        $this->assertSame('application/json', $request['headers']['ACCEPT']);
        $this->assertInstanceOf($class, $entity);
        $this->assertSame('N 1', $entity->getNumber());
        $this->assertTrue($entity->exists);
    }

    #[DataProvider('entityServices')]
    public function testGetReturnsNullWithoutItems(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respondItems([]);

        $this->assertNull($service::get(FakeServer::context(), 'N1'));
    }

    #[DataProvider('entityServices')]
    public function testGetRejectsEmptyNumber(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        $this->expectException(MalformedArgumentsException::class);
        $service::get(FakeServer::context(), '');
    }

    #[DataProvider('entityServices')]
    public function testGetList(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respondItems([[$type, ['number' => 'N1']], [$type, ['number' => 'N2']]],
            ['pagenumber' => 1, 'itemsnumber' => 2, 'totalpages' => 3, 'totalitems' => 6]);

        $page = $service::getList(FakeServer::context(), 'page=1;items=2');

        $request = FakeServer::lastRequest();
        $this->assertSame('GET', $request['method']);
        $this->assertSame(self::BASE_PATH . $endpoint, $request['path']);
        $this->assertSame(['filter' => 'page=1;items=2'], $request['params']);

        $this->assertInstanceOf(Page::class, $page);
        $this->assertCount(2, $page);
        $this->assertContainsOnlyInstancesOf($class, $page->getContent());
        $this->assertSame('N2', $page[1]->getNumber());
        $this->assertSame([1, 2, 3, 6, true], [$page->getPageNumber(), $page->getItemsNumber(),
            $page->getTotalPages(), $page->getTotalItems(), $page->hasNext()]);
    }

    #[DataProvider('entityServices')]
    public function testGetListWithoutFilterSendsNoParameters(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respondItems([]);

        $page = $service::getList(FakeServer::context());

        $this->assertSame([], FakeServer::lastRequest()['params']);
        $this->assertCount(0, $page);
        $this->assertFalse($page->hasNext());
    }

    public static function updatableServices(): array
    {
        return array_filter(self::entityServices(), fn($spec) => method_exists($spec[0], 'update'));
    }

    public static function deletableServices(): array
    {
        return array_filter(self::entityServices(), fn($spec) => method_exists($spec[0], 'delete'));
    }

    #[DataProvider('updatableServices')]
    public function testUpdate(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respondItems([[$type, ['number' => 'N1', 'name' => 'Changed']]]);

        $entity = $service::update(FakeServer::context(), 'N1', new $class(['name' => 'Changed']));

        $request = FakeServer::lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame(self::BASE_PATH . $endpoint . '/N1', $request['path']);
        $this->assertSame('Changed', $request['params']['name']);
        $this->assertSame('Changed', $entity->getName());
    }

    #[DataProvider('deletableServices')]
    public function testDelete(string $service, string $class, string $type, string $endpoint, array $args, array $added)
    {
        FakeServer::respond(204, null, null);

        $cascades = (new ReflectionMethod($service, 'delete'))->getNumberOfParameters() === 3;
        $cascades ? $service::delete(FakeServer::context(), 'N1', true) : $service::delete(FakeServer::context(), 'N1');

        $request = FakeServer::lastRequest();
        $this->assertSame('DELETE', $request['method']);
        $this->assertSame(self::BASE_PATH . $endpoint . '/N1', $request['path']);
        $this->assertSame($cascades ? ['forceCascade' => 'true'] : [], $request['params']);
    }

    public function testDeleteWithoutCascadeSendsFalse()
    {
        FakeServer::respond(204, null, null);

        ProductService::delete(FakeServer::context(), 'P1');

        $this->assertSame(['forceCascade' => 'false'], FakeServer::lastRequest()['params']);
    }

    public function testVendorNumberIsSent()
    {
        FakeServer::respondItems([]);

        ProductService::getList(FakeServer::context()->setVendorNumber('V1'));

        $this->assertSame(['vendorNumber' => 'V1'], FakeServer::lastRequest()['params']);
    }

    public function testLicenseCreateAndUpdateWithTransaction()
    {
        FakeServer::respondItems([['License', ['number' => 'LC1']]]);
        FakeServer::respondItems([['License', ['number' => 'LC1']]]);

        LicenseService::create(FakeServer::context(), 'L1', 'T1', new License(), 'TR1');
        LicenseService::update(FakeServer::context(), 'LC1', new License(['active' => false]), 'TR2');

        [$create, $update] = FakeServer::requests();
        $this->assertSame('TR1', $create['params']['transactionNumber']);
        $this->assertSame(['active' => 'false', 'transactionNumber' => 'TR2'], $update['params']);
    }

    public function testProductDiscountsAreSentAsRepeatedParameter()
    {
        FakeServer::respondItems([['Product', ['number' => 'P1'], [
            ['discount', ['totalPrice' => '20', 'currency' => 'EUR', 'amountPercent' => '10']],
        ]]]);

        $product = (new Product(['name' => 'P']))
            ->addDiscount((new ProductDiscount())->setTotalPrice(10)->setCurrency('EUR')->setAmountFix(1))
            ->addDiscount((new ProductDiscount())->setTotalPrice(20)->setCurrency('EUR')->setAmountPercent(10));

        $created = ProductService::create(FakeServer::context(), $product);

        $this->assertSame(['10;EUR;1', '20;EUR;10%'], FakeServer::lastRequest()['params']['discount']);
        $this->assertCount(1, $created->getProductDiscounts());
        $this->assertSame(10.0, $created->getProductDiscounts()[0]->getAmountPercent());
    }

    public function testResolveDiscount()
    {
        FakeServer::respondItems([['LicenseTemplate', ['number' => 'D1', 'promoCode' => 'SAVE 10']]]);

        $template = ProductService::resolveDiscount(FakeServer::context(), 'P1', 'SAVE 10/x', '49.90');

        $request = FakeServer::lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame(self::BASE_PATH . 'product/P1/discount/SAVE%2010%2Fx/resolve', $request['path']);
        $this->assertSame(['cartTotal' => '49.90'], $request['params']);
        $this->assertInstanceOf(LicenseTemplate::class, $template);
        $this->assertSame('D1', $template->getNumber());
    }

    public function testResolveDiscountWithoutCartTotal()
    {
        FakeServer::respondItems([['LicenseTemplate', ['number' => 'D1']]]);

        ProductService::resolveDiscount(FakeServer::context(), 'P1', 'CODE');

        $this->assertSame([], FakeServer::lastRequest()['params']);
    }

    public function testResolveDiscountNeedsPromoCode()
    {
        $this->expectException(MalformedArgumentsException::class);
        ProductService::resolveDiscount(FakeServer::context(), 'P1', '');
    }

    public function testTransfer()
    {
        FakeServer::respond(204, null, null);

        LicenseeService::transfer(FakeServer::context(), 'L2', 'L1');

        $request = FakeServer::lastRequest();
        $this->assertSame(self::BASE_PATH . 'licensee/L2/transfer', $request['path']);
        $this->assertSame(['sourceLicenseeNumber' => 'L1'], $request['params']);
    }

    public function testTransferNeedsSourceLicensee()
    {
        $this->expectException(MalformedArgumentsException::class);
        LicenseeService::transfer(FakeServer::context(), 'L2', '');
    }

    public function testSendOrderConfirmation()
    {
        FakeServer::respond(204, null, null);

        TransactionService::sendOrderConfirmation(FakeServer::context(), 'TR1');

        $request = FakeServer::lastRequest();
        $this->assertSame('GET', $request['method']);
        $this->assertSame(self::BASE_PATH . 'transaction/TR1/sendorderconfirmation', $request['path']);
    }

    public function testTransactionKeepsLicenseTransactionJoins()
    {
        FakeServer::respondItems([['Transaction', ['number' => 'TR1', 'status' => 'CLOSED'], [
            ['licenseTransactionJoin', ['licenseNumber' => 'LC1', 'transactionNumber' => 'TR1']],
        ]]]);

        $transaction = TransactionService::get(FakeServer::context(), 'TR1');

        $joins = $transaction->getLicenseTransactionJoins();
        $this->assertCount(1, $joins);
        $this->assertSame('LC1', $joins[0]->getLicense()->getNumber());
        $this->assertSame('TR1', $joins[0]->getTransaction()->getNumber());
    }

    public function testPaymentMethods()
    {
        FakeServer::respondItems([['PaymentMethod', ['number' => 'PAYPAL', 'active' => 'true']]]);
        FakeServer::respondItems([['PaymentMethod', ['number' => 'PAYPAL', 'active' => 'true']]]);
        FakeServer::respondItems([['PaymentMethod', ['number' => 'PAYPAL', 'active' => 'false']]]);

        $this->assertTrue(PaymentMethodService::get(FakeServer::context(), 'PAYPAL')->getActive());
        $this->assertCount(1, PaymentMethodService::getList(FakeServer::context(), 'active=true'));
        $updated = PaymentMethodService::update(FakeServer::context(), 'PAYPAL', new PaymentMethod(['active' => false]));

        $this->assertFalse($updated->getActive());
        $this->assertSame(['active' => 'false'], FakeServer::lastRequest()['params']);
    }

    public function testBundleObtain()
    {
        FakeServer::respondItems([['License', ['number' => 'LC1']], ['License', ['number' => 'LC2']]]);

        $licenses = BundleService::obtain(FakeServer::context(), 'B1', 'L1', 'TR1');

        $request = FakeServer::lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame(self::BASE_PATH . 'bundle/B1/obtain', $request['path']);
        $this->assertSame(['licenseeNumber' => 'L1', 'transactionNumber' => 'TR1'], $request['params']);
        $this->assertCount(2, $licenses);
        $this->assertInstanceOf(License::class, $licenses[0]);
    }

    public function testBundleObtainNeedsLicensee()
    {
        $this->expectException(MalformedArgumentsException::class);
        BundleService::obtain(FakeServer::context(), 'B1', '');
    }

    public function testUtilityLists()
    {
        FakeServer::respondItems([['LicenseType', ['name' => 'FEATURE']], ['LicenseType', ['name' => 'QUANTITY']]]);
        FakeServer::respondItems([['LicensingModel', ['name' => 'Subscription']]]);
        FakeServer::respondItems([['Currency', ['name' => 'EUR']], ['Currency', ['name' => 'USD']]]);
        FakeServer::respondItems([['Country', ['code' => 'DE', 'name' => 'Germany', 'vatPercent' => '19', 'isEu' => 'true']]]);

        $types = UtilityService::listLicenseTypes(FakeServer::context());
        $models = UtilityService::listLicensingModels(FakeServer::context());
        $currencies = UtilityService::listCurrencies(FakeServer::context());
        $countries = UtilityService::listCountries(FakeServer::context(), 'isEu=true');

        $this->assertSame([['name' => 'FEATURE'], ['name' => 'QUANTITY']], $types->getContent());
        $this->assertSame([['name' => 'Subscription']], $models->getContent());
        $this->assertSame(['EUR', 'USD'], array_column($currencies->getContent(), 'name'));
        $this->assertInstanceOf(Country::class, $countries[0]);
        $this->assertSame(19.0, $countries[0]->getVatPercent());
        $this->assertTrue($countries[0]->getIsEu());

        $paths = array_column(FakeServer::requests(), 'path');
        $this->assertSame([self::BASE_PATH . 'utility/licenseTypes', self::BASE_PATH . 'utility/licensingModels',
            self::BASE_PATH . 'utility/currencies', self::BASE_PATH . 'utility/countries'], $paths);
    }

    public function testRenderPricingTable()
    {
        FakeServer::respond(200, '<html><body>Pricing</body></html>', 'text/html');

        $html = LicensingModelService::renderPricingTable(FakeServer::context(), 'M1');

        $request = FakeServer::lastRequest();
        $this->assertSame(self::BASE_PATH . 'licensingmodel/PricingTable/render', $request['path']);
        $this->assertSame(['productModuleNumber' => 'M1'], $request['params']);
        $this->assertSame('text/html', $request['headers']['ACCEPT']);
        $this->assertSame('<html><body>Pricing</body></html>', $html);
    }

    public function testGetReport()
    {
        FakeServer::respondItems([['Chart', [], [
            ['Properties', ['unit' => 'day', 'start' => '1', 'end' => '2']],
            ['RequestsPerDay', ['data' => '[[1764547200000,5176],[1764633600000,5156]]']],
            ['ValidationsPerDay', ['data' => 'not json']],
        ]]]);

        $report = ReportingService::getReport(FakeServer::context(), Constants::REPORT_REQUESTS_DAY, 'start=1;end=2');

        $request = FakeServer::lastRequest();
        $this->assertSame(self::BASE_PATH . 'reporting/requests-day', $request['path']);
        $this->assertSame(['filter' => 'start=1;end=2'], $request['params']);
        $this->assertSame('day', $report['Properties'][0]['unit']);
        $this->assertSame([[1764547200000, 5176], [1764633600000, 5156]], $report['RequestsPerDay'][0]['data']);
        $this->assertSame('not json', $report['ValidationsPerDay'][0]['data']);
    }

    public function testGetReportWithoutItems()
    {
        FakeServer::respondItems([]);

        $this->assertSame([], ReportingService::getReport(FakeServer::context(), 'requests-day'));
    }
}
