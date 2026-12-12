<?php

use NetLicensing\Bundle;
use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\ItemsToArrayConverter;
use NetLicensing\License;
use NetLicensing\Licensee;
use NetLicensing\LicenseTemplate;
use NetLicensing\Notification;
use NetLicensing\Page;
use NetLicensing\PaymentMethod;
use NetLicensing\Product;
use NetLicensing\ProductDiscount;
use NetLicensing\ProductModule;
use NetLicensing\Token;
use NetLicensing\Transaction;
use PHPUnit\Framework\TestCase;

class ModelTest extends TestCase
{
    public function testBundleLicenseTemplateNumbers()
    {
        $bundle = (new Bundle())->setLicenseTemplateNumbers(['T1', 'T2']);
        $this->assertSame('T1,T2', $bundle->asPropertiesMap()['licenseTemplateNumbers']);
        $this->assertSame(['T1', 'T2'], $bundle->getLicenseTemplateNumbers());

        $fromServer = new Bundle(['licenseTemplateNumbers' => 'T1, T2,', 'price' => '9.90', 'active' => 'true']);
        $this->assertSame(['T1', 'T2'], $fromServer->getLicenseTemplateNumbers());
        $this->assertSame(9.9, $fromServer->getPrice());
        $this->assertTrue($fromServer->getActive());
        $this->assertSame([], (new Bundle())->getLicenseTemplateNumbers());
    }

    public function testNotificationEvents()
    {
        $notification = (new Notification())
            ->setName('CRM')
            ->setProtocol(Constants::NOTIFICATION_PROTOCOL_WEBHOOK)
            ->setEvents([Constants::NOTIFICATION_EVENT_LICENSEE_CREATED, Constants::NOTIFICATION_EVENT_LICENSE_CREATED]);

        $this->assertSame('LICENSEE_CREATED,LICENSE_CREATED', $notification->asPropertiesMap()['events']);
        $this->assertSame(['LICENSEE_CREATED', 'LICENSE_CREATED'], $notification->getEvents());
        $this->assertSame(['WARNING_LEVEL_CHANGED'], (new Notification(['events' => 'WARNING_LEVEL_CHANGED']))->getEvents());
    }

    public function testBooleanAndNumberCasts()
    {
        $product = new Product(['active' => 'false', 'licenseeAutoCreate' => true, 'version' => 2]);
        $this->assertFalse($product->getActive());
        $this->assertTrue($product->getLicenseeAutoCreate());
        $this->assertSame(['active' => 'false', 'licenseeAutoCreate' => 'true', 'version' => '2'], $product->asPropertiesMap());

        $template = new LicenseTemplate(['price' => '10.50', 'timeVolume' => '30', 'automatic' => 'true']);
        $this->assertSame(10.5, $template->getPrice());
        $this->assertSame(30, $template->getTimeVolume());
        $this->assertTrue($template->getAutomatic());

        $module = new ProductModule(['maxCheckoutValidity' => '3600']);
        $this->assertSame(3600, $module->getMaxCheckoutValidity());
    }

    public function testCustomPropertiesAndMagicAccess()
    {
        $licensee = new Licensee();
        $licensee->setName('Jane')->setProperty('crmId', '42');
        $licensee->email = 'jane@example.com';

        $this->assertSame('Jane', $licensee->name);
        $this->assertSame('42', $licensee->getCrmId());
        $this->assertTrue(isset($licensee->email));
        unset($licensee->email);
        $this->assertFalse(isset($licensee->email));
        $this->assertSame('fallback', $licensee->getMissing('fallback'));
        $this->assertSame('{"name":"Jane","crmId":"42"}', (string)$licensee);
    }

    public function testDirtyTracking()
    {
        $license = new License(['number' => 'LC1', 'active' => 'true'], true);
        $this->assertTrue($license->isClean());

        $license->setActive(false);
        $this->assertTrue($license->isDirty());
        $this->assertTrue($license->isDirty('active'));
        $this->assertFalse($license->isDirty('number'));
        $this->assertSame(['active' => 'false'], $license->getDirty());
        $this->assertSame('true', $license->getOriginal('active'));
    }

    public function testLicenseDoesNotSendReadOnlyProperties()
    {
        $license = new License([
            'number' => 'LC1',
            'name' => 'License',
            'price' => '10.00',
            'currency' => 'EUR',
            'productModuleNumber' => 'PM1',
            'inUse' => 'false',
        ]);

        $this->assertSame(['number' => 'LC1', 'name' => 'License'], $license->asPropertiesMap());
    }

