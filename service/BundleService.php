<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Bundles: sell several license templates together, at one price.
 * See https://netlicensing.io/wiki/bundle-services
 */
class BundleService
{
    use ServiceSupport;

    /**
     * Creates a bundle.
     *
     * @param Context $context
     * @param Bundle $bundle properties of the new bundle; name is required, and a price above 0 needs a currency
     * @return Bundle|null the created bundle
     * @throws RestException
     */
    public static function create(Context $context, Bundle $bundle): ?Bundle
    {
        $response = NetLicensingService::getInstance()
            ->post($context, Constants::BUNDLE_ENDPOINT_PATH, $bundle->asPropertiesMap());

        return self::first($response, [ItemToBundleConverter::class, 'convert']);
    }

    /**
     * Gets a bundle by its number.
     *
     * @param Context $context
     * @param string $number bundle number
     * @return Bundle|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the bundle does not exist
     */
    public static function get(Context $context, string $number): ?Bundle
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::BUNDLE_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToBundleConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's bundles.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "page=0;items=50"
     * @return Page of Bundle
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::BUNDLE_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToBundleConverter::class, 'convert']);
    }

    /**
     * Updates a bundle with the properties $bundle holds.
     *
     * @param Context $context
     * @param string $number number of the bundle to update
     * @param Bundle $bundle the properties to change
     * @return Bundle|null the updated bundle
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, Bundle $bundle): ?Bundle
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::BUNDLE_ENDPOINT_PATH, $number), $bundle->asPropertiesMap());

        return self::first($response, [ItemToBundleConverter::class, 'convert']);
    }

    /**
     * Deletes a bundle.
     *
     * @param Context $context
     * @param string $number bundle number
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::BUNDLE_ENDPOINT_PATH, $number));
    }

    /**
     * Creates a license for each license template of the bundle and gives them to a licensee.
     *
     * @param Context $context
     * @param string $number bundle number
     * @param string $licenseeNumber licensee who gets the licenses
     * @param string|null $transactionNumber optional transaction to record the licenses in
     * @return Page of License, one for each license created
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function obtain(Context $context, string $number, string $licenseeNumber, ?string $transactionNumber = null): Page
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);
        CheckUtils::paramNotEmpty($licenseeNumber, Constants::LICENSEE_NUMBER);

        $params = [Constants::LICENSEE_NUMBER => $licenseeNumber];

        if ($transactionNumber) {
            $params[Constants::TRANSACTION_NUMBER] = $transactionNumber;
        }

        $response = NetLicensingService::getInstance()->post($context,
            self::path(Constants::BUNDLE_ENDPOINT_PATH, $number, Constants::BUNDLE_ENDPOINT_PATH_OBTAIN), $params);

        return self::page($response, [ItemToLicenseConverter::class, 'convert']);
    }
}
