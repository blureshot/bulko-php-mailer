<?php

declare(strict_types=1);

namespace Bulko\Mailer\Tests;

use Bulko\Mailer\Laravel\BulkoMailServiceProvider;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

final class LaravelProviderTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [BulkoMailServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('mail.default', 'bulko');
        $app['config']->set('mail.mailers.bulko', [
            'transport' => 'bulko',
            'username' => 'user',
            'password' => 'secret',
        ]);
        $app['config']->set('mail.mailers.bulko_tls', [
            'transport' => 'bulko',
            'username' => 'user',
            'password' => 'secret',
            'port' => 465,
        ]);
        $app['config']->set('mail.mailers.bulko_broken', [
            'transport' => 'bulko',
        ]);
    }

    public function testBulkoDriverBuildsStarttlsTransport(): void
    {
        $t = Mail::mailer('bulko')->getSymfonyTransport();

        $this->assertInstanceOf(EsmtpTransport::class, $t);
        $this->assertSame('smtp.bulko.io', $t->getStream()->getHost());
        $this->assertSame(587, $t->getStream()->getPort());
        $this->assertFalse($t->getStream()->isTLS());
        $this->assertSame('user', $t->getUsername());
        $this->assertSame('secret', $t->getPassword());
    }

    public function testPort465UsesImplicitTls(): void
    {
        $t = Mail::mailer('bulko_tls')->getSymfonyTransport();

        $this->assertSame(465, $t->getStream()->getPort());
        $this->assertTrue($t->getStream()->isTLS());
    }

    public function testMissingCredentialsFailLoudly(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Mail::mailer('bulko_broken');
    }
}