    public function testTransactionSendsPaymentMethodButNoReadOnlyProperties()
    {
        $transaction = new Transaction([
            'active' => true,
            'number' => 'TR1',
            'status' => 'PENDING',
            'grandTotal' => '10.00',
            'datecreated' => '2026-01-01T00:00:00Z',
            'dateclosed' => '2026-01-02T00:00:00Z',
            'paymentMethod' => 'PAYPAL',
        ]);

        $this->assertSame(
            ['active' => 'true', 'number' => 'TR1', 'status' => 'PENDING', 'grandTotal' => 10.0, 'paymentMethod' => 'PAYPAL'],
            $transaction->asPropertiesMap()
        );
    }

    public function testTokenDoesNotSendReadOnlyProperties()
    {
        $token = new Token([
            'tokenType' => 'SHOP',
            'shopURL' => 'https://shop.example.com',
            'vendorNumber' => 'V1',
            'oAuth' => 'x',
            'customerPortalURL' => 'https://portal.example.com',
        ]);

        $this->assertSame(['tokenType' => 'SHOP'], $token->asPropertiesMap());
    }

    public function testUndefinedEntityMethodThrows()
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('NetLicensing\Product::do_something()');
        (new Product())->doSomething();
    }

    public function testContext()
    {
        $context = new Context(['username' => 'demo']);
        $this->assertSame('https://go.netlicensing.io/core/v2/rest', $context->getBaseUrl());
        $this->assertSame(Constants::BASIC_AUTHENTICATION, $context->getSecurityMode());
        $this->assertSame('demo', $context->username);
        $this->assertSame(Context::DEFAULT_TIMEOUT, $context->getTimeout());

        $context->password = 'secret';
        $this->assertTrue(isset($context->password));
        unset($context->password);
        $this->assertFalse(isset($context->password));
        $this->assertSame('default', $context->getValue('missing', 'default'));
        $this->assertSame(60, $context->setTimeout(60)->getTimeout());
    }

    public function testUndefinedContextMethodThrows()
    {
        $this->expectException(BadMethodCallException::class);
        (new Context())->connect();
    }

    public function testTransactionIsAlwaysActive()
    {
        $transaction = (new Transaction(['status' => Constants::TRANSACTION_STATUS_PENDING]))
            ->setDateCreated('2026-12-10T10:00:00Z');

        $this->assertTrue($transaction->getActive());
        $this->assertSame('2026-12-10T10:00:00Z', $transaction->getDateCreated());
    }

    public function testPaymentMethodPaypalSubject()
    {
        $method = (new PaymentMethod())->setPaypalSubject('shop@example.com');

        $this->assertSame('shop@example.com', $method->getPaypalSubject());
        $this->assertSame(['paypal.subject' => 'shop@example.com'], $method->asPropertiesMap());
    }

    public function testPage()
    {
        $page = new Page([new Product(['number' => 'P1'])], 0, 1, 2, 2);

        $this->assertTrue($page->hasNext());
        $this->assertTrue(isset($page[0]));
        $page[] = new Product(['number' => 'P2']);
        $this->assertCount(2, $page);
        unset($page[1]);
        $this->assertSame(['P1'], array_map(fn($p) => $p->getNumber(), iterator_to_array($page)));
        $this->assertSame('Page 0 of 2 containing NetLicensing\Product instances', (string)$page);
        $this->assertSame(['content', 'pageNumber', 'itemsNumber', 'totalPages', 'totalItems', 'hasNext'],
            array_keys($page->jsonSerialize()));
        $this->assertSame('Page 0 of 0 containing UNKNOWN instances', (string)new Page([], 0, 0, 0, 0));
    }

    public function testItemsToArrayConverterGroupsByType()
    {
        $items = [
            (object)['type' => 'Product', 'property' => [(object)['name' => 'number', 'value' => 'P1']], 'list' => []],
            (object)['type' => 'Licensee', 'property' => [(object)['name' => 'number', 'value' => 'L1']], 'list' => []],
        ];

        $this->assertSame(['Product' => [['number' => 'P1']], 'Licensee' => [['number' => 'L1']]],
            ItemsToArrayConverter::convert($items));
    }

    public function testEntityRelations()
    {
        $product = new Product(['number' => 'P1']);
        $module = (new ProductModule())->setProduct($product)->setLicenseTemplates([new LicenseTemplate()]);
        $product->setProductModules([$module]);
        $licensee = (new Licensee(['number' => 'L1']))->setProduct($product);
        $template = new LicenseTemplate(['number' => 'T1']);
        $license = (new License())->setLicensee($licensee)->setLicenseTemplate($template)->setLicenseTransactionJoins(['join']);

        $this->assertSame([$module], $product->getProductModules());
        $this->assertSame($product, $module->getProduct());
        $this->assertCount(1, $module->getLicenseTemplates());
        $this->assertSame([$licensee], $product->getLicensees());
        $this->assertSame($product, $licensee->getProduct());
        $this->assertSame([$license], $licensee->getLicenses());
        $this->assertSame([$license], $template->getLicenses());
        $this->assertSame($licensee, $license->getLicensee());
        $this->assertSame($template, $license->getLicenseTemplate());
        $this->assertSame(['join'], $license->getLicenseTransactionJoins());

        $product->setLicensees([]);
        $licensee->setLicenses([]);
        $template->setLicenses([]);
        $this->assertSame([], $product->getLicensees());
        $this->assertSame([], $licensee->getLicenses());
        $this->assertSame([], $template->getLicenses());
    }

    public function testProductDiscounts()
    {
        $discount = (new ProductDiscount(['totalPrice' => '100', 'currency' => 'EUR', 'amountFix' => '5']));
        $product = (new Product())->setProductDiscounts([$discount, ['totalPrice' => '200', 'currency' => 'EUR', 'amountPercent' => '10']]);

        $this->assertSame(['100;EUR;5', '200;EUR;10%'], $product->asPropertiesMap()['discount']);
        $this->assertSame($product, $discount->setProduct($product)->getProduct());

        // clearing the discounts sends an empty value, so the server removes them
        $this->assertSame('', (new Product())->setProductDiscounts([])->asPropertiesMap()['discount']);
        $this->assertArrayNotHasKey('discount', (new Product())->asPropertiesMap());
    }

    public function testPropertyCastsAndHelpers()
    {
        $entity = new class extends \NetLicensing\BaseEntity {
            protected array $casts = ['meta' => 'object', 'tags' => 'array', 'when' => 'datetime', 'flag' => 'bool',
                'count' => 'integer', 'other' => 'unknown'];
        };

        $entity->setProperty('meta', '{"a":1}')->setProperty('tags', '["x"]')->setProperty('flag', 1)
            ->setProperty('count', '7')->addProperty('other', 'o')->setProperty('when', new DateTime('2026-12-10T10:00:00+00:00'));

        $this->assertSame(['x'], $entity->getProperty('tags'));
        $this->assertSame(1, $entity->getProperty('meta')->a);
        $this->assertSame('["y"]', $entity->setProperty('tags', ['y'])->getProperties()['tags']);
        $this->assertTrue($entity->getProperty('flag'));
        $this->assertSame(7, $entity->getProperty('count'));
        $this->assertSame('o', $entity->getProperty('other'));
        $this->assertSame('2026-12-10T10:00:00+00:00', $entity->getProperties()['when']);
        $this->assertEquals(new DateTime('2026-12-10T10:00:00+00:00'), $entity->getProperty('when'));
        $this->assertTrue($entity->hasCast('tags', 'array'));
        $this->assertFalse($entity->hasCast('tags', 'int'));
        $this->assertNull($entity->getProperty(''));
        $this->assertSame('number', $entity->getKeyName());

        $entity->setProperty('when', 1796896800);
        $this->assertSame('2026-12-10T10:00:00+00:00', (new DateTime($entity->getProperties()['when']))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:sP'));

        $entity->setProperty('number', 'E1')->syncOriginalProperty('number')->removeProperty('other');
        $this->assertSame('E1', $entity->getKey());
        $this->assertSame('E1', $entity->getOriginal('number'));
        $this->assertArrayNotHasKey('other', $entity->toArray());
        $this->assertNull($entity->setProperty('count', null)->getProperty('count'));
    }

    public function testCheckUtils()
    {
        \NetLicensing\CheckUtils::paramNotNull('x', 'name');

        $this->expectException(\NetLicensing\MalformedArgumentsException::class);
        $this->expectExceptionMessage("Parameter 'name' cannot be null");
        \NetLicensing\CheckUtils::paramNotNull(null, 'name');
    }

    public function testDeprecatedLicenseeSecret()
    {
        $parameters = (new \NetLicensing\ValidationParameters())->setLicenseeSecret('s')->setForOfflineUse(true);

        $this->assertSame('s', $parameters->getLicenseeSecret());
        $this->assertTrue($parameters->isForOfflineUse());
    }
}
