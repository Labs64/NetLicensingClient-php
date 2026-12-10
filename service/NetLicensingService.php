<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

use Curl\Curl;
use DOMDocument;
use ErrorException;

/**
 * Sends requests to the NetLicensing REST API. The entity services use it; call it directly only for an operation
 * this library does not wrap.
 */
class NetLicensingService
{
    const ACCEPT_JSON = 'application/json';
    const ACCEPT_XML = 'application/xml';
    const ACCEPT_HTML = 'text/html';

    private static ?NetLicensingService $_instance = null;

    /**
     * @var NetLicensingCurl
     */
    private $curl;

    private function __construct()
    {
        $this->curl = new NetLicensingCurl();
        $this->curl->setHeader('Accept', self::ACCEPT_JSON);
        $this->curl->setUserAgent('NetLicensing/PHP ' . Constants::NETLICENSING_VERSION . '/' . PHP_VERSION . ' (https://netlicensing.io)');
    }

    protected function __clone()
    {
    }

    static public function getInstance(): ?NetLicensingService
    {
        if (is_null(self::$_instance)) self::$_instance = new self();
        return self::$_instance;
    }

    /**
     * The curl object that sends the requests.
     *
     * @return Curl|NetLicensingCurl
     */
    public function curl()
    {
        return $this->curl;
    }

    /**
     * Details of the last request: status, headers and raw response. Useful for logging and debugging.
     */
    public function lastCurlInfo(): object
    {
        return (object)$this->curl->toArray();
    }

    /**
     * Sends a GET request.
     *
     * @param Context $context
     * @param string $urlTemplate path below the base URL, for example "product/P001"
     * @param array $queryParams query parameters
     * @return mixed the decoded JSON response, or null for 204 No Content
     * @throws RestException
     */
    public function get(Context $context, $urlTemplate, array $queryParams = [])
    {
        return $this->request($context, 'get', $urlTemplate, $queryParams);
    }

    /**
     * Sends a POST request with form-encoded parameters.
     *
     * @param Context $context
     * @param string $urlTemplate path below the base URL
     * @param array $queryParams form parameters; array values are sent as repeated keys
     * @return mixed the decoded JSON response, or null for 204 No Content
     * @throws RestException
     */
    public function post(Context $context, $urlTemplate, array $queryParams = [])
    {
        return $this->request($context, 'post', $urlTemplate, $queryParams);
    }

    /**
     * Sends a DELETE request.
     *
     * @param Context $context
     * @param string $urlTemplate path below the base URL
     * @param array $queryParams query parameters
     * @return mixed the decoded JSON response, or null for 204 No Content
     * @throws RestException
     */
    public function delete(Context $context, $urlTemplate, array $queryParams = [])
    {
        return $this->request($context, 'delete', $urlTemplate, $queryParams);
    }

    /**
     * Sends a request and returns the response.
     *
     * @param Context $context
     * @param string $method get, post or delete
     * @param string $urlTemplate path below the base URL
     * @param array $queryParams query parameters (GET, DELETE) or form parameters (POST)
     * @param string $accept media type to ask for: ACCEPT_JSON, ACCEPT_XML or ACCEPT_HTML
     * @return mixed for JSON the decoded response object, otherwise the response text; null for 204 No Content
     * @throws RestException when the request fails or NetLicensing answers with an error
     */
    public function request(Context $context, $method, $urlTemplate, array $queryParams = [], string $accept = self::ACCEPT_JSON)
    {
        $restUrl = $context->getBaseUrl() . preg_replace('#/+#', '/', '/' . $urlTemplate);

        $this->validateMethod($method);
        $this->validateBaseUrl($context);
        $this->validateRestUrl($restUrl);

        $this->configure($context);
        $this->curl->setHeader('Accept', $accept);

        if ($context->getVendorNumber()) {
            $queryParams[Constants::VENDOR_NUMBER] = $context->getVendorNumber();
        }

        $response = $this->curl->{strtolower($method)}($restUrl, $queryParams);
        $status = $this->getStatusCode();

        if ($status === 0) {
            throw new RestException(sprintf('No response from %s: %s', $restUrl, $this->curl->curlErrorMessage ?: 'unknown error'));
        }

        if ($status === 204) {
            return null;
        }

        if ($status !== 200) {
            throw $this->errorFromResponse($status, $response);
        }

        if ($accept !== self::ACCEPT_JSON) {
            return (string)$this->curl->rawResponse;
        }

        if (!is_object($response)) {
            throw new RestException(sprintf('Response from %s is not NetLicensing JSON (Content-Type: %s)',
                $restUrl, $this->curl->responseHeaders['Content-Type'] ?? 'none'), $status);
        }

        return $response;
    }

