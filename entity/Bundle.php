<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * A bundle sells several license templates together, at one price.
 *
 * @property string $number unique number; NetLicensing generates one if none is set
 * @property boolean $active
 * @property string $name name shown to the customer
 * @property float $price price of the bundle; a price above 0 needs a currency
 * @property string $currency EUR or USD
 * @property string $description
 *
 * @method string getNumber($default = null)
 * @method boolean getActive($default = null)
 * @method string getName($default = null)
 * @method float getPrice($default = null)
 * @method string getCurrency($default = null)
 * @method string getDescription($default = null)
 * @method Bundle setNumber(string $number)
 * @method Bundle setActive(bool $active)
 * @method Bundle setName(string $name)
 * @method Bundle setPrice($price)
 * @method Bundle setCurrency(string $currency)
 * @method Bundle setDescription(string $description)
 */
class Bundle extends BaseEntity
{
    protected array $casts = [
        'active' => 'boolean_string',
        'price' => 'double',
    ];

    /**
     * Sets the license templates of the bundle.
     *
     * @param string[]|string $licenseTemplateNumbers an array of numbers, or the numbers comma-separated
     * @return $this
     */
    public function setLicenseTemplateNumbers(array|string $licenseTemplateNumbers): Bundle
    {
        if (is_array($licenseTemplateNumbers)) {
            $licenseTemplateNumbers = implode(',', $licenseTemplateNumbers);
        }

        return $this->setProperty(Constants::BUNDLE_LICENSE_TEMPLATE_NUMBERS, $licenseTemplateNumbers);
    }

    /**
     * @return string[] numbers of the license templates of the bundle
     */
    public function getLicenseTemplateNumbers(): array
    {
        return self::splitList($this->getProperty(Constants::BUNDLE_LICENSE_TEMPLATE_NUMBERS));
    }

    /**
     * @return string[]
     */
    private static function splitList(?string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)$value)), 'strlen'));
    }
    public function asPropertiesMap(): array
    {
        $map = parent::asPropertiesMap();

        // set by NetLicensing, not sent back
        unset($map['productNumber'], $map['staleLicenseTemplateNumbers']);

        return $map;
    }

}
