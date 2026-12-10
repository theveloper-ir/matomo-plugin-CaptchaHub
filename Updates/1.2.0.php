<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CaptchaHub;

use Piwik\Updater;
use Piwik\Updates as PiwikUpdates;

/**
 * Versions before 1.2.0 edited core files at runtime:
 *  - the captcha block was written into plugins/Login/templates/login.twig
 *  - Content-Security-Policy headers were written into the .htaccess of Matomo
 *
 * Both are now handled through Matomo's own APIs (Template.loginNav event and SecurityPolicy),
 * so the leftovers of the old versions have to be removed, otherwise the widget would be shown
 * twice and an outdated header would be sent next to Matomo's own one.
 */
class Updates_1_2_0 extends PiwikUpdates
{
    public function doUpdate(Updater $updater)
    {
        $this->cleanLoginTemplate(PIWIK_INCLUDE_PATH . '/plugins/Login/templates/login.twig');
        $this->cleanHtaccess(PIWIK_INCLUDE_PATH . '/.htaccess');
    }

    private function cleanLoginTemplate($file)
    {
        if (!is_file($file) || !is_readable($file)) {
            return;
        }

        $content = file_get_contents($file);
        if ($content === false) {
            return;
        }

        // also remove the blank lines in front of the block, but keep the line break of the previous line
        $cleaned = preg_replace(
            '/(?<=\n)(?:[ \t]*\r?\n)*[ \t]*<!-- Start Captcha -->.*?<!-- End Captcha -->[ \t]*(\r?\n)?/s',
            '',
            $content
        );

        if ($cleaned === null) {
            return;
        }

        // some older versions inserted the block in the wrong place and split the title
        // 'Login_LogIn' into two parts, join them again
        $cleaned = preg_replace("/'Login_Lo\s*gIn'/", "'Login_LogIn'", $cleaned);

        $this->writeIfChanged($file, $content, $cleaned);
    }

    private function cleanHtaccess($file)
    {
        if (!is_file($file) || !is_readable($file)) {
            return;
        }

        $content = file_get_contents($file);
        if ($content === false) {
            return;
        }

        $cleaned = preg_replace(
            '/[ \t]*#(googleRecaptcha|cloudflareTurnstile) Headers.*?#End \1 Headers[ \t]*(\r?\n)?/s',
            '',
            $content
        );

        if ($cleaned === null || $cleaned === $content) {
            return;
        }

        if (trim($cleaned) === '') {
            // the old versions created an empty .htaccess if there was none, nothing left to keep
            @unlink($file);
            return;
        }

        $this->writeIfChanged($file, $content, $cleaned);
    }

    private function writeIfChanged($file, $old, $new)
    {
        if ($new === $old || !is_writable($file)) {
            // not writable: the file has to be cleaned manually, do not break the update for it
            return;
        }

        file_put_contents($file, $new);
    }
}
