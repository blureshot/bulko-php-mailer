# bulko/bulko-mailer

[![tests](https://github.com/blureshot/bulko-php-mailer/actions/workflows/ci.yml/badge.svg)](https://github.com/blureshot/bulko-php-mailer/actions/workflows/ci.yml)

Symfony Mailer transport and Laravel mail driver for the [Bulko SMTP relay](https://bulko.io/?utm_source=packagist&utm_medium=registry&utm_campaign=php_mailer) (`smtp.bulko.io`).

It does not implement a new protocol and holds no secrets. It is a DSN factory: `bulko+smtp://USERNAME:PASSWORD@default` becomes a regular Symfony `EsmtpTransport` to `smtp.bulko.io:587` with STARTTLS and your Bulko SMTP credentials (SMTP access in your Bulko account). Port 465 (implicit TLS) and 2525 (STARTTLS) work too.

You need a Bulko account, SMTP credentials and a sending domain verified in the account. Bulko only accepts mail whose From address is on a verified domain.

```bash
composer require bulko/bulko-mailer
```

Requires PHP 8.1+ and `symfony/mailer` 6.4, 7.x or 8.x.

## Laravel (10, 11, 12)

The service provider is auto-discovered and registers a `bulko` mail driver. In `config/mail.php`:

```php
'mailers' => [
    'bulko' => [
        'transport' => 'bulko',
        'username'  => env('BULKO_SMTP_USERNAME'),
        'password'  => env('BULKO_SMTP_PASSWORD'),
        // 'port'   => 587,  // 587 (default, STARTTLS), 2525 (STARTTLS) or 465 (implicit TLS)
    ],
],
```

`.env`:

```
MAIL_MAILER=bulko
BULKO_SMTP_USERNAME=your-smtp-username
BULKO_SMTP_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=hello@your-verified-domain.com
```

Then use `Mail::to(...)->send(...)` as usual. A missing username or password raises an `InvalidArgumentException` instead of failing at send time.

## Symfony

Register the factory as a transport factory (`config/services.yaml`):

```yaml
services:
    Bulko\Mailer\Transport\BulkoTransportFactory:
        tags: ['mailer.transport_factory']
```

and set the DSN in `.env` (URL-encode special characters in the password):

```
MAILER_DSN=bulko+smtp://USERNAME:PASSWORD@default
```

| DSN | Result |
|---|---|
| `bulko+smtp://U:P@default` or `bulko://U:P@default` | `smtp.bulko.io:587`, STARTTLS |
| `bulko+smtp://U:P@default:2525` | `smtp.bulko.io:2525`, STARTTLS |
| `bulko+smtps://U:P@default` | `smtp.bulko.io:465`, implicit TLS |

`default` stands for `smtp.bulko.io`; any other host is used as written (handy for tests).

## Plain PHP

```php
use Bulko\Mailer\Transport\BulkoTransportFactory;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

$transport = (new Transport([new BulkoTransportFactory()]))
    ->fromString('bulko+smtp://USERNAME:PASSWORD@default');

(new Mailer($transport))->send(
    (new Email())->from('hello@your-verified-domain.com')->to('you@example.com')->subject('Hi')->text('Sent through Bulko')
);
```

## Tests

`composer install && vendor/bin/phpunit` runs the unit tests (DSN parsing, ports, TLS mode, Laravel driver). They do not connect to any server. CI runs them on PHP 8.2 to 8.5.

## Links

Bulko: <https://bulko.io/?utm_source=packagist&utm_medium=registry&utm_campaign=php_mailer>. Other tools: [Python](https://pypi.org/project/bulko/), [WordPress plugin](https://github.com/blureshot/bulko-wordpress-smtp), [local SMTP relay for printers](https://github.com/blureshot/bulko-smtp-relay). This package is independent of Symfony and Laravel; the names are used only to describe compatibility.

MIT licensed.
