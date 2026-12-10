<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Operations of individual licensing models. Only the PricingTable model has one: rendering the pricing table.
 */
class LicensingModelService
{
    use ServiceSupport;

    /**
     * Renders the pricing table of a product module that uses the PricingTable licensing model.
     *
     * @param Context $context
     * @param string $productModuleNumber a product module with licensing model PricingTable
     * @return string the pricing table as an HTML page
     * @throws MalformedArgumentsException
     * @throws RestException with HTTP 400 when the module uses another licensing model; that error comes as an
     * HTML page, so getErrorId() is null
     */
    public static function renderPricingTable(Context $context, string $productModuleNumber): string
    {
        CheckUtils::paramNotEmpty($productModuleNumber, Constants::PRODUCT_MODULE_NUMBER);

        return (string)NetLicensingService::getInstance()->request($context, 'get',
            self::path(Constants::LICENSING_MODEL_ENDPOINT_PATH, Constants::LICENSING_MODEL_PRICING_TABLE,
                Constants::LICENSING_MODEL_ENDPOINT_PATH_RENDER),
            [Constants::PRODUCT_MODULE_NUMBER => $productModuleNumber],
            NetLicensingService::ACCEPT_HTML);
    }
}
