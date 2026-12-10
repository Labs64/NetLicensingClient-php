<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * License templates: create, read, update and delete. A license template defines what a license grants and costs.
 * See https://netlicensing.io/wiki/license-template-services
 */
class LicenseTemplateService
{
    use ServiceSupport;

    /**
     * Creates a license template.
     *
     * @param Context $context
     * @param string $productModuleNumber product module the template belongs to
     * @param LicenseTemplate $licenseTemplate the properties of the new template; licenseType is required
     * @return LicenseTemplate|null the created license template
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function create(Context $context, string $productModuleNumber, LicenseTemplate $licenseTemplate): ?LicenseTemplate
    {
        CheckUtils::paramNotEmpty($productModuleNumber, Constants::PRODUCT_MODULE_NUMBER);

        $licenseTemplate->setProperty(Constants::PRODUCT_MODULE_NUMBER, $productModuleNumber);

        $response = NetLicensingService::getInstance()
            ->post($context, Constants::LICENSE_TEMPLATE_ENDPOINT_PATH, $licenseTemplate->asPropertiesMap());

        return self::first($response, [ItemToLicenseTemplateConverter::class, 'convert']);
    }

    /**
     * Gets a license template by its number.
     *
     * @param Context $context
     * @param string $number license template number
     * @return LicenseTemplate|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the template does not exist
     */
    public static function get(Context $context, string $number): ?LicenseTemplate
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::LICENSE_TEMPLATE_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToLicenseTemplateConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's license templates.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "productModuleNumber=M001" or "page=0;items=50"
     * @return Page of LicenseTemplate
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::LICENSE_TEMPLATE_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToLicenseTemplateConverter::class, 'convert']);
    }

    /**
     * Updates a license template with the properties $licenseTemplate holds.
     *
     * @param Context $context
     * @param string $number number of the template to update
     * @param LicenseTemplate $licenseTemplate the properties to change
     * @return LicenseTemplate|null the updated license template
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, LicenseTemplate $licenseTemplate): ?LicenseTemplate
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::LICENSE_TEMPLATE_ENDPOINT_PATH, $number), $licenseTemplate->asPropertiesMap());

        return self::first($response, [ItemToLicenseTemplateConverter::class, 'convert']);
    }

    /**
     * Deletes a license template.
     *
     * @param Context $context
     * @param string $number license template number
     * @param bool $forceCascade also delete the licenses made from it
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number, bool $forceCascade = false): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::LICENSE_TEMPLATE_ENDPOINT_PATH, $number), self::cascadeParams($forceCascade));
    }
}
