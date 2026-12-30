# symfony-scraper-check

An **"Are you human?" page for the visitors of your Symfony site who look like scrapers and AI crawlers**, and only for them.

Most people never see it. A visitor who does ticks a box once and isn't asked again for 12 hours. **No address is ever blocked**:
everybody gets the check instead, so a real person behind a VPN can go on.

## Set it up

Symfony 6.4 or newer, PHP 8.1 or newer.

```
composer require jdoder260/symfony-scraper-check
```

1. Make two free keys for your site at [Cloudflare Turnstile](https://www.cloudflare.com/products/turnstile/) (or hCaptcha, or reCAPTCHA v2).
   Your site doesn't have to be behind Cloudflare.
2. If Symfony Flex didn't do it, add the bundle to `config/bundles.php`:

```php
ScraperCheck\Symfony\ScraperCheckBundle::class => ['all' => true],
```

3. Your settings, in `config/packages/scraper_check.yaml`:

```yaml
scraper_check:
    site_key: '%env(SCRAPER_CHECK_SITE_KEY)%'
    secret_key: '%env(SCRAPER_CHECK_SECRET_KEY)%'
    exempt_paths: ['/api/', '/webhooks/']      # what programs are meant to use
    contact: help@example.com                  # for who can't do the check
```

4. Download the address lists, now and every week (cron). It takes about half a minute:

```
php bin/console scraper-check update-lists
```

They are kept in `var/scraper-check/`. If your deploys empty `var/`, set `lists_file` to a place that stays. Until there are keys and lists, nobody is asked
anything. To see who would be asked first, set `only_watch: true`.

## Who is asked

Programs that say they are scrapers, addresses of known scrapers, rented servers, VPNs and Tor, browsers that don't send what a real one always
sends, whoever asks for hidden files like `/.env`, and anybody who opens more than 60 different pages in a minute.

**Never asked:** people who are signed in, whoever passed, the real crawlers of Google, Bing, Apple and DuckDuckGo,
uptime monitors, your own server, and anything but opening a page. When something breaks (the store, the lists, the provider), the visitor gets through.

## In Symfony

* **Signed in:** whoever your firewall knows is never asked. Other rules: `signed_in: App\Security\Visitors`, the name of a service that can be called, and gets the
  request. `on_asked`, `on_passed`, `template`, `store` and `log` are names of services too.
* **A route that is for programs:** `defaults: ['_scraper_check' => false]`, or put its beginning in `exempt_paths`.
* **Behind a proxy:** Symfony's [trusted proxies](https://symfony.com/doc/current/deployment/proxies.html) are used, if you have set them. Otherwise set
  `address_header`, like `X-Real-IP`.
* **Several servers:** `store` is a service of the class `ScraperCheck\RedisStore`, which counts for all of them together.
* **Content-Security-Policy:** the check's box is let in on the check page, and only there, whoever writes your policy.
* **Symfony's own HTTP cache**, or one in front, answers for the pages it kept, and those never reach the check.

```
php bin/console scraper-check explain 203.0.113.9       would this address be asked, and why?
php bin/console scraper-check report                    who was asked, day by day
php bin/console scraper-check kept-about 203.0.113.9    what is kept about somebody, --delete takes it away
```

## Settings and the rest

[Every setting](https://github.com/JDODER260/scraper-check-php#settings) is explained at scraper-check, which holds all the rules.

* Your server sends nothing about your visitors to anybody. Only who is asked meets the provider, who then sees their address and browser.
  [Words for your privacy policy](https://jdoder260.github.io/django-scraper-check/legal/).
* **Not in this version**, but in [the one for Django](https://github.com/JDODER260/django-scraper-check): learning from your own visits, and admin pages.
* A scraper that runs a real browser on a home connection and reads slowly gets in. This makes copying a whole site slow and dear, not impossible.

## Use at your own risk

This comes as it is, with no warranty. You are responsible for your own site and for keeping to the laws that apply to it. As far as the law allows, the
authors aren't liable for anything that comes from using it. [The whole notice](https://github.com/JDODER260/symfony-scraper-check/blob/main/DISCLAIMER.md).

[MIT](https://github.com/JDODER260/symfony-scraper-check/blob/main/LICENSE). This project has nothing to do with Cloudflare, hCaptcha, Google or any other company named here.
