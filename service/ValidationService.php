<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

use DateTime;
use DOMDocument;
use DOMElement;
use Exception;

/**
 * Validates licensees online, and offline from a validation file.
 * See https://netlicensing.io/wiki/licensee-services#validate-licensee
 */
class ValidationService
{
    use ServiceSupport;

    /**
     * Validates the licensee's licenses.
     *
     * When the context has a public key and uses API key identification, the response is requested as signed XML
     * and its signature is checked against the public key. NetLicensing signs the response when the API key has a
     * private key registered (Token property privateKey).
     *
     * @param Context $context determines the vendor on whose behalf the call is performed
     * @param string $number licensee number
     * @param ValidationParameters $validationParameters product number and parameters of the licensing models
     * @param array $meta receives the entries of the response's infos section
     * @return ValidationResults|null result of the validation
     * @throws MalformedArgumentsException
     * @throws RestException
     * @throws BadSignatureException when the signature is missing or does not match the public key
     */
    static public function validate(Context $context, string $number, ValidationParameters $validationParameters, array &$meta = []): ?ValidationResults
    {
        if (self::checksSignature($context)) {
            $validationDoc = self::loadValidationFile(self::requestValidation($context, $number, $validationParameters,
                NetLicensingService::ACCEPT_XML));

            SignatureUtils::check($context, $validationDoc);

            return self::convertValidationResult(self::convertValidationDoc($validationDoc), $meta);
        }

        return self::convertValidationResult(self::requestValidation($context, $number, $validationParameters), $meta);
    }

    /**
     * Gets a validation file: the validation response as XML, prepared for offline use. Store it and pass it to
     * validateOffline later, without a connection to NetLicensing. The file is signed when the request is made with
     * an API key that has a private key registered.
     *
     * @param Context $context determines the vendor on whose behalf the call is performed
     * @param string $number licensee number
     * @param ValidationParameters $validationParameters product number and parameters of the licensing models
     * @return string the validation file (XML)
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    static public function retrieveValidationFile(Context $context, string $number, ValidationParameters $validationParameters): string
    {
        $offlineParameters = clone $validationParameters;
        $offlineParameters->setForOfflineUse(true);

        return self::requestValidation($context, $number, $offlineParameters, NetLicensingService::ACCEPT_XML);
    }

    /**
     * Validates from a validation file, without a connection to NetLicensing.
     *
     * The file's signature is checked against the public key of the context, which is required: without the check
     * anyone could write such a file.
     *
     * A valid signature does not say that the file is still current or was issued for this customer: the ttl is not
     * enforced. Compare getTtl() with the current time and validate online again after it.
     *
     * @param Context $context holds the public key; credentials are not needed
     * @param string $validationFile the XML returned by retrieveValidationFile
     * @param array $meta receives the entries of the file's infos section
     * @return ValidationResults|null result of the validation
     * @throws BadSignatureException when the signature is missing or does not match the public key
     * @throws MalformedArgumentsException when the context has no public key, or the file is empty or not XML
     */
    static public function validateOffline(Context $context, string $validationFile, array &$meta = []): ?ValidationResults
    {
        if ($context->getPublicKey() === '') {
            throw new MalformedArgumentsException('A public key is required for offline validation: see Context::setPublicKey');
        }

        $validationDoc = self::loadValidationFile($validationFile);

        SignatureUtils::check($context, $validationDoc);
        return self::convertValidationResult(self::convertValidationDoc($validationDoc), $meta);
    }

    /**
     * NetLicensing signs validation responses only for API key identification, so only then is a signature expected.
     */
    static private function checksSignature(Context $context): bool
    {
        return $context->getPublicKey() !== '' && $context->getSecurityMode() === Constants::APIKEY_IDENTIFICATION;
    }

    /**
     * @return mixed the decoded JSON response, or the response text for XML
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    static private function requestValidation(Context $context, string $number, ValidationParameters $validationParameters,
                                              string $accept = NetLicensingService::ACCEPT_JSON): mixed
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        return NetLicensingService::getInstance()->request($context, 'post',
            self::path(Constants::LICENSEE_ENDPOINT_PATH, $number, Constants::LICENSEE_ENDPOINT_PATH_VALIDATE),
            self::convertValidationParameters($validationParameters), $accept);
    }

    /**
     * @param string $validationFile
     * @return DOMDocument
     * @throws MalformedArgumentsException
     */
    static private function loadValidationFile(string $validationFile): DOMDocument
    {
        if (trim($validationFile) === '') {
            throw new MalformedArgumentsException('Validation file is empty');
        }

        $useInternalErrors = libxml_use_internal_errors(true);

        try {
            $validationDoc = new DOMDocument();
            $loaded = $validationDoc->loadXML($validationFile, LIBXML_NONET);
            $error = libxml_get_last_error();
            libxml_clear_errors();
        } finally {
            libxml_use_internal_errors($useInternalErrors);
        }

        if (!$loaded || !$validationDoc->documentElement) {
            throw new MalformedArgumentsException('Validation file is not a valid XML document'
                . ($error ? ': ' . trim($error->message) : ''));
        }

        return $validationDoc;
    }

