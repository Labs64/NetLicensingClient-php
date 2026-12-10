<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

use Exception;

/**
 * Base class of every exception this library throws. Catch it to handle all NetLicensing failures in one place.
 */
class NetLicensingException extends Exception
{
    public function __toString(): string
    {
        return get_class($this) . ": [" . $this->getCode() . "]: " . $this->getMessage() . "\n";
    }
}
