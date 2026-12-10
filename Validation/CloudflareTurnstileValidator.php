<?php

namespace Piwik\Plugins\CaptchaHub\Validation;

use Piwik\Container\StaticContainer;
use Piwik\IP;
use Piwik\Piwik;
use Piwik\Plugins\CaptchaHub\SystemSettings;
use Psr\Log\LoggerInterface;

class CloudflareTurnstileValidator
{
    private $secretKey;

    public function __construct()
    {
        $settings = new SystemSettings();
        $this->secretKey = $settings->secretKey->getValue();
    }

    /**
     * Validate the captcha response token.
     *
     * @param string $responseToken
     * @return bool
     */
    public function validate($responseToken)
    {
        if (empty($responseToken)) {
            throw new \InvalidArgumentException(Piwik::translate('CaptchaHub_CaptchaNotChecked'));
        }

        return $this->isCaptchaValid($responseToken);
    }

    /**
     * Check if the captcha response token is valid.
     *
     * @param string $responseToken
     * @return bool
     */
    private function isCaptchaValid($responseToken)
    {
        $turnstileVerifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        $response = $this->makeHttpRequest($turnstileVerifyUrl, [
            'secret' => $this->secretKey,
            'response' => $responseToken,
            'remoteip' => IP::getIpFromHeader()
        ]);

        return !empty($response['success']) && $response['success'] === true;
    }

    /**
     * Make an HTTP request and return the response as an array.
     *
     * @param string $url
     * @param array $params
     * @return array
     */
    private function makeHttpRequest($url, array $params)
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        // the certificate of the provider has to be verified, otherwise somebody between this
        // server and the provider could read the secret key and fake the answer
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        // The provider answers a rejected token with a JSON body, for some providers with
        // a 4xx status. So the body is what counts, the status is only logged.
        $decoded = $response === false ? null : json_decode($response, true);

        if (!is_array($decoded)) {
            StaticContainer::get(LoggerInterface::class)->warning(
                'CaptchaHub: the captcha verification request failed. HTTP code: {code}, error: {error}',
                ['code' => $httpCode, 'error' => $curlError]
            );

            throw new \RuntimeException(Piwik::translate('CaptchaHub_CaptchaFailed'));
        }

        return $decoded;
    }
}
