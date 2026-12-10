<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

use DateTime;

/**
 * Result of a licensee validation: one array of properties per product module, keyed by product module number.
 * Each array holds at least "valid" ("true" or "false"), "productModuleNumber", "productModuleName" and
 * "licensingModel"; the licensing model adds its own properties and lists.
 *
 * @package NetLicensing
 */
class ValidationResults
{
    protected array $validators = [];
    protected ?DateTime $ttl = null;

    public function getValidations(): array
    {
        return $this->validators;
    }

    public function getProductModuleValidation(string $productModuleNumber): mixed
    {
        return $this->validators[$productModuleNumber] ?? null;
    }

    public function setProductModuleValidation(string $productModuleNumber, mixed $productModuleValidation): ValidationResults
    {
        $this->validators[$productModuleNumber] = $productModuleValidation;
        return $this;
    }

    public function __toString(): string
    {
        $modules = [];

        foreach ($this->validators as $productModuleNumber => $validator) {
            $values = [];

            foreach ((array)$validator as $key => $value) {
                $values[] = $key . '=' . (is_scalar($value) ? $value : json_encode($value));
            }

            $modules[] = 'ProductModule<' . $productModuleNumber . '>{' . implode(', ', $values) . '}';
        }

        return 'ValidationResult [' . implode(', ', $modules) . ']';
    }

    /**
     * Time until which the result may be cached, or null when the response named none.
     */
    public function getTtl(): ?DateTime
    {
        return $this->ttl;
    }

    public function setTtl(DateTime $ttl): ValidationResults
    {
        $this->ttl = $ttl;

        return $this;
    }
}
