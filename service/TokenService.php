<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Tokens: API keys, shop links, customer portal links and short-lived access tokens.
 * See https://netlicensing.io/wiki/token-services
 */
class TokenService
{
    use ServiceSupport;

    /**
     * Creates a token. Set tokenType to DEFAULT, APIKEY, SHOP or ACTION (see Constants::TOKEN_TYPE_*).
     * A SHOP token has a shopURL, an ACTION token with action=licenseeLogin a customerPortalURL.
     *
     * @param Context $context
     * @param Token $token properties of the new token
     * @return Token|null the created token
     * @throws RestException with HTTP 403 when an API key that is not ROLE_APIKEY_ADMIN asks for another type than
     * SHOP or ACTION
     */
    public static function create(Context $context, Token $token): ?Token
    {
        $response = NetLicensingService::getInstance()
            ->post($context, Constants::TOKEN_ENDPOINT_PATH, $token->asPropertiesMap());

        return self::first($response, [ItemToTokenConverter::class, 'convert']);
    }

    /**
     * Gets a token by its number.
     *
     * @param Context $context
     * @param string $number token number
     * @return Token|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the token does not exist
     */
    public static function get(Context $context, string $number): ?Token
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::TOKEN_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToTokenConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's tokens.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "tokenType=APIKEY"
     * @return Page of Token
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::TOKEN_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToTokenConverter::class, 'convert']);
    }

    /**
     * Deletes a token.
     *
     * @param Context $context
     * @param string $number token number
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::TOKEN_ENDPOINT_PATH, $number));
    }
}
