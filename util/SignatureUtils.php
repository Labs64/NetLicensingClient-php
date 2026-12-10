<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

use DOMDocument;
use DOMElement;
use Exception;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

class SignatureUtils
{
    /**
     * Signature algorithms accepted for NetLicensing responses. Only RSA: an HMAC "signature" keyed with the public
     * key would be accepted otherwise, and the public key is not secret.
     */
    const SIGNATURE_ALGORITHMS = [
        XMLSecurityKey::RSA_SHA1,
        XMLSecurityKey::RSA_SHA256,
        XMLSecurityKey::RSA_SHA384,
        XMLSecurityKey::RSA_SHA512,
    ];

    /**
     * Digest algorithms accepted for the signed content.
     */
    const DIGEST_ALGORITHMS = [
        XMLSecurityDSig::SHA1,
        XMLSecurityDSig::SHA256,
        XMLSecurityDSig::SHA384,
        XMLSecurityDSig::SHA512,
    ];

    /**
     * Verifies the XML digital signature of a NetLicensing response against the public key set in the context.
     * Verification is skipped when the context has no public key.
     *
     * The signature must cover the whole document (Reference URI="") and use an RSA algorithm.
     *
     * @param Context $context
     * @param DOMDocument $response
     * @throws BadSignatureException
     */
    static public function check(Context $context, DOMDocument $response): void
    {
        if (!$context->getPublicKey()) {
            return;
        }

        try {
            $dSig = new XMLSecurityDSig();
            self::allowAlgorithms($dSig);

            $signature = $dSig->locateSignature($response);
            if (!$signature) {
                throw new BadSignatureException('Signature DOM element not found.');
            }

            self::checkReferences($signature);

            $dSig->canonicalizeSignedInfo();

            $key = new XMLSecurityKey(self::signatureAlgorithm($signature), ['type' => 'public']);
            $key->loadKey($context->getPublicKey());

            // check signature value, then the digest of the referenced (signed) data
            if ($dSig->verify($key) !== 1 || !$dSig->validateReference()) {
                throw new BadSignatureException('Response signature verification failure');
            }
        } catch (BadSignatureException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new BadSignatureException($e->getMessage(), 0, $e);
        }
    }

    /**
     * xmlseclibs 5 accepts only SHA-2 by default; NetLicensing signs with RSA-SHA1. Older versions have no allowlist
     * (or null for "no check") and are left as they are.
     */
    private static function allowAlgorithms(XMLSecurityDSig $dSig): void
    {
        if (isset($dSig->allowedSignatureAlgorithms) && is_array($dSig->allowedSignatureAlgorithms)) {
            $dSig->allowedSignatureAlgorithms = self::SIGNATURE_ALGORITHMS;
        }

        if (isset($dSig->allowedDigestAlgorithms) && is_array($dSig->allowedDigestAlgorithms)) {
            $dSig->allowedDigestAlgorithms = self::DIGEST_ALGORITHMS;
        }
    }

    /**
     * @throws BadSignatureException
     */
    private static function signatureAlgorithm(DOMElement $signature): string
    {
        $method = self::children($signature, 'SignedInfo', 'SignatureMethod');
        $algorithm = count($method) === 1 ? $method[0]->getAttribute('Algorithm') : '';

        if (!in_array($algorithm, self::SIGNATURE_ALGORITHMS, true)) {
            throw new BadSignatureException('Unsupported signature algorithm "' . $algorithm . '"');
        }

        return $algorithm;
    }

    /**
     * @throws BadSignatureException
     */
    private static function checkReferences(DOMElement $signature): void
    {
        $references = self::children($signature, 'SignedInfo', 'Reference');

        if (count($references) !== 1 || $references[0]->getAttribute('URI') !== '') {
            throw new BadSignatureException('The signature must cover the whole document');
        }
    }

    /**
     * @return DOMElement[] elements of the XML-DSig namespace at the given path below $parent
     */
    private static function children(DOMElement $parent, string ...$path): array
    {
        $elements = [$parent];

        foreach ($path as $localName) {
            $next = [];
            foreach ($elements as $element) {
                foreach ($element->childNodes as $child) {
                    if ($child instanceof DOMElement && $child->localName === $localName
                        && $child->namespaceURI === XMLSecurityDSig::XMLDSIGNS) {
                        $next[] = $child;
                    }
                }
            }
            $elements = $next;
        }

        return $elements;
    }
}
