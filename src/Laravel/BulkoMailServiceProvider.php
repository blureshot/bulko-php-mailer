<?php

declare(strict_types=1);

namespace Bulko\Mailer\Laravel;

use Bulko\Mailer\Transport\BulkoTransportFactory;
use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Registers the "bulko" mail driver. In config/mail.php:
 *
 *   'mailers' => [
 *       'bulko' => [
 *           'transport' => 'bulko',
 *           'username'  => env('BULKO_SMTP_USERNAME'),
 *           'password'  => env('BULKO_SMTP_PASSWORD'),
 *           // 'port'   => 587,   // 587 (STARTTLS, default), 2525 (STARTTLS) or 465 (implicit TLS)
 *       ],
 *   ],
 */
class BulkoMailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->callAfterResolving(MailManager::class, function (MailManager $manager): void {
            $manager->extend('bulko', fn (array $config): TransportInterface => self::makeTransport($config));
        });
    }

    /**
     * @param array<string, mixed> $config a mailer entry from config/mail.php
     */
    public static function makeTransport(array $config): TransportInterface
    {
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');
        if ('' === $username || '' === $password) {
            throw new InvalidArgumentException('The "bulko" mailer needs "username" and "password" (your Bulko SMTP credentials).');
        }

        $port = isset($config['port']) ? (int) $config['port'] : null;
        $scheme = 465 === $port ? 'bulko+smtps' : 'bulko+smtp';

        return (new BulkoTransportFactory())->create(new Dsn(
            $scheme,
            (string) ($config['host'] ?? 'default'),
            $username,
            $password,
            $port,
        ));
    }
}
