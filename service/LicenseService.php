<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Licenses: create, read, update and delete. A license gives a licensee what its license template defines.
 * See https://netlicensing.io/wiki/license-services
 */
class LicenseService
{
    use ServiceSupport;

    /**
     * Creates a license.
     *
     * @param Context $context
     * @param string $licenseeNumber licensee who gets the license
     * @param string $licenseTemplateNumber license template the license is made from
     * @param License $license properties of the new license; the template provides the defaults
     * @param string|null $transactionNumber optional transaction to record the change in; without it NetLicensing
     * creates a transaction
     * @return License|null the created license
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function create(Context $context, string $licenseeNumber, string $licenseTemplateNumber, License $license, ?string $transactionNumber = null): ?License
    {
        CheckUtils::paramNotEmpty($licenseeNumber, Constants::LICENSEE_NUMBER);
        CheckUtils::paramNotEmpty($licenseTemplateNumber, Constants::LICENSE_TEMPLATE_NUMBER);

        $license->setProperty(Constants::LICENSEE_NUMBER, $licenseeNumber);
        $license->setProperty(Constants::LICENSE_TEMPLATE_NUMBER, $licenseTemplateNumber);

        if ($transactionNumber) $license->setProperty(Constants::TRANSACTION_NUMBER, $transactionNumber);

        $response = NetLicensingService::getInstance()
            ->post($context, Constants::LICENSE_ENDPOINT_PATH, $license->asPropertiesMap());

        return self::first($response, [ItemToLicenseConverter::class, 'convert']);
    }

    /**
     * Gets a license by its number.
     *
     * @param Context $context
     * @param string $number license number
     * @return License|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the license does not exist
     */
    public static function get(Context $context, string $number): ?License
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::LICENSE_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToLicenseConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's licenses.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "licenseeNumber=L001" or "page=0;items=50"
     * @return Page of License
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::LICENSE_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToLicenseConverter::class, 'convert']);
    }

    /**
     * Updates a license with the properties $license holds.
     *
     * @param Context $context
     * @param string $number number of the license to update
     * @param License $license the properties to change
     * @param string|null $transactionNumber optional transaction to record the change in
     * @return License|null the updated license
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, License $license, ?string $transactionNumber = null): ?License
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        if ($transactionNumber) $license->setProperty(Constants::TRANSACTION_NUMBER, $transactionNumber);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::LICENSE_ENDPOINT_PATH, $number), $license->asPropertiesMap());

        return self::first($response, [ItemToLicenseConverter::class, 'convert']);
    }

    /**
     * Deletes a license.
     *
     * @param Context $context
     * @param string $number license number
     * @param bool $forceCascade also delete entities that depend on the license
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number, bool $forceCascade = false): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::LICENSE_ENDPOINT_PATH, $number), self::cascadeParams($forceCascade));
    }
}
