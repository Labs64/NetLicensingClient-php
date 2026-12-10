<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;


/**
 * Parameters of a licensee validation: the product, properties for an auto-created licensee, dry run, and the
 * parameters each product module's licensing model needs (see setProductModuleValidationParameters).
 */
class ValidationParameters
{
    protected ?string $productNumber = null;
    protected array $licenseeProperties = [];
    protected array $parameters = [];
    protected bool $dryRun = false;
    protected bool $forOfflineUse = false;

    /**
     * Sets the target product
     *
     * optional productNumber, must be provided in case licensee auto-create is enabled
     * @param string $productNumber
     *
     * @return $this
     */
    public function setProductNumber(string $productNumber): ValidationParameters
    {
        $this->productNumber = $productNumber;

        return $this;
    }

    public function getProductNumber(): ?string
    {
        return $this->productNumber;
    }

    /**
     * Get all licensee properties
     *
     * @return array
     */
    public function getLicenseeProperties(): array
    {
        return $this->licenseeProperties;
    }

    /**
     * Set licensee property
     *
     * @param string $key
     * @param $value
     * @return $this
     */
    public function setLicenseeProperty(string $key, mixed $value): ValidationParameters
    {
        $this->licenseeProperties[$key] = $value;

        return $this;
    }

    /**
     * Get licensee property
     *
     * @param string $key
     * @return mixed
     */
    public function getLicenseeProperty(string $key): mixed
    {
        return $this->licenseeProperties[$key] ?? null;
    }

    /**
     * Sets the name for the new licensee
     *
     * optional human-readable licensee name in case licensee will be auto-created. This parameter must not
     * be the name, but can be used to store any other useful string information with new licensees, up to
     * 1000 characters.
     * @param string $licenseeName
     *
     * @return $this
     */
    public function setLicenseeName(string $licenseeName): ValidationParameters
    {
        $this->setLicenseeProperty(Constants::LICENSEE_PROP_LICENSEE_NAME, $licenseeName);

        return $this;
    }

    public function getLicenseeName(): ?string
    {
        $value = $this->getLicenseeProperty(Constants::LICENSEE_PROP_LICENSEE_NAME);
        return is_string($value) ? $value : null;
    }

    /**
     * Sets the licensee secret
     *
     * licensee secret stored on the client side. Refer to Licensee Secret documentation for details.
     * @param string $licenseeSecret
     *
     * @return $this
     * @deprecated use 'NodeLocked' licensing model instead
     */
    public function setLicenseeSecret(string $licenseeSecret): ValidationParameters
    {
        $this->setLicenseeProperty(Constants::LICENSE_PROP_LICENSEE_SECRET, $licenseeSecret);

        return $this;
    }

    /**
     * @deprecated use 'NodeLocked' licensing model instead
     */
    public function getLicenseeSecret(): ?string
    {
        $value = $this->getLicenseeProperty(Constants::LICENSE_PROP_LICENSEE_SECRET);
        return is_string($value) ? $value : null;
    }

    /**
     * Runs the validation without saving changes on the server.
     *
     * @param bool $dryRun
     * @return $this
     */
    public function setDryRun(bool $dryRun): ValidationParameters
    {
        $this->dryRun = $dryRun;

        return $this;
    }

    public function isDryRun(): bool
    {
        return $this->dryRun;
    }

    /**
     * Asks for a response prepared for offline validation. ValidationService::retrieveValidationFile sets it.
     *
     * @param bool $forOfflineUse
     * @return $this
     */
    public function setForOfflineUse(bool $forOfflineUse): ValidationParameters
    {
        $this->forOfflineUse = $forOfflineUse;

        return $this;
    }

    public function isForOfflineUse(): bool
    {
        return $this->forOfflineUse;
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * @param string $productModuleNumber
     * @return array the parameters set for the product module
     */
    public function getProductModuleValidationParameters(string $productModuleNumber): array
    {
        if (empty($this->parameters[$productModuleNumber])) {
            $this->parameters[$productModuleNumber] = array();
        }
        return $this->parameters[$productModuleNumber];
    }

    /**
     * Adds parameters of the licensing model of one product module, for example:
     *
     *     // Floating: check out a session
     *     ['sessionId' => 'session-1', 'action' => 'checkOut']
     *     // NodeLocked: bind to a machine
     *     ['nodeSecret' => 'machine-fingerprint']
     *     // PayPerUse: count usage
     *     ['usedQuantity' => 1]
     *
     * A key already set for the module keeps its first value.
     *
     * @param string $productModuleNumber
     * @param array $productModuleParameters parameter name => value; see Constants::VALIDATION_*
     */
    public function setProductModuleValidationParameters(string $productModuleNumber, array $productModuleParameters): void
    {
        if (empty($this->parameters[$productModuleNumber])) {
            $this->parameters[$productModuleNumber] = array();
        }
        $this->parameters[$productModuleNumber] += $productModuleParameters;
    }
}
