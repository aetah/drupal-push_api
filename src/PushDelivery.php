<?php

declare(strict_types=1);

namespace Drupal\push_api;

use Drupal\Core\Config\ConfigFactoryInterface;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\LoggerInterface;

/**
 * Sends Web Push notifications to stored subscriptions.
 */
final class PushDelivery {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly PushSubscriptionStore $subscriptionStore,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Sends a payload to all subscriptions of a Drupal user.
   *
   * @param int $uid
   *   The Drupal user ID.
   * @param array<string, mixed> $payload
   *   The notification payload.
   * @param array<string, mixed> $options
   *   Delivery options.
   */
  public function sendToUser(int $uid, array $payload, array $options = []): void {
    $config = $this->configFactory->get('push_api.settings');
    if (!$config->get('enabled')) {
      return;
    }

    $subject = $this->stringConfig($config->get('vapid_subject'));
    $publicKey = $this->stringConfig($config->get('vapid_public_key'));
    $privateKey = $this->stringConfig($config->get('vapid_private_key'));
    if ($subject === '' || $publicKey === '' || $privateKey === '') {
      return;
    }

    $subscriptions = $this->subscriptionStore->forUser($uid);
    if ($subscriptions === []) {
      return;
    }

    $auth = [
      'VAPID' => [
        'subject' => $subject,
        'publicKey' => $publicKey,
        'privateKey' => $privateKey,
      ],
    ];
    $webPush = new WebPush($auth, [
      'TTL' => is_numeric($options['ttl'] ?? NULL) ? (int) $options['ttl'] : 300,
      'urgency' => is_string($options['urgency'] ?? NULL) && $options['urgency'] !== '' ? $options['urgency'] : 'normal',
      'topic' => is_string($options['topic'] ?? NULL) ? $options['topic'] : NULL,
    ]);
    $encodedPayload = json_encode($payload, JSON_THROW_ON_ERROR);

    foreach ($subscriptions as $subscription) {
      $webPush->queueNotification(Subscription::create([
        'endpoint' => $subscription['endpoint'],
        'publicKey' => $subscription['public_key'],
        'authToken' => $subscription['auth_token'],
        'contentEncoding' => $subscription['content_encoding'],
      ]), $encodedPayload);
    }

    foreach ($webPush->flush() as $report) {
      if (!$report instanceof MessageSentReport) {
        continue;
      }
      if ($report->isSubscriptionExpired()) {
        $this->subscriptionStore->deleteByEndpoint($report->getEndpoint());
      }
      elseif (!$report->isSuccess()) {
        $this->logger->warning('Push delivery failed for endpoint {endpoint}: {reason}', [
          'endpoint' => $report->getEndpoint(),
          'reason' => $report->getReason(),
        ]);
      }
    }
  }

  /**
   * Normalizes a scalar config value to string.
   */
  private function stringConfig(mixed $value): string {
    return is_scalar($value) ? trim((string) $value) : '';
  }

}
