# Changelog

## CaptchaHub

### 2.0.0 - 2026-12-11
#### Changed
- Compatible with Matomo 6. Requires Matomo 6.0.0-b1 or higher (below Matomo 7) and PHP 8.1 or higher.
- Matomo 5 is still supported by the 1.x releases on the `master` branch.

### 1.2.1 - 2026-12-10
#### Fixed
- The plugin settings can be saved while the captcha is disabled. Before, the key fields were validated even when the captcha was off, and an empty provider with a secret key showed "Unknown CAPTCHA provider selected".
- Whitespace around the Site Key and the Secret Key is removed when saving.
- The update from older versions no longer leaves blank lines in `plugins/Login/templates/login.twig` after removing the old captcha block.

#### Changed
- New screenshots and a redesigned README.

### 1.2.0 - 2026-12-10
#### Security
- A captcha response that the provider did not confirm is now rejected. Before, only an empty response was rejected, so any non-empty value passed the login check.
- The TLS certificate of Google and Cloudflare is now verified when the response is checked. Before, verification was switched off, so somebody between the server and the provider could read the secret key and fake the answer.
- Requests to the provider have a timeout, and a failed request is logged and shown as a failed verification.

#### Added
- A loading indicator is shown until the captcha widget has loaded, and a message if it cannot be loaded within 15 seconds.
- The plugin category (`security`) and a donation address in `plugin.json`, a privacy section about the external captcha services and a support section in the README.

#### Fixed
- The plugin was shown as "not compatible with Matomo" and caused `Trying to access array offset on null` warnings, because the plugin class did not call the parent constructor.
- `Undefined array key` warnings for `g-recaptcha-response` and `cf-turnstile-response`.
- The captcha block could be written into the middle of other markup of `login.twig` (for example the login title) on newer Matomo versions.
- Captcha errors are now shown inside the login form instead of on Matomo's error page, and the error text is translated.
- The author name in `plugin.json`.

#### Changed
- The captcha widget is rendered with Matomo's `Template.loginNav` event. `plugins/Login/templates/login.twig` is no longer modified.
- The captcha provider hosts are added to Matomo's own Content-Security-Policy through `SecurityPolicy`. `.htaccess` is no longer modified, so the plugin works on any web server (Apache, nginx, ...).
- The captcha is only shown and validated when the Site Key and the Secret Key are set, so an incomplete configuration can no longer lock out the administrator.

#### Removed
- All runtime editing of `login.twig` and `.htaccess`, and the activate, deactivate and uninstall hooks that did it.
- The unused controller.

#### Upgrade notes
- The update to 1.2.0 removes the captcha block and the headers that older versions wrote into `plugins/Login/templates/login.twig` and `.htaccess`. If a file is not writable, remove the leftovers manually (the block between `<!-- Start Captcha -->` and `<!-- End Captcha -->`, and the `#googleRecaptcha Headers` / `#cloudflareTurnstile Headers` blocks).

### 1.1.0 - 2024-08-15
#### Changed
- Refactored methods and fixed bugs.
- Added `changes.json`.

### 1.0.0 - 2024-08-03
#### Added
- Initial release of CaptchaHub plugin.
- Added support for Google reCAPTCHA.
- Added support for Cloudflare Turnstile.
- Integration with Matomo login form.
- Added configuration options for CAPTCHA provider and site key and secret key.
- Implemented content security policy headers for each CAPTCHA provider.
