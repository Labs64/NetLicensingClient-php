<?php

use NetLicensing\BadSignatureException;
use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\LicensingModelService;
use NetLicensing\MalformedArgumentsException;
use NetLicensing\NetLicensingException;
use NetLicensing\NetLicensingService;
use NetLicensing\ProductService;
use NetLicensing\RestException;
use NetLicensing\Tests\FakeServer;
use NetLicensing\Tests\Json;
use NetLicensing\ValidationParameters;
use NetLicensing\ValidationService;
use PHPUnit\Framework\TestCase;

class ErrorHandlingTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        FakeServer::start();
    }

    protected function setUp(): void
    {
        FakeServer::reset();
    }

    private function catchRestException(callable $call): RestException
    {
        try {
            $call();
        } catch (RestException $e) {
            return $e;
        }

        $this->fail('RestException expected');
    }

    public function testErrorResponseCarriesStatusAndErrorId()
    {
        FakeServer::respond(400, Json::error('NotFoundException', 'Requested product does not exist.'));

        $e = $this->catchRestException(fn() => ProductService::get(FakeServer::context(), 'P1'));

        $this->assertInstanceOf(NetLicensingException::class, $e);
        $this->assertSame(400, $e->getHttpStatus());
        $this->assertSame(400, $e->getCode());
        $this->assertSame('NotFoundException', $e->getErrorId());
        $this->assertSame('NotFoundException: Requested product does not exist. (HTTP 400)', $e->getMessage());
        $this->assertCount(1, $e->getInfos());
        $this->assertSame('ERROR', $e->getInfos()[0]->type);
    }

    public function testUnauthorized()
    {
        FakeServer::respond(401, Json::error('401', 'Unauthorized'));

        $e = $this->catchRestException(fn() => ProductService::getList(FakeServer::context()));

        $this->assertSame(401, $e->getHttpStatus());
        $this->assertSame('401', $e->getErrorId());
    }

    public function testErrorIsPreferredOverWarning()
    {
        FakeServer::respond(400, json_encode(Json::envelope([], [
            ['W1', 'WARNING', 'first a warning'],
            ['MalformedRequestException', 'ERROR', 'bad value'],
        ])));

        $e = $this->catchRestException(fn() => ProductService::getList(FakeServer::context()));

        $this->assertSame('MalformedRequestException', $e->getErrorId());
        $this->assertCount(2, $e->getInfos());
    }

    public function testXmlErrorResponse()
    {
        FakeServer::respond(400, '<?xml version="1.0"?><netlicensing xmlns="http://netlicensing.labs64.com/schema/context">'
            . '<infos><info id="NotFoundException" type="ERROR">Requested licensee does not exist.</info></infos>'
            . '</netlicensing>', 'application/xml');

        $e = $this->catchRestException(fn() => ValidationService::retrieveValidationFile(FakeServer::context(), 'L1', new ValidationParameters()));

        $this->assertSame('NotFoundException', $e->getErrorId());
        $this->assertSame('NotFoundException: Requested licensee does not exist. (HTTP 400)', $e->getMessage());
    }

    public function testHtmlErrorResponseHasNoErrorId()
    {
        FakeServer::respond(400, '<html><body><h1>Wrong licensing model</h1><br></body></html>', 'text/html');

        $e = $this->catchRestException(fn() => LicensingModelService::renderPricingTable(FakeServer::context(), 'M1'));

        $this->assertSame(400, $e->getHttpStatus());
        $this->assertNull($e->getErrorId());
        $this->assertSame('Request failed (HTTP 400)', $e->getMessage());
    }

    public function testServerErrorWithoutBody()
    {
        FakeServer::respond(503, '', 'text/plain');

        $e = $this->catchRestException(fn() => ProductService::getList(FakeServer::context()));

        $this->assertSame(503, $e->getHttpStatus());
        $this->assertSame([], $e->getInfos());
    }

    public function testSuccessThatIsNotJsonIsAnError()
    {
        FakeServer::respond(200, '<html>Captive portal</html>', 'text/html');

        $e = $this->catchRestException(fn() => ProductService::getList(FakeServer::context()));

        $this->assertSame(200, $e->getHttpStatus());
        $this->assertStringContainsString('is not NetLicensing JSON (Content-Type: text/html', $e->getMessage());
    }

    public function testUnreachableServer()
    {
        $context = FakeServer::context()->setBaseUrl('http://127.0.0.1:1/core/v2/rest');

        $e = $this->catchRestException(fn() => ProductService::getList($context));

        $this->assertNull($e->getHttpStatus());
        $this->assertNull($e->getErrorId());
        $this->assertStringStartsWith('No response from http://127.0.0.1:1/core/v2/rest/product', $e->getMessage());
    }

    public function testTimeout()
    {
        FakeServer::respond(200, json_encode(Json::envelope([])), 'application/json', 2.5);

        $start = microtime(true);
        $e = $this->catchRestException(fn() => ProductService::getList(FakeServer::context()->setTimeout(1)));

        $this->assertNull($e->getHttpStatus());
        $this->assertLessThan(2.4, microtime(true) - $start);
        usleep(1600000); // let the fake server finish the delayed response
    }

    public function testContextTimeoutMustBePositive()
    {
        $this->expectException(InvalidArgumentException::class);
        (new Context())->setTimeout(0);
    }

    public static function brokenContexts(): array
    {
        return [
            'no security mode' => [['securityMode' => ''], 'Security mode must be specified'],
            'unknown security mode' => [['securityMode' => 'OAUTH'], 'Unknown security mode'],
            'no username' => [['username' => ''], 'Missing parameter "username"'],
            'no password' => [['password' => ''], 'Missing parameter "password"'],
            'no api key' => [['securityMode' => Constants::APIKEY_IDENTIFICATION], 'Missing parameter "apiKey"'],
            'no base url' => [['baseUrl' => ''], 'Base url must be specified'],
            'invalid base url' => [['baseUrl' => 'not a url'], 'Base url "not a url" is not a valid URL'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('brokenContexts')]
    public function testBrokenContextIsRejectedBeforeSending(array $values, string $message)
    {
        $context = FakeServer::context();
        foreach ($values as $key => $value) {
            $context->setValue($key, $value);
        }

        $e = $this->catchRestException(fn() => ProductService::getList($context));

        $this->assertSame($message, $e->getMessage());
        $this->assertSame([], FakeServer::requests());
    }

    public function testInvalidRestUrl()
    {
        $e = $this->catchRestException(fn() => NetLicensingService::getInstance()->get(FakeServer::context(), 'a b'));

        $this->assertStringContainsString('is not a valid URL', $e->getMessage());
    }

    public function testUnsupportedMethod()
    {
        $e = $this->catchRestException(fn() => NetLicensingService::getInstance()->request(FakeServer::context(), 'put', 'product'));

        $this->assertStringStartsWith('Invalid request type:put', $e->getMessage());
    }

    public function testAuthorizationHeaderPerSecurityMode()
    {
        FakeServer::respondItems([]);
        FakeServer::respondItems([]);

        $apiKey = FakeServer::context()->setSecurityMode(Constants::APIKEY_IDENTIFICATION)->setApiKey('key-1');
        ProductService::getList($apiKey);
        ProductService::getList(FakeServer::context()->setSecurityMode(Constants::ANONYMOUS_IDENTIFICATION));

        [$first, $second] = FakeServer::requests();
        $this->assertSame('Basic ' . base64_encode('apiKey:key-1'), $first['headers']['AUTHORIZATION']);
        $this->assertArrayNotHasKey('AUTHORIZATION', $second['headers']);
        $this->assertStringStartsWith('NetLicensing/PHP ' . Constants::NETLICENSING_VERSION . '/', $first['headers']['USER-AGENT']);
    }

    public function testLastCurlInfo()
    {
        FakeServer::respond(400, Json::error('NotFoundException', 'gone'));

        $this->catchRestException(fn() => ProductService::get(FakeServer::context(), 'P1'));

        $info = NetLicensingService::getInstance()->lastCurlInfo();
        $this->assertSame(400, $info->httpStatusCode);
        $this->assertStringEndsWith('/product/P1', $info->url);
    }

    public function testEveryExceptionIsANetLicensingException()
    {
        foreach ([RestException::class, MalformedArgumentsException::class, BadSignatureException::class] as $class) {
            $this->assertTrue(is_subclass_of($class, NetLicensingException::class), $class);
        }

        $this->assertSame("NetLicensing\\RestException: [404]: gone\n", (string)new RestException('gone', 404));
    }
}
