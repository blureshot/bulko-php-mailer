<?php

declare(strict_types=1);

namespace Bulko\Mailer\Tests;

use Bulko\Mailer\Transport\BulkoTransportFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

final class BulkoTransportFactoryTest extends TestCase
{
    private function factory(): BulkoTransportFactory
    {
        return new BulkoTransportFactory();
    }

    public function testSupportsOnlyBulkoSchemes(): void
    {
        $f = $this->factory();
        $this->assertTrue($f->supports(Dsn::fromString('bulko://u:p@default')));
        $this->assertTrue($f->supports(Dsn::fromString('bulko+smtp://u:p@default')));
        $this->assertTrue($f->supports(Dsn::fromString('bulko+smtps://u:p@default')));
        $this->assertFalse($f->supports(Dsn::fromString('smtp://u:p@default')));
        $this->assertFalse($f->supports(Dsn::fromString('sendgrid+smtp://u:p@default')));
    }

    public function testDefaultsToBulkoHostAndStarttlsPort(): void
    {
        $t = $this->factory()->create(Dsn::fromString('bulko+smtp://user:secret@default'));

        $this->assertInstanceOf(EsmtpTransport::class, $t);
        $stream = $t->getStream();
        $this->assertSame('smtp.bulko.io', $stream->getHost());
        $this->assertSame(587, $stream->getPort());
        $this->assertFalse($stream->isTLS(), 'port 587 uses STARTTLS, not implicit TLS');
        $this->assertSame('user', $t->getUsername());
        $this->assertSame('secret', $t->getPassword());
    }

    public function testBareBulkoSchemeIsSameAsSmtp(): void
    {
        $t = $this->factory()->create(Dsn::fromString('bulko://user:secret@default'));
        $this->assertSame('smtp.bulko.io', $t->getStream()->getHost());
        $this->assertSame(587, $t->getStream()->getPort());
    }

    public function testAlternativeStarttlsPort(): void
    {
        $t = $this->factory()->create(Dsn::fromString('bulko+smtp://user:secret@default:2525'));
        $this->assertSame(2525, $t->getStream()->getPort());
        $this->assertFalse($t->getStream()->isTLS());
    }

    public function testSmtpsUsesImplicitTlsOnPort465(): void
    {
        $t = $this->factory()->create(Dsn::fromString('bulko+smtps://user:secret@default'));
        $this->assertSame('smtp.bulko.io', $t->getStream()->getHost());
        $this->assertSame(465, $t->getStream()->getPort());
        $this->assertTrue($t->getStream()->isTLS());
    }

    public function testCustomHostIsUsedAsIs(): void
    {
        $t = $this->factory()->create(Dsn::fromString('bulko+smtp://user:secret@localhost:1025'));
        $this->assertSame('localhost', $t->getStream()->getHost());
        $this->assertSame(1025, $t->getStream()->getPort());
    }

    public function testUrlEncodedCredentialsAreDecoded(): void
    {
        $t = $this->factory()->create(Dsn::fromString('bulko+smtp://us%40er:p%2Fss%3A@default'));
        $this->assertSame('us@er', $t->getUsername());
        $this->assertSame('p/ss:', $t->getPassword());
    }

    public function testRejectsForeignScheme(): void
    {
        $this->expectException(UnsupportedSchemeException::class);
        $this->factory()->create(Dsn::fromString('smtp://user:secret@default'));
    }

    public function testRegistersInSymfonyTransportRegistry(): void
    {
        $transports = new Transport([new BulkoTransportFactory()]);
        $t = $transports->fromString('bulko+smtp://user:secret@default');

        $this->assertInstanceOf(EsmtpTransport::class, $t);
        $this->assertSame('smtp.bulko.io', $t->getStream()->getHost());
    }
}
