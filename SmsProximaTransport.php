<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\Notifier\Bridge\SmsProxima;

use SmsProxima\Exceptions\AuthenticationException;
use SmsProxima\Exceptions\InsufficientCreditsException;
use SmsProxima\Exceptions\InvalidSenderException;
use SmsProxima\Exceptions\MobileBlacklistedException;
use SmsProxima\Exceptions\SmsProximaException;
use SmsProxima\Exceptions\ValidationException;
use SmsProxima\SmsProxima;
use Symfony\Component\Notifier\Exception\TransportException;
use Symfony\Component\Notifier\Exception\UnsupportedMessageTypeException;
use Symfony\Component\Notifier\Message\MessageInterface;
use Symfony\Component\Notifier\Message\SentMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\Transport\AbstractTransport;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @author SMS Proxima <contact@sms-proxima.com>
 */
final class SmsProximaTransport extends AbstractTransport
{
    public function __construct(
        #[\SensitiveParameter] private string $token,
        private string $from,
        ?HttpClientInterface $client = null,
        ?EventDispatcherInterface $dispatcher = null,
    ) {
        parent::__construct($client, $dispatcher);
    }

    public function __toString(): string
    {
        return sprintf('sms-proxima://%s?from=%s', $this->getEndpoint(), urlencode($this->from));
    }

    public function supports(MessageInterface $message): bool
    {
        return $message instanceof SmsMessage;
    }

    protected function doSend(MessageInterface $message): SentMessage
    {
        if (!$message instanceof SmsMessage) {
            throw new UnsupportedMessageTypeException(__CLASS__, SmsMessage::class, $message);
        }

        $from = $message->getFrom() ?: $this->from;

        $options = [];

        if ($message->getOptions() instanceof SmsProximaOptions) {
            $opts = $message->getOptions()->toArray();

            if (isset($opts['sandbox']))        $options['sandbox']        = $opts['sandbox'];
            if (isset($opts['timeToSend']))     $options['timeToSend']     = $opts['timeToSend'];
            if (isset($opts['idempotencyKey'])) $options['idempotencyKey'] = $opts['idempotencyKey'];
            if (isset($opts['stop']))           $options['stop']           = $opts['stop'];
        }

        try {
            $sms    = new SmsProxima($this->token);
            $result = $sms->send($message->getPhone(), $from, $message->getSubject(), $options);
        } catch (AuthenticationException $e) {
            throw new TransportException('SMS Proxima authentication failed: invalid or inactive API token.', null, 0, $e);
        } catch (InsufficientCreditsException $e) {
            throw new TransportException(sprintf(
                'SMS Proxima insufficient credits: %d required, %d available.',
                $e->getRequiredCredits(),
                $e->getAvailableCredits()
            ), null, 0, $e);
        } catch (InvalidSenderException $e) {
            throw new TransportException('SMS Proxima invalid sender: '.$e->getMessage(), null, 0, $e);
        } catch (MobileBlacklistedException $e) {
            throw new TransportException('SMS Proxima recipient blacklisted (STOP received).', null, 0, $e);
        } catch (ValidationException $e) {
            throw new TransportException('SMS Proxima validation error: '.$e->getMessage(), null, 0, $e);
        } catch (SmsProximaException $e) {
            throw new TransportException('SMS Proxima error: '.$e->getMessage(), null, 0, $e);
        }

        $sentMessage = new SentMessage($message, (string) $this);
        $sentMessage->setMessageId($result['ticket'] ?? '');

        return $sentMessage;
    }
}
