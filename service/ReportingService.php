<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Reports about the vendor account: API requests, validations and revenue.
 */
class ReportingService
{
    use ServiceSupport;

    /**
     * Gets a report. Each named list of the report is a key of the result, with one array per list of that name.
     * The JSON "data" property of a data series is decoded into an array of [x, y] points. For example:
     *
     *     $report = ReportingService::getReport($context, Constants::REPORT_REQUESTS_DAY, 'start=1764547200000;end=1765324800000');
     *     $report['Properties'][0]['unit'];   // "day"
     *     $report['RequestsPerDay'][0]['data']; // [[1764547200000, 5176], ...]
     *
     * @param Context $context
     * @param string $reportName one of Constants::REPORT_*: "requests-day", "licenses-revenue-day" or
     * "revenue-license-type"
     * @param string|null $filter optional ";"-separated key=value pairs: the period as "start" and "end" in
     * milliseconds since the epoch, and "unit"
     * @return array the report, or an empty array when the response has no report
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) for an unknown report name
     */
    public static function getReport(Context $context, string $reportName, ?string $filter = null): array
    {
        CheckUtils::paramNotEmpty($reportName, 'reportName');

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::REPORTING_ENDPOINT_PATH, $reportName), self::filterParams($filter));

        if (empty($response->items->item[0])) {
            return [];
        }

        return self::decodeData(ItemToArrayConverter::convert($response->items->item[0]));
    }

    private static function decodeData(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::decodeData($value);
            } elseif ($key === 'data' && is_string($value)) {
                $decoded = json_decode($value, true);
                $values[$key] = is_array($decoded) ? $decoded : $value;
            }
        }

        return $values;
    }
}