    /**
     * Converts the XML validation file into the same structure as the JSON response of the online validation.
     *
     * @param DOMDocument $validationDoc
     * @return object
     */
    static private function convertValidationDoc(DOMDocument $validationDoc): object
    {
        $root = $validationDoc->documentElement;
        $result = (object)['infos' => (object)['info' => []], 'items' => (object)['item' => []]];

        if ($root->hasAttribute('ttl')) {
            $result->ttl = $root->getAttribute('ttl');
        }

        foreach (self::childElements($root, 'infos') as $infos) {
            foreach (self::childElements($infos, 'info') as $info) {
                $result->infos->info[] = (object)[
                    'id' => $info->getAttribute('id'),
                    'type' => $info->getAttribute('type'),
                    'value' => $info->textContent,
                ];
            }
        }

        foreach (self::childElements($root, 'items') as $items) {
            foreach (self::childElements($items, 'item') as $item) {
                $result->items->item[] = self::convertXmlItem($item, ['type' => $item->getAttribute('type')]);
            }
        }

        return $result;
    }

    static private function convertXmlItem(DOMElement $element, array $attributes): object
    {
        $item = (object)array_merge($attributes, ['property' => [], 'list' => []]);

        foreach (self::childElements($element, 'property') as $property) {
            $item->property[] = (object)['name' => $property->getAttribute('name'), 'value' => $property->textContent];
        }

        foreach (self::childElements($element, 'list') as $list) {
            $item->list[] = self::convertXmlItem($list, ['name' => $list->getAttribute('name')]);
        }

        return $item;
    }

    /**
     * @return DOMElement[]
     */
    static private function childElements(DOMElement $parent, string $localName): array
    {
        $elements = [];

        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                $elements[] = $child;
            }
        }

        return $elements;
    }

    /**
     * @param ValidationParameters $validationParameters
     * @return array
     */
    static private function convertValidationParameters(ValidationParameters $validationParameters): array
    {
        $queryParams = [];

        if ($validationParameters->getProductNumber()) {
            $queryParams[Constants::PRODUCT_NUMBER] = $validationParameters->getProductNumber();
        }

        foreach ($validationParameters->getLicenseeProperties() as $key => $value) {
            $queryParams[$key] = $value;
        }

        if ($validationParameters->isDryRun()) {
            $queryParams[Constants::VALIDATION_DRY_RUN] = 'true';
        }

        if ($validationParameters->isForOfflineUse()) {
            $queryParams[Constants::VALIDATION_FOR_OFFLINE_USE] = 'true';
        }

        $pmIndex = 0;

        foreach ($validationParameters->getParameters() as $productModuleName => $parameters) {
            $queryParams[Constants::PRODUCT_MODULE_NUMBER . $pmIndex] = $productModuleName;
            foreach ($parameters as $key => $value) {
                $queryParams[$key . $pmIndex] = $value;
            }
            $pmIndex++;
        }

        return $queryParams;
    }

    /**
     * @param mixed $validationFile the decoded JSON response, or the converted XML validation file
     * @param array $meta
     * @return ValidationResults|null
     */
    static private function convertValidationResult($validationFile, array &$meta = []): ?ValidationResults
    {
        $validationResults = new ValidationResults();

        foreach ($validationFile->items->item ?? [] as $item) {
            $array = ItemToArrayConverter::convert($item);

            if (isset($array[Constants::PRODUCT_MODULE_NUMBER])) {
                $validationResults->setProductModuleValidation($array[Constants::PRODUCT_MODULE_NUMBER], $array);
            }
        }

        if (!empty($validationFile->ttl)) {
            try {
                $validationResults->setTtl(new DateTime($validationFile->ttl));
            } catch (Exception) {
                // a ttl that is not a date only means the result has no cache time
            }
        }

        if (!empty($validationFile->infos->info)) {
            foreach ($validationFile->infos->info as $info) {
                $meta[] = $info;
            }
        }

        return $validationResults;
    }
}
