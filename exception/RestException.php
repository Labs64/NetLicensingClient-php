<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

use Throwable;

/**
 * A request to NetLicensing failed: the server answered with an error, the answer could not be read, or the
 * server could not be reached.
 *
 * The exception code is the HTTP status, or 0 when no response arrived.
 */
class RestException extends NetLicensingException
{
    private ?string $errorId;
    private array $infos;

    /**
     * @param string $message
     * @param int $code HTTP status of the response, 0 when no response arrived
     * @param Throwable|null $previous
     * @param string|null $errorId id of the first error NetLicensing reported, for example "NotFoundException"
     * @param array $infos entries of the response's infos section (objects with id, type and value)
     */
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null,
                                ?string $errorId = null, array $infos = [])
    {
        parent::__construct($message, $code, $previous);

        $this->errorId = $errorId;
        $this->infos = $infos;
    }

    /**
     * HTTP status of the response, or null when no response arrived (connection error or timeout).
     * NetLicensing answers most errors with 400, a missing entity included.
     */
    public function getHttpStatus(): ?int
    {
        return $this->getCode() > 0 ? $this->getCode() : null;
    }

    /**
     * Id of the first error NetLicensing reported, for example "NotFoundException" or "MalformedRequestException".
     * Null when the response named none.
     */
    public function getErrorId(): ?string
    {
        return $this->errorId;
    }

    /**
     * Entries of the response's infos section. Each is an object with id, type (ERROR, WARNING or INFO) and value.
     */
    public function getInfos(): array
    {
        return $this->infos;
    }
}