    /**
     * @param $method
     * @throws RestException
     */
    protected function validateMethod($method): void
    {
        if (!in_array(strtolower($method), ['get', 'post', 'delete'])) {
            throw new RestException('Invalid request type:' . $method . ', allowed requests types: GET, POST, DELETE.');
        }
    }

    /**
     * @param Context $context
     * @throws RestException
     */
    protected function validateBaseUrl(Context $context): void
    {
        if (!$context->getBaseUrl()) {
            throw new RestException('Base url must be specified');
        }

        if (filter_var($context->getBaseUrl(), FILTER_VALIDATE_URL) === false) {
            throw new RestException('Base url "' . $context->getBaseUrl() . '" is not a valid URL');
        }
    }

    /**
     * @param $restUrl
     * @return bool
     * @throws RestException
     */
    protected function validateRestUrl($restUrl): bool
    {
        if (filter_var($restUrl, FILTER_VALIDATE_URL) === false) {
            throw new RestException('Rest url"' . $restUrl . '" is not a valid URL');
        }

        return true;
    }

    /**
     * Sets credentials and timeout of the context on the shared curl object.
     *
     * @param Context $context
     * @throws RestException
     */
    private function configure(Context $context): void
    {
        if (!$context->getSecurityMode()) {
            throw new RestException('Security mode must be specified');
        }

        switch ($context->getSecurityMode()) {
            case Constants::BASIC_AUTHENTICATION:
                if (!$context->getUsername()) throw new RestException('Missing parameter "username"');
                if (!$context->getPassword()) throw new RestException('Missing parameter "password"');

                $this->curl->setHeader('Authorization', 'Basic ' . base64_encode($context->getUsername() . ":" . $context->getPassword()));
                break;
            case Constants::APIKEY_IDENTIFICATION:
                if (!$context->getApiKey()) throw new RestException('Missing parameter "apiKey"');

                $this->curl->setHeader('Authorization', 'Basic ' . base64_encode("apiKey:" . $context->getApiKey()));
                break;
            case Constants::ANONYMOUS_IDENTIFICATION:
                // the curl instance is shared, don't send credentials left over from a previous context
                $this->curl->removeHeader('Authorization');
                break;
            default:
                throw new RestException("Unknown security mode");
        }

        $this->curl->setTimeout($context->getTimeout());
    }

    private function getStatusCode(): int
    {
        return (int)$this->curl->httpStatusCode;
    }

    /**
     * Builds the exception for an error response. NetLicensing describes errors in the infos section, in JSON or
     * XML; some errors (for example of the pricing table) come as an HTML page and have no error id.
     */
    private function errorFromResponse(int $status, $response): RestException
    {
        $infos = $this->readInfos($response, (string)$this->curl->rawResponse);

        $error = null;
        foreach ($infos as $info) {
            if (strtoupper($info->type ?? '') === 'ERROR') {
                $error = $info;
                break;
            }
        }
        $error = $error ?? ($infos[0] ?? null);

        $errorId = isset($error->id) && $error->id !== '' ? (string)$error->id : null;
        $message = isset($error->value) && $error->value !== '' ? (string)$error->value : 'Request failed';

        return new RestException(sprintf('%s%s (HTTP %d)', $errorId ? $errorId . ': ' : '', $message, $status),
            $status, null, $errorId, $infos);
    }

    /**
     * @return object[] entries of the infos section, each with id, type and value
     */
    private function readInfos($response, string $rawResponse): array
    {
        if (is_object($response) && isset($response->infos->info) && is_array($response->infos->info)) {
            return $response->infos->info;
        }

        $json = json_decode($rawResponse);
        if (is_object($json) && isset($json->infos->info) && is_array($json->infos->info)) {
            return $json->infos->info;
        }

        if (!str_starts_with(ltrim($rawResponse), '<')) {
            return [];
        }

        $useInternalErrors = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            if (!$document->loadXML($rawResponse, LIBXML_NONET)) {
                return [];
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($useInternalErrors);
        }

        $infos = [];
        foreach ($document->getElementsByTagNameNS('*', 'info') as $info) {
            $infos[] = (object)[
                'id' => $info->getAttribute('id'),
                'type' => $info->getAttribute('type'),
                'value' => $info->textContent,
            ];
        }

        return $infos;
    }

    /**
     * Handle dynamic static method calls into the method.
     *
     * @param string $method
     * @param array $parameters
     * @return mixed
     * @throws ErrorException
     */
    public static function __callStatic(string $method, array $parameters)
    {
        return (new static)->$method(...$parameters);
    }
}
