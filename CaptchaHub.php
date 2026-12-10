<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CaptchaHub;

use Piwik\Plugins\Login\FormLogin;
use Piwik\Plugins\CaptchaHub\Controller as CaptchaHubController;
use Piwik\Common;
use Piwik\Db;
use Piwik\Piwik;
use Piwik\Plugin;
use Piwik\Container\StaticContainer;
use Piwik\View\SecurityPolicy;
use Piwik\Plugins\CaptchaHub\Validation\GoogleRecaptchaValidator;
use Piwik\Plugins\CaptchaHub\Validation\CloudflareTurnstileValidator;

class CaptchaHub extends Plugin
{
    private $settings;
    protected $pluginName = 'CaptchaHub';

    const START_CAPTCHA = '<!-- Start Captcha -->';
    const END_CAPTCHA = '<!-- End Captcha -->';
    const GOOGLE_RECAPTCHA_TAGS = 'class="g-recaptcha"';
    const CLOUDFLARE_TURNSTILE_TAGS = 'class="cf-turnstile"';
    const LOGIN_TEMPLATE_PATH = PIWIK_INCLUDE_PATH . DIRECTORY_SEPARATOR . "plugins" . DIRECTORY_SEPARATOR ."Login/templates/login.twig";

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
        ];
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
            case 'googleRecaptcha':
                $sources = [
                    'script-src' => 'https://www.google.com/recaptcha/ https://www.gstatic.com/recaptcha/',
                    'frame-src' => 'https://www.google.com/recaptcha/ https://recaptcha.google.com/recaptcha/',
                    'connect-src' => 'https://www.google.com/recaptcha/',
                ];
                break;

            case 'cloudflareTurnstile':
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

    public function addCaptchaFieldToLoginForm()
    {
        $form = new FormLogin();
        $provider = $this->settings->captchaProvider->getValue();

        if ($this->settings->captchaStatus->getValue() && $form->validate())
        {
            if ($provider === 'googleRecaptcha')
                $this->validateGoogleRecaptcha();
            else if ($provider === 'cloudflareTurnstile')
                $this->validateCloudflareTurnstile();
        }
        else if(isset($_POST['settingValues']['CaptchaHub']) && $_POST['settingValues']['CaptchaHub'][0]['value'] == 0)
        {
            $this->removeTextFromFile(self::LOGIN_TEMPLATE_PATH, self::START_CAPTCHA, self::END_CAPTCHA);
        }
        else if (isset($_POST['settingValues']['CaptchaHub']) && $_POST['settingValues']['CaptchaHub'][0]['value'] == 1)
            $this->addCaptchaToTemplate();
    }

    public function addCaptchaToTemplate()
    {
        $provider = $_POST['settingValues']['CaptchaHub'][1]['value'];

        switch ($provider) 
        {
            case 'googleRecaptcha':
                $this->addCaptchaToTemplateHelper(
                    'https://www.google.com/recaptcha/api.js',
                    self::GOOGLE_RECAPTCHA_TAGS
                );
                break;
                
            case 'cloudflareTurnstile':
                $this->addCaptchaToTemplateHelper(
                    'https://challenges.cloudflare.com/turnstile/v0/api.js',
                    self::CLOUDFLARE_TURNSTILE_TAGS
                );
                break;
        }
    }

    private function getTemplateContent($filePath)
    {
        if (file_exists($filePath)) 
            return file_get_contents($filePath);
        else 
            throw new \Exception("File {$filePath} Not Found ");
    }
    
    private function putTemplateContent($filePath, $content)
    {
        if (!file_exists($filePath)) 
            throw new \Exception("File {$filePath} Not Found ");

        $bytesWritten = file_put_contents($filePath, $content);

        if ($bytesWritten === false)
            throw new \Exception('Failed to write on file: ' . $filePath);

        return $bytesWritten;
    }
    
    private function addCaptchaToTemplateHelper($scriptSrc, $captchaClass)
    {
        if(!$this->settings->captchaStatus->getValue())
        {
            $db = Db::get();
            $db->update(Common::prefixTable('plugin_setting'),['setting_value'=>1],'plugin_name = "CaptchaHub" and setting_name = "captchaStatus"');
        }

        $siteKey = isset($_POST['settingValues']['CaptchaHub'][2]['value'])?$_POST['settingValues']['CaptchaHub'][2]['value']:$this->settings->siteKey->getValue();
        $templateContent = $this->getTemplateContent(self::LOGIN_TEMPLATE_PATH);
        $containsStartCaptcha = strpos($templateContent, self::START_CAPTCHA) !== false;
        $containsEndCaptcha = strpos($templateContent, self::END_CAPTCHA) !== false;
        $containsCaptchaTag = strpos($templateContent, $captchaClass) !== false;
        $captchaHtml = PHP_EOL.'
        ' . self::START_CAPTCHA . '
        <div class="row">
            <div class="col s12 input-field">
                <script src="' . $scriptSrc . '" async defer></script>
                <div  '. $captchaClass .' data-sitekey="' . $siteKey . '" tabindex="30"></div>
            </div>
        </div>
        ' . self::END_CAPTCHA . PHP_EOL;


        if (!$containsStartCaptcha && !$containsEndCaptcha) 
        {
            $search = '<label for="login_form_password"><i class="icon-locked icon"></i> {{ \'General_Password\'|translate }}</label>
                        </div>
                    </div>';
            $pattern = '/<label\s+for="login_form_password"><i\s+class="icon-locked\s+icon"><\/i>\s*{{\s*\'General_Password\'\|translate\s*}}<\/label>/';

            if (preg_match($pattern, $templateContent, $matches, PREG_OFFSET_CAPTURE)) 
                $position = $matches[0][1];

            if ($position !== false) 
            {
                $position += strlen($search);
                $newFileContent = substr($templateContent, 0, $position) . $captchaHtml . substr($templateContent, $position);

                $this->putTemplateContent(self::LOGIN_TEMPLATE_PATH, $newFileContent);
            }
        } 
        else if (!$containsCaptchaTag || $siteKey != $this->settings->siteKey->getValue()) 
        {
            $startCaptchaPos = strpos($templateContent, self::START_CAPTCHA);
            $endCaptchaPos = strpos($templateContent, self::END_CAPTCHA);
            $newFileContent = substr($templateContent, 0, $startCaptchaPos) . $captchaHtml . substr($templateContent, $endCaptchaPos + strlen(self::END_CAPTCHA));
            
            $this->putTemplateContent(self::LOGIN_TEMPLATE_PATH, $newFileContent);
        }
    }
    
    public function uninstall()
    {
        $this->deactivate();
    }

    public function activate()
    {
        if($this->settings->captchaStatus->getValue())
        {
            $provider = $this->settings->captchaProvider->getValue();

            switch ($provider) 
            {
                case 'googleRecaptcha':
                    $this->addCaptchaToTemplateHelper(
                        'https://www.google.com/recaptcha/api.js',
                        self::GOOGLE_RECAPTCHA_TAGS
                    );
                    break;
                case 'cloudflareTurnstile':
                    $this->addCaptchaToTemplateHelper(
                        'https://challenges.cloudflare.com/turnstile/v0/api.js',
                        self::CLOUDFLARE_TURNSTILE_TAGS
                    );
                    break;
            }
        }
    }

    public function deactivate()
    {
        if($this->removeTextFromFile(self::LOGIN_TEMPLATE_PATH, self::START_CAPTCHA, self::END_CAPTCHA))
        {
            $db =  Db::get();
            $db->update(Common::prefixTable('plugin_setting'),['setting_value'=>0],'plugin_name = "CaptchaHub" and setting_name = "captchaStatus"');
        }
    }
    
    private function removeTextFromFile($filePath, $startString, $endString) 
    {
        if (!file_exists($filePath)) 
            throw new \Exception("File {$filePath} Not Found ");

        $content = file_get_contents($filePath);

        if ($content === false) 
            throw new \Exception('Failed to Open File : ' . $filePath);

        //Change Pattern For Get All Spaces And Convert To PHP_EOL
        $pattern = '/(\r?\n)*' . preg_quote($startString, '/') . '.*?' . preg_quote($endString, '/') . '(\r?\n)*/s';
        //Remove matched pattern and trim extra newlines
        $newContent = preg_replace($pattern, '', $content);
        //Remove additional blank lines left from the replacement
        $newContent = preg_replace('/(\r?\n){2,}/', PHP_EOL, $newContent);
        $result = file_put_contents($filePath, $newContent);
        
        if ($result === false) 
            throw new \Exception('Failed to write on file: ' . $filePath);  

        return true;
    }

    private function validateGoogleRecaptcha()
    {
        // do not lock admins out when keys are not configured yet
        if (empty($this->settings->secretKey->getValue())) {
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
        if (empty($this->settings->secretKey->getValue())) {
            return;
        }

        $token = $_POST['cf-turnstile-response'] ?? '';

        $isValid = (new CloudflareTurnstileValidator())->validate($token);

        if ($isValid !== true) {
            throw new \Exception(Piwik::translate('CaptchaHub_CaptchaNotChecked'));
        }
    }
}