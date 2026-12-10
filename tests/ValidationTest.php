<?php

use NetLicensing\BadSignatureException;
use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\LicenseeService;
use NetLicensing\Tests\FakeServer;
use NetLicensing\Tests\Json;
use NetLicensing\Tests\Signer;
use NetLicensing\ValidationParameters;
use NetLicensing\ValidationResults;
use NetLicensing\ValidationService;
use PHPUnit\Framework\TestCase;
use RobRichards\XMLSecLibs\XMLSecurityKey;

class ValidationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        FakeServer::start();
    }

    protected function setUp(): void
    {
        FakeServer::reset();
    }

    private function signedContext(?string $publicKey = null): Context
    {
        return FakeServer::context()
            ->setSecurityMode(Constants::APIKEY_IDENTIFICATION)
            ->setApiKey('key-1')
            ->setPublicKey($publicKey ?? Signer::keys()['public']);
    }

    public function testValidateSendsParametersPerProductModule()
    {
        FakeServer::respond(200, json_encode(Json::envelope([
            ['ProductModuleValidation', ['productModuleNumber' => 'M1', 'valid' => 'true', 'licensingModel' => 'Floating'],
                [['checkOutValidation', ['sessionId' => 's1']]]],
            ['ProductModuleValidation', ['productModuleNumber' => 'M2', 'valid' => 'false', 'licensingModel' => 'NodeLocked']],
        ], [['LicenseeAutoCreated', 'INFO', 'created']], [], '2026-12-10T10:00:00.000Z')));

        $parameters = (new ValidationParameters())
            ->setProductNumber('P1')
            ->setLicenseeName('Jane')
            ->setDryRun(true);
        $parameters->setProductModuleValidationParameters('M1', [Constants::VALIDATION_SESSION_ID => 's1', Constants::VALIDATION_ACTION => Constants::VALIDATION_ACTION_CHECK_OUT]);
        $parameters->setProductModuleValidationParameters('M2', [Constants::VALIDATION_NODE_SECRET => 'machine-1']);

        $meta = [];
        $result = LicenseeService::validate(FakeServer::context(), 'L1', $parameters, $meta);

        $request = FakeServer::lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame('/core/v2/rest/licensee/L1/validate', $request['path']);
        $this->assertSame([
            'productNumber' => 'P1',
            'licenseeName' => 'Jane',
            'dryRun' => 'true',
            'productModuleNumber0' => 'M1',
            'sessionId0' => 's1',
            'action0' => 'checkOut',
            'productModuleNumber1' => 'M2',
            'nodeSecret1' => 'machine-1',
        ], $request['params']);

        $this->assertSame('true', $result->getProductModuleValidation('M1')['valid']);
        $this->assertSame('s1', $result->getProductModuleValidation('M1')['checkOutValidation'][0]['sessionId']);
        $this->assertSame('false', $result->getProductModuleValidation('M2')['valid']);
        $this->assertNull($result->getProductModuleValidation('M3'));
        $this->assertEquals(new DateTime('2026-12-10T10:00:00.000Z'), $result->getTtl());
        $this->assertSame('LicenseeAutoCreated', $meta[0]->id);
    }

    public function testValidateWithoutProductNumber()
    {
        FakeServer::respond(200, json_encode(Json::envelope([])));

        $result = ValidationService::validate(FakeServer::context(), 'L1', new ValidationParameters());

        $this->assertSame([], FakeServer::lastRequest()['params']);
        $this->assertSame([], $result->getValidations());
        $this->assertNull($result->getTtl());
    }

    public function testItemsWithoutProductModuleAndBadTtlAreIgnored()
    {
        FakeServer::respond(200, json_encode(Json::envelope([['Other', ['x' => '1']]], [], [], 'not a date')));

        $result = ValidationService::validate(FakeServer::context(), 'L1', new ValidationParameters());

        $this->assertSame([], $result->getValidations());
        $this->assertNull($result->getTtl());
    }

    public function testValidateChecksTheSignatureWithPublicKeyAndApiKey()
    {
        FakeServer::respond(200, Signer::sign(Signer::validationXml()), 'application/xml');

        $meta = [];
        $result = ValidationService::validate($this->signedContext(), 'L1', new ValidationParameters(), $meta);

        $this->assertSame('application/xml', FakeServer::lastRequest()['headers']['ACCEPT']);
        $this->assertSame('true', $result->getProductModuleValidation('M1')['valid']);
        $this->assertSame('LicenseeAutoCreated', $meta[0]->id);
        $this->assertEquals(new DateTime('2026-12-10T10:00:00.000Z'), $result->getTtl());
    }

    public function testValidateRejectsAnUnsignedResponse()
    {
        FakeServer::respond(200, Signer::validationXml(), 'application/xml');

        $this->expectException(BadSignatureException::class);
        ValidationService::validate($this->signedContext(), 'L1', new ValidationParameters());
    }

    public function testValidateRejectsASignatureOfAnotherKey()
    {
        FakeServer::respond(200, Signer::sign(Signer::validationXml()), 'application/xml');

        $this->expectException(BadSignatureException::class);
        ValidationService::validate($this->signedContext(Signer::otherPublicKey()), 'L1', new ValidationParameters());
    }

    public function testPublicKeyWithBasicAuthenticationUsesJson()
    {
        // NetLicensing signs only for API key identification, so there is nothing to check
        FakeServer::respond(200, json_encode(Json::envelope([['ProductModuleValidation', ['productModuleNumber' => 'M1', 'valid' => 'true']]])));

        $context = FakeServer::context()->setPublicKey(Signer::keys()['public']);
        $result = ValidationService::validate($context, 'L1', new ValidationParameters());

        $this->assertSame('application/json', FakeServer::lastRequest()['headers']['ACCEPT']);
        $this->assertSame('true', $result->getProductModuleValidation('M1')['valid']);
    }

    public function testRetrieveValidationFileAndValidateOffline()
    {
        $signed = Signer::sign(Signer::validationXml());
        FakeServer::respond(200, $signed, 'application/xml');

        $parameters = (new ValidationParameters())->setProductNumber('P1');
        $file = ValidationService::retrieveValidationFile($this->signedContext(), 'L1', $parameters);

        $request = FakeServer::lastRequest();
        $this->assertSame('application/xml', $request['headers']['ACCEPT']);
        $this->assertSame(['productNumber' => 'P1', 'forOfflineUse' => 'true'], $request['params']);
        $this->assertFalse($parameters->isForOfflineUse(), 'the caller\'s parameters are not changed');
        $this->assertSame($signed, $file);

        $offline = (new Context())->setPublicKey(Signer::keys()['public']);
        $result = ValidationService::validateOffline($offline, $file);
        $this->assertSame('true', $result->getProductModuleValidation('M1')['valid']);
    }

    public function testRsaSha256IsAccepted()
    {
        $signed = Signer::sign(Signer::validationXml(), XMLSecurityKey::RSA_SHA256);

        $result = ValidationService::validateOffline((new Context())->setPublicKey(Signer::keys()['public']), $signed);

        $this->assertSame('true', $result->getProductModuleValidation('M1')['valid']);
    }

    public function testHmacSignatureKeyedWithThePublicKeyIsRejected()
    {
        // with xmlseclibs before 5, an HMAC keyed with the (public) RSA key would verify; the algorithm check stops it
        $forged = Signer::sign(Signer::validationXml(), XMLSecurityKey::HMAC_SHA1, 'shared secret');

        $this->expectException(BadSignatureException::class);
        $this->expectExceptionMessage('Unsupported signature algorithm');
        ValidationService::validateOffline((new Context())->setPublicKey(Signer::keys()['public']), $forged);
    }

    public function testSignatureOfAPartOfTheDocumentIsRejected()
    {
        $partly = Signer::sign(Signer::validationXml(), XMLSecurityKey::RSA_SHA1, null, false);

        $this->expectException(BadSignatureException::class);
        $this->expectExceptionMessage('The signature must cover the whole document');
        ValidationService::validateOffline((new Context())->setPublicKey(Signer::keys()['public']), $partly);
    }

    public function testInvalidPublicKeyIsABadSignature()
    {
        $this->expectException(BadSignatureException::class);
        ValidationService::validateOffline((new Context())->setPublicKey('not a key'), Signer::sign(Signer::validationXml()));
    }

    public function testValidationParameters()
    {
        $parameters = new ValidationParameters();
        $this->assertNull($parameters->getProductNumber());
        $this->assertNull($parameters->getLicenseeName());
        $this->assertFalse($parameters->isDryRun());

        $parameters->setLicenseeName('Jane')->setLicenseeProperty('custom', 'x');
        $parameters->setProductModuleValidationParameters('M1', ['a' => '1']);
        $parameters->setProductModuleValidationParameters('M1', ['a' => '2', 'b' => '3']);

        $this->assertSame('Jane', $parameters->getLicenseeName());
        $this->assertSame(['licenseeName' => 'Jane', 'custom' => 'x'], $parameters->getLicenseeProperties());
        $this->assertSame(['a' => '1', 'b' => '3'], $parameters->getProductModuleValidationParameters('M1'));
        $this->assertSame([], $parameters->getProductModuleValidationParameters('M2'));
    }

    public function testValidationResultsToString()
    {
        $results = (new ValidationResults())
            ->setProductModuleValidation('M1', ['valid' => 'true', 'list' => [['a' => 'b']]])
            ->setProductModuleValidation('M2', ['valid' => 'false']);

        $this->assertSame('ValidationResult [ProductModule<M1>{valid=true, list=[{"a":"b"}]}, ProductModule<M2>{valid=false}]',
            (string)$results);
    }
}
