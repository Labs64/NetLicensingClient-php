<?php

namespace NetLicensing\Tests;

use DOMDocument;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

/**
 * Signs validation responses the way NetLicensing does, with a key pair made for the test run.
 */
final class Signer
{
    private static ?array $keys = null;

    /**
     * @return array{private: string, public: string}
     */
    public static function keys(): array
    {
        if (!self::$keys) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $private);
            self::$keys = ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
        }

        return self::$keys;
    }

    public static function otherPublicKey(): string
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        return openssl_pkey_get_details($key)['key'];
    }

    /**
     * @param string $xml the document to sign
     * @param string $algorithm signature algorithm, an XMLSecurityKey constant
     * @param string|null $secret key material; the generated private key when null
     * @param bool $wholeDocument false signs only the items element, referenced by its Id
     */
    public static function sign(string $xml, string $algorithm = XMLSecurityKey::RSA_SHA1, ?string $secret = null,
                                bool $wholeDocument = true): string
    {
        $document = new DOMDocument();
        $document->loadXML($xml);

        $dSig = new XMLSecurityDSig('');
        $dSig->setCanonicalMethod(XMLSecurityDSig::C14N_COMMENTS);
        $dSig->addReference(
            $wholeDocument ? $document : $document->getElementsByTagName('items')->item(0),
            $algorithm === XMLSecurityKey::RSA_SHA1 ? XMLSecurityDSig::SHA1 : XMLSecurityDSig::SHA256,
            ['http://www.w3.org/2000/09/xmldsig#enveloped-signature'],
            $wholeDocument ? ['force_uri' => true] : ['id_name' => 'Id', 'overwrite' => true]);

        $key = new XMLSecurityKey($algorithm, ['type' => 'private']);
        $key->loadKey($secret ?? self::keys()['private']);

        $dSig->sign($key);
        $dSig->appendSignature($document->documentElement);

        return $document->saveXML();
    }

    public static function validationXml(string $productModuleNumber = 'M1', string $valid = 'true'): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<netlicensing xmlns="http://netlicensing.labs64.com/schema/context" ttl="2026-12-10T10:00:00.000Z">'
            . '<infos><info id="LicenseeAutoCreated" type="INFO">created</info></infos>'
            . '<items><item type="ProductModuleValidation">'
            . '<property name="productModuleNumber">' . $productModuleNumber . '</property>'
            . '<property name="valid">' . $valid . '</property>'
            . '<property name="licensingModel">Subscription</property>'
            . '</item></items></netlicensing>';
    }
}
