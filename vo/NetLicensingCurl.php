<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;


use Curl\Curl;
use ErrorException;

class NetLicensingCurl extends Curl
{
    /**
     * Encodes form parameters; array values are sent as repeated keys (key=1&key=2).
     *
     * The parent class is not used for arrays: it uploads the file named by any value that starts with "@".
     *
     * @access public
     * @param  $data
     *
     * @return array|string
     * @throws ErrorException
     */
    public function buildPostData($data)
    {
        if (!is_array($data)) {
            return parent::buildPostData($data);
        }

        $pairs = [];

        foreach ($data as $key => $value) {
            // an empty list is sent as an empty value, which clears the property
            foreach (is_array($value) ? ($value ?: ['']) : [$value] as $element) {
                $element = is_bool($element) ? (int)$element : $element;
                $pairs[] = urlencode((string)$key) . '=' . urlencode((string)$element);
            }
        }

        return implode('&', $pairs);
    }


    public function toArray(): array
    {
        return [
            'error' => $this->error,
            'errorCode' => $this->errorCode,
            'errorMessage' => $this->errorMessage,
            'curlError' => $this->curlError,
            'curlErrorCode' => $this->curlErrorCode,
            'curlErrorMessage' => $this->curlErrorMessage,
            'httpError' => $this->httpError,
            'httpStatusCode' => $this->httpStatusCode,
            'httpErrorMessage' => $this->httpErrorMessage,
            'url' => $this->url,
            'effectiveUrl' => $this->effectiveUrl,
            'requestHeaders' => $this->requestHeaders,
            'responseHeaders' => $this->responseHeaders,
            'rawResponseHeaders' => $this->rawResponseHeaders,
            'response' => $this->response,
            'rawResponse' => $this->rawResponse,
        ];
    }
}
