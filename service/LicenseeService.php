<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Licensees: create, read, update, delete, validate and transfer licenses.
 * See https://netlicensing.io/wiki/licensee-services
 */
class LicenseeService
{
    use ServiceSupport;

    /**
     * Creates a licensee.
     *
     * @param Context $context
     * @param string $productNumber product the licensee belongs to
     * @param Licensee $licensee properties of the new licensee; NetLicensing generates a number if none is set
     * @return Licensee|null the created licensee
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function create(Context $context, string $productNumber, Licensee $licensee): ?Licensee
    {
        CheckUtils::paramNotEmpty($productNumber, Constants::PRODUCT_NUMBER);

        $licensee->setProperty(Constants::PRODUCT_NUMBER, $productNumber);

        $response = NetLicensingService::getInstance()
            ->post($context, Constants::LICENSEE_ENDPOINT_PATH, $licensee->asPropertiesMap());

        return self::first($response, [ItemToLicenseeConverter::class, 'convert']);
    }

    /**
     * Gets a licensee by its number.
     *
     * @param Context $context
     * @param string $number licensee number
     * @return Licensee|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the licensee does not exist
     */
    public static function get(Context $context, string $number): ?Licensee
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::LICENSEE_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToLicenseeConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's licensees, of all products.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "productNumber=P001" or "page=0;items=50"
     * @return Page of Licensee
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::LICENSEE_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToLicenseeConverter::class, 'convert']);
    }

    /**
     * Updates a licensee with the properties $licensee holds.
     *
     * @param Context $context
     * @param string $number number of the licensee to update
     * @param Licensee $licensee the properties to change
     * @return Licensee|null the updated licensee
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, Licensee $licensee): ?Licensee
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::LICENSEE_ENDPOINT_PATH, $number), $licensee->asPropertiesMap());

        return self::first($response, [ItemToLicenseeConverter::class, 'convert']);
    }

    /**
     * Deletes a licensee.
     *
     * @param Context $context
     * @param string $number licensee number
     * @param bool $forceCascade also delete the licensee's licenses
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number, bool $forceCascade = false): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::LICENSEE_ENDPOINT_PATH, $number), self::cascadeParams($forceCascade));
    }

    /**
     * Validates the licensee's licenses. Same as ValidationService::validate.
     *
     * @param Context $context
     * @param string $number licensee number
     * @param ValidationParameters $validationParameters product number and parameters of the licensing models
     * @param array $meta receives the entries of the response's infos section
     * @return ValidationResults|null
     * @throws MalformedArgumentsException
     * @throws RestException
     * @throws BadSignatureException when the context uses API key identification and has a public key, and the
     * signature is missing or does not match
     */
    public static function validate(Context $context, string $number, ValidationParameters $validationParameters, array &$meta = []): ?ValidationResults
    {
        return ValidationService::validate($context, $number, $validationParameters, $meta);
    }

    /**
     * Moves the licenses of one licensee to another. Mark the source licensee for transfer first
     * (markedForTransfer = true).
     *
     * @param Context $context
     * @param string $number licensee who receives the licenses
     * @param string $sourceLicenseeNumber licensee who gives the licenses away
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function transfer(Context $context, string $number, string $sourceLicenseeNumber): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);
        CheckUtils::paramNotEmpty($sourceLicenseeNumber, Constants::LICENSEE_SOURCE_LICENSEE_NUMBER);

        NetLicensingService::getInstance()->post($context,
            self::path(Constants::LICENSEE_ENDPOINT_PATH, $number, Constants::LICENSEE_ENDPOINT_PATH_TRANSFER),
            [Constants::LICENSEE_SOURCE_LICENSEE_NUMBER => $sourceLicenseeNumber]);
    }
}
