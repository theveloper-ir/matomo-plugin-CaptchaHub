<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CaptchaHub;

use Piwik\Container\StaticContainer;
use Piwik\Piwik;
use Piwik\Plugin;
use Piwik\Plugins\CaptchaHub\Validation\CloudflareTurnstileValidator;
use Piwik\Plugins\CaptchaHub\Validation\GoogleRecaptchaValidator;
use Piwik\Plugins\Login\FormLogin;
use Piwik\View\SecurityPolicy;

class CaptchaHub extends Plugin
{
    private $settings;
    protected $pluginName = 'CaptchaHub';

    const PROVIDER_GOOGLE = 'googleRecaptcha';
    const PROVIDER_CLOUDFLARE = 'cloudflareTurnstile';

    public function __construct()
    {
        parent::__construct();
        $this->settings = new SystemSettings();
    }

    public function registerEvents()
    {
        return [
            'Request.initAuthenticationObject' => 'addCaptchaFieldToLoginForm',
            // the login form is rendered by these actions (directly or via User.isNotAuthorized)
            'Controller.Login.' => 'addCaptchaContentSecurityPolicy',
            'Controller.Login.index' => 'addCaptchaContentSecurityPolicy',
            'Controller.Login.login' => 'addCaptchaContentSecurityPolicy',
            // rendered right below the login form, see login.twig
            'Template.loginNav' => 'renderCaptchaWidget',
        ];
    }

    /**
     * Validates the captcha response when the login form is submitted.
     */
    public function addCaptchaFieldToLoginForm()
    {
        if (!$this->settings->captchaStatus->getValue()) {
            return;
        }

        $form = new FormLogin();

        if (!$form->validate()) {
            return;
        }

        switch ($this->settings->captchaProvider->getValue()) {
            case self::PROVIDER_GOOGLE:
                $this->validateGoogleRecaptcha();
                break;

            case self::PROVIDER_CLOUDFLARE:
                $this->validateCloudflareTurnstile();
                break;
        }
    }

    /**
     * Allow the captcha provider domains in Matomo's own Content-Security-Policy header.
     * Works on every web server, no .htaccess or server config needed.
     */
    public function addCaptchaContentSecurityPolicy()
    {
        if (!$this->settings->captchaStatus->getValue()) {
            return;
        }

        switch ($this->settings->captchaProvider->getValue()) {
            case self::PROVIDER_GOOGLE:
                $sources = [
                    'script-src' => 'https://www.google.com/recaptcha/ https://www.gstatic.com/recaptcha/',
                    'frame-src' => 'https://www.google.com/recaptcha/ https://recaptcha.google.com/recaptcha/',
                    'connect-src' => 'https://www.google.com/recaptcha/',
                ];
                break;

            case self::PROVIDER_CLOUDFLARE:
                $sources = [
                    'script-src' => 'https://challenges.cloudflare.com',
                    'frame-src' => 'https://challenges.cloudflare.com',
                ];
                break;

            default:
                return;
        }

        $securityPolicy = StaticContainer::get(SecurityPolicy::class);

        foreach ($sources as $directive => $hosts) {
            // a directive without a fallback value would replace default-src for this
            // directive, so keep Matomo's default sources and only append the provider hosts
            $securityPolicy->addPolicy($directive, SecurityPolicy::RULE_DEFAULT . ' ' . $hosts);
        }
    }

    /**
     * Adds the captcha widget to the login page using the official Template.loginNav event.
     *
     * The event is triggered right after the closing form tag, so a small script moves the
     * widget into the form (above the submit button). Otherwise the response field would not
     * be submitted together with the login credentials.
     *
     * @param string $out    Output of the event, other plugins may have added content already.
     * @param string $position "top" or "bottom", the event is triggered once for each of them.
     */
    public function renderCaptchaWidget(&$out, $position = null)
    {
        if ($position !== 'bottom' || !$this->isCaptchaConfigured()) {
            return;
        }

        $siteKey = htmlspecialchars($this->settings->siteKey->getValue(), ENT_QUOTES, 'UTF-8');

        switch ($this->settings->captchaProvider->getValue()) {
            case self::PROVIDER_GOOGLE:
                $scriptUrl = 'https://www.google.com/recaptcha/api.js';
                $widgetClass = 'g-recaptcha';
                break;

            case self::PROVIDER_CLOUDFLARE:
                $scriptUrl = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
                $widgetClass = 'cf-turnstile';
                break;

            default:
                return;
        }

        // The mover script has to run before the provider script renders the widget, so it
        // is placed before it. Matomo's default CSP allows inline scripts.
        $out .= '
<div class="loginForm__row" id="captchaHubWidget">
    <div class="row">
        <div class="col s12">
            <div class="loginForm__field">
                <div class="' . $widgetClass . '" data-sitekey="' . $siteKey . '" tabindex="30"></div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var widget = document.getElementById("captchaHubWidget");
    var submit = document.getElementById("login_form_submit");
    var submitRow = submit ? submit.closest(".loginForm__row") : null;
    if (widget && submitRow && submitRow.parentNode) {
        submitRow.parentNode.insertBefore(widget, submitRow);
    }
})();
</script>
<script src="' . $scriptUrl . '" async defer></script>
';
    }

    /**
     * The widget is only shown, and the response only validated, when both keys are set.
     * Otherwise an admin could lock themselves out with an incomplete configuration.
     */
    private function isCaptchaConfigured()
    {
        return $this->settings->captchaStatus->getValue()
            && !empty($this->settings->siteKey->getValue())
            && !empty($this->settings->secretKey->getValue());
    }

    private function validateGoogleRecaptcha()
    {
        // do not lock admins out when keys are not configured yet
        if (!$this->isCaptchaConfigured()) {
            return;
        }

        $token = $_POST['g-recaptcha-response'] ?? '';

        $isValid = (new GoogleRecaptchaValidator())->validate($token);

        if ($isValid !== true) {
            throw new \Exception(Piwik::translate('CaptchaHub_CaptchaNotChecked'));
        }
    }

    private function validateCloudflareTurnstile()
    {
        // do not lock admins out when keys are not configured yet
        if (!$this->isCaptchaConfigured()) {
            return;
        }

        $token = $_POST['cf-turnstile-response'] ?? '';

        $isValid = (new CloudflareTurnstileValidator())->validate($token);

        if ($isValid !== true) {
            throw new \Exception(Piwik::translate('CaptchaHub_CaptchaNotChecked'));
        }
    }
}
