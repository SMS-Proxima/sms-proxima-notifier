# SMS Proxima Notifier

Provides [SMS Proxima](https://sms-proxima.com) integration for [Symfony Notifier](https://symfony.com/doc/current/notifier.html).

## Installation

```bash
composer require sms-proxima/notifier
```

## DSN Configuration

Add to your `.env`:

```
SMS_PROXIMA_DSN=sms-proxima://TOKEN@default?from=EXPEDITEUR
```

| Parameter    | Description                                      |
|-------------|--------------------------------------------------|
| `TOKEN`     | Your SMS Proxima API token                       |
| `EXPEDITEUR`| Sender name shown on recipient's phone (max 11 chars) |

Then configure the transport in `config/packages/notifier.yaml`:

```yaml
framework:
    notifier:
        texter_transports:
            sms_proxima: '%env(SMS_PROXIMA_DSN)%'
```

## Basic Usage

```php
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\TexterInterface;

class OrderController
{
    public function confirm(TexterInterface $texter): void
    {
        $texter->send(new SmsMessage(
            '+33612345678',
            'Votre commande est confirmée !'
        ));
    }
}
```

## Advanced Options

Use `SmsProximaOptions` for SMS Proxima-specific features:

```php
use Symfony\Component\Notifier\Bridge\SmsProxima\SmsProximaOptions;
use Symfony\Component\Notifier\Message\SmsMessage;

$sms = new SmsMessage('+33612345678', 'Votre message');

$sms->options((new SmsProximaOptions())
    ->sandbox(true)                          // Test mode — no SMS sent, no credits deducted
    ->stop(false)                            // Disable STOP mention (transactional only)
    ->timeToSend('2026-12-25 10:00')         // Schedule for later
    ->idempotencyKey('unique-uuid-here')     // Prevent duplicate sends
);

$texter->send($sms);
```

## Resources

- [SMS Proxima API Documentation](https://sms-proxima.com/api-sms)
- [SMS Proxima Dashboard](https://sms-proxima.com/dashboard)
- [Symfony Notifier Documentation](https://symfony.com/doc/current/notifier.html)
