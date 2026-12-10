<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

class ItemToBundleConverter
{
    public static function convert($item): Bundle
    {
        return new Bundle(ItemToArrayConverter::convert($item));
    }
}
