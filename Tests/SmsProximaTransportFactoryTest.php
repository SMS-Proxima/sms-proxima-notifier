<?php

namespace Symfony\Component\Notifier\Bridge\SmsProxima\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Notifier\Bridge\SmsProxima\SmsProximaTransport;
use Symfony\Component\Notifier\Bridge\SmsProxima\SmsProximaTransportFactory;
use Symfony\Component\Notifier\Exception\UnsupportedSchemeException;
use Symfony\Component\Notifier\Transport\Dsn;

class SmsProximaTransportFactoryTest extends TestCase
{
    public function testCreateWithValidDsn(): void
    {
        $factory   = new SmsProximaTransportFactory();
        $transport = $factory->create(Dsn::fromString('sms-proxima://my-token@default?from=BOUTIQUE'));

        $this->assertInstanceOf(SmsProximaTransport::class, $transport);
        $this->assertSame('sms-proxima://default?from=BOUTIQUE', (string) $transport);
    }

    public function testCreateThrowsOnUnsupportedScheme(): void
    {
        $this->expectException(UnsupportedSchemeException::class);

        $factory = new SmsProximaTransportFactory();
        $factory->create(Dsn::fromString('other-scheme://token@default'));
    }
}
