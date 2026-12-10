# CaptchaHub

## Description

**CaptchaHub** is a Matomo plugin to add CAPTCHA to the login page.

### Requirements

[Matomo](https://github.com/matomo-org/matomo) 5.0.0-b1 or higher, below Matomo 6, is required. Matomo 6 needs a separate release of the plugin (version 2.x).

## Installation

1. Copy the `CaptchaHub` folder to the `plugins` directory of your Matomo installation or upload zip file from Administration > Plugins > Manage Plugins menu.
2. Activate the plugin from the Matomo plugin management page.
3. Go to the CaptchaHub settings page to configure your CAPTCHA settings.

## Configuration

In the CaptchaHub settings page, you can select your CAPTCHA provider (Google reCAPTCHA or Cloudflare) and enter the required keys.

The captcha is only shown and checked when both the Site Key and the Secret Key are set.

## How it works

- The widget is added to the login form with Matomo's `Template.loginNav` event.
- The hosts of the captcha provider are added to Matomo's own Content-Security-Policy. No `.htaccess` or web server configuration is needed.
- The captcha response is verified with the provider when the login form is submitted. Files of Matomo are never modified.
- A loading indicator is shown until the captcha widget has loaded. If it cannot be loaded within 15 seconds (for example because an extension or a firewall blocks the provider), a message explains it.

## Privacy and external services

The plugin uses the captcha provider that you select. This means:

- The login page loads a script from the provider: `google.com/recaptcha` and `gstatic.com/recaptcha` for Google reCAPTCHA, or `challenges.cloudflare.com` for Cloudflare Turnstile. The provider receives the request of the visitor's browser, including the IP address, and may set cookies or collect data according to its own privacy policy.
- When the login form is submitted, the server sends the captcha response and your Secret Key to the provider to verify it. For Cloudflare Turnstile the visitor's IP address is sent too.
- Nothing is sent to the author of this plugin.

Informing your visitors about this, if your privacy policy requires it, is your responsibility. See the privacy policies of [Google reCAPTCHA](https://policies.google.com/privacy) and [Cloudflare Turnstile](https://www.cloudflare.com/privacypolicy/).

## Troubleshooting

- **"Verification failed" or error 300010 from Cloudflare:** browser extensions that change the user agent, time zone or `navigator` (spoofing extensions, some VPN and privacy extensions) make the Turnstile challenge fail. Test in a clean browser profile.
- **Local development:** Cloudflare Turnstile only accepts the hostnames that are listed for the widget. Use the dummy keys that Cloudflare provides for testing, or add your local hostname to the widget.
- **Locked out of Matomo:** remove `CaptchaHub` from the `Plugins[]` list in `config/config.ini.php` and reload the page.

## Support

For support, please contact us through the [GitHub repository page](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/).
And send direct any feedback to [theveloper.ir@gmail.com](mailto:theveloper.ir@gmail.com)

## Support the project

CaptchaHub is free. If it is useful to you, you can support its development:

- Bitcoin (BTC, Bitcoin network): `bc1q6nyw65mlhgfpsxqwm2e85msywzmxse0jvkkatq`
- Dogecoin (DOGE, Dogecoin network): `DNgh3SQfPqAfGYMQiXkK8Kp9fSBRw3DmUV`

Please send each coin only on its own network. Funds sent on another network are lost.

## License

This plugin is licensed under the GPL V3+ License.

## Contribute

Feel free to create issues and pull requests.
