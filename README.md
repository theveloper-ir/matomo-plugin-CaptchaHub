<div align="center">

<img width="100%" src="https://capsule-render.vercel.app/api?type=waving&height=200&color=0:0D1117,100:1F2937&text=CaptchaHub&fontColor=E5E7EB&fontSize=56&fontAlignY=38&desc=Google%20reCAPTCHA%20%E2%80%A2%20Cloudflare%20Turnstile%20for%20the%20Matomo%20login&descColor=C9A227&descSize=18&descAlignY=60" alt="CaptchaHub banner" />

[![Stars](https://img.shields.io/github/stars/theveloper-ir/matomo-plugin-CaptchaHub?style=for-the-badge&logo=github&logoColor=C9A227&label=Stars&labelColor=111827&color=C9A227)](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/stargazers)
[![Release](https://img.shields.io/github/v/release/theveloper-ir/matomo-plugin-CaptchaHub?style=for-the-badge&logo=github&logoColor=C9A227&labelColor=111827&color=C9A227)](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/releases)
[![Matomo](https://img.shields.io/badge/Matomo-6.x-C9A227?style=for-the-badge&logo=matomo&logoColor=C9A227&labelColor=111827)](https://matomo.org)
[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.1-C9A227?style=for-the-badge&logo=php&logoColor=C9A227&labelColor=111827)](https://www.php.net)
[![License](https://img.shields.io/badge/License-GPL%20v3%2B-C9A227?style=for-the-badge&labelColor=111827)](https://www.gnu.org/licenses/gpl-3.0.html)

### Protect your Matomo login from bots. Set it up in two minutes.

</div>

## Description

**CaptchaHub** adds Google reCAPTCHA or Cloudflare Turnstile to the Matomo login page. It uses only Matomo's official APIs, so it needs no `.htaccess` and no web server changes.

### Features

- **Two providers:** Google reCAPTCHA and Cloudflare Turnstile, selectable in the plugin settings.
- **No core edits:** the widget is added with Matomo's `Template.loginNav` event. No Matomo file is modified.
- **Works on any web server:** Apache, nginx, IIS or anything else. The Content-Security-Policy is extended through Matomo's own API.
- **Server-side verification:** every login is checked with the provider. A missing or invalid captcha is rejected.
- **Errors inside the form:** the user sees a clear message in the login form instead of a generic error page.
- **Loading indicator:** a spinner is shown until the widget is ready. A hint appears if it cannot be loaded.
- **Secure by default:** TLS certificates are verified and requests have timeouts.

### Requirements

[Matomo](https://github.com/matomo-org/matomo) 6.0.0-b1 or higher (below Matomo 7) and PHP 8.1 or higher are required. For Matomo 5, use the 1.x releases from the [`master` branch](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/tree/master).

---

## ⭐ Like this plugin? Give it a star!

CaptchaHub is free and maintained in my spare time. If it protects your Matomo, a star takes five seconds and helps other Matomo users find it.

<div align="center">

[![Star this repo](https://img.shields.io/badge/%E2%AD%90%20Star%20this%20repo-C9A227?style=for-the-badge&labelColor=111827)](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub)
[![Report a bug](https://img.shields.io/badge/Report%20a%20bug-111827?style=for-the-badge&logo=github&logoColor=C9A227)](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/issues)
[![Request a feature](https://img.shields.io/badge/Request%20a%20feature-111827?style=for-the-badge&logo=github&logoColor=C9A227)](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/issues/new)

</div>

You can also rate the plugin on the [Matomo Marketplace](https://plugins.matomo.org/CaptchaHub), share it with a colleague, or [fork it and send a pull request](#-contribute).

---

## 📸 Screenshots

<div align="center">

**The Matomo login with the captcha widget**

<img src="screenshots/01-login-with-captcha.png" alt="Matomo login page with the Google reCAPTCHA widget" width="90%" />

**The same page without CaptchaHub, for comparison**

<img src="screenshots/02-login-before-update.png" alt="Matomo login page without a captcha" width="90%" />

**Settings:** choose the provider and enter the keys

<img src="screenshots/03-settings.png" alt="CaptchaHub settings page" width="90%" />

**Plugin list**

<img src="screenshots/04-plugin-list.png" alt="CaptchaHub in the Matomo plugin list" width="90%" />

</div>

## 🚀 Installation

1. Copy the `CaptchaHub` folder to the `plugins` directory of your Matomo installation, or upload the zip file in **Administration → Plugins → Manage Plugins**.
2. Activate the plugin on the Matomo plugin management page.
3. Open the CaptchaHub settings page and configure your captcha.

## ⚙️ Configuration

In the CaptchaHub settings page, select your captcha provider (Google reCAPTCHA or Cloudflare Turnstile) and enter the keys.

| Setting | Where to get it |
| --- | --- |
| Site Key and Secret Key (Google) | [Google reCAPTCHA admin console](https://www.google.com/recaptcha/admin) |
| Site Key and Secret Key (Cloudflare) | [Cloudflare dashboard → Turnstile](https://dash.cloudflare.com/?to=/:account/turnstile) |

The captcha is only shown and checked when both the Site Key and the Secret Key are set.

## 🔍 How it works

1. The login page is rendered. CaptchaHub adds the widget with the `Template.loginNav` event and the provider's hosts to Matomo's Content-Security-Policy.
2. The visitor solves the captcha. A spinner is shown until the widget is ready. If it cannot be loaded within 15 seconds (for example because an extension or a firewall blocks the provider), a message explains it.
3. When the form is submitted, the `Login.authenticate` event runs. The server verifies the captcha response with the provider before the password is checked.
4. If the check fails, the error is shown inside the login form and the login is rejected.

## 🔒 Privacy and external services

The plugin uses the captcha provider that you select. This means:

- The login page loads a script from the provider: `google.com/recaptcha` and `gstatic.com/recaptcha` for Google reCAPTCHA, or `challenges.cloudflare.com` for Cloudflare Turnstile. The provider receives the request of the visitor's browser, including the IP address, and may set cookies or collect data according to its own privacy policy.
- When the login form is submitted, the server sends the captcha response and your Secret Key to the provider to verify it. For Cloudflare Turnstile the visitor's IP address is sent too.
- Nothing is sent to the author of this plugin.

Informing your visitors about this, if your privacy policy requires it, is your responsibility. See the privacy policies of [Google reCAPTCHA](https://policies.google.com/privacy) and [Cloudflare Turnstile](https://www.cloudflare.com/privacypolicy/).

## 🛠 Troubleshooting

- **"Verification failed" or error 300010 from Cloudflare:** browser extensions that change the user agent, time zone or `navigator` (spoofing extensions, some VPN and privacy extensions) make the Turnstile challenge fail. Test in a clean browser profile.
- **Local development:** Cloudflare Turnstile only accepts the hostnames that are listed for the widget. Use the dummy keys that Cloudflare provides for testing, or add your local hostname to the widget.
- **Locked out of Matomo:** remove `CaptchaHub` from the `Plugins[]` list in `config/config.ini.php` and reload the page.

## 💬 Support

- Open an issue on the [GitHub repository](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub/issues).
- Send feedback to [theveloper.ir@gmail.com](mailto:theveloper.ir@gmail.com).

## ☕ Support the project

CaptchaHub is free. If it is useful to you, you can support its development. Click the copy button at the top right of a box to copy the address.

**Bitcoin (BTC), Bitcoin network**

```text
bc1q6nyw65mlhgfpsxqwm2e85msywzmxse0jvkkatq
```

**Dogecoin (DOGE), Dogecoin network**

```text
DNgh3SQfPqAfGYMQiXkK8Kp9fSBRw3DmUV
```

> ⚠️ Send each coin only on its own network. Funds sent on another network are lost.

Not ready to donate? A ⭐ star is just as welcome.

## 🤝 Contribute

Issues and pull requests are welcome. For bigger changes, please open an issue first so we can discuss the idea.

## 📄 License

This plugin is licensed under the GPL v3+ license.

---

<div align="center">

**Made by [Alireza Salehi](https://github.com/theveloper-ir)** · Backend Developer · [Portfolio](https://cv.alireza-salehi.ir/) · [LinkedIn](https://www.linkedin.com/in/alireza-salehi1997/) · [Email](mailto:theveloper.ir@gmail.com)

If CaptchaHub helped you, please ⭐ [star the repository](https://github.com/theveloper-ir/matomo-plugin-CaptchaHub).

<img width="100%" src="https://capsule-render.vercel.app/api?type=waving&height=100&section=footer&color=0:1F2937,100:0D1117" alt="" />

</div>
