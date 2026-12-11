<?php

use NetLicensing\BadSignatureException;
use NetLicensing\Constants;
use NetLicensing\Context;
use NetLicensing\Licensee;
use NetLicensing\LicenseeService;
use NetLicensing\MalformedArgumentsException;
use NetLicensing\Tests\FakeServer;
use NetLicensing\Tests\Signer;
use NetLicensing\Transaction;
use NetLicensing\ValidationParameters;
use NetLicensing\ValidationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReviewFindingsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        FakeServer::start();
    }

    protected function setUp(): void
    {
        FakeServer::reset();
    }

    public static function waysToSetValues(): array
    {
        return [
            'constructor' => [fn(string $key) => new Context(['publicKey' => $key, 'timeout' => 7])],
            'magic properties' => [function (string $key) {
                $context = new Context();
                $context->publicKey = $key;
                $context->timeout = 7;
                return $context;
            }],
            'setValue' => [fn(string $key) => (new Context())->setValue('publicKey', $key)->setValue('timeout', 7)],
        ];
    }

    #[DataProvider('waysToSetValues')]
    public function testPublicKeyAndTimeoutTakeEffectHoweverTheyAreSet(Closure $context)
    {
        $context = $context(Signer::keys()['public']);

        $this->assertSame(Signer::keys()['public'], $context->getPublicKey());
        $this->assertSame(Signer::keys()['public'], $context->publicKey);
        $this->assertSame(7, $context->getTimeout());

        $this->expectException(BadSignatureException::class);
        ValidationService::validateOffline($context, Signer::validationXml());
    }

    public function testValidateOfflineNeedsAPublicKey()
    {
        $this->expectException(MalformedArgumentsException::class);
        ValidationService::validateOffline(new Context(), Signer::validationXml());
    }

    public function testAValueStartingWithAtIsSentAsText()
    {
        FakeServer::respondItems([]);
        $value = '@' . __FILE__;

        ValidationService::validate(FakeServer::context(), 'L1', (new ValidationParameters())->setLicenseeName($value));

        $request = FakeServer::lastRequest();
        $this->assertSame('licenseeName=' . urlencode($value), $request['body']);
    }

    public function testCustomPropertiesNamedLikeSettersAreKept()
    {
        $names = ['product', 'licenses', 'properties', 'property'];
        // the same for the untyped setters of other entities
        $this->assertSame('x', (new Transaction(['licenseTransactionJoins' => 'x']))->getProperties()['licenseTransactionJoins']);
        $this->assertSame('x', (new \NetLicensing\Product(['productDiscounts' => 'x']))->getProperties()['productDiscounts']);
        FakeServer::respondItems([['Licensee', ['number' => 'L1'] + array_fill_keys($names, 'x')]]);

        $licensee = LicenseeService::get(FakeServer::context(), 'L1');

        foreach ($names as $name) {
            $this->assertSame('x', $licensee->getProperties()[$name], $name);
        }
        $this->assertSame('L1', $licensee->getNumber());
    }

    public function testTheNumberZeroIsAccepted()
    {
        FakeServer::respondItems([['Licensee', ['number' => '0']]]);

        $this->assertInstanceOf(Licensee::class, LicenseeService::get(FakeServer::context(), '0'));
    }

    public function testAnInactiveTransactionStaysInactive()
    {
        $this->assertSame('false', (new Transaction(['active' => 'false']))->getProperties()['active']);
        $this->assertSame('true', (new Transaction())->getProperties()['active']);
    }
}
