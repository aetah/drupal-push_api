<?php

declare(strict_types=1);

namespace Drupal\push_api;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Database\Connection;

/**
 * Stores browser push subscriptions.
 */
final class PushSubscriptionStore {

  public function __construct(
    private readonly Connection $database,
    private readonly TimeInterface $time,
  ) {}

  /**
   * Saves or updates a browser push subscription for a user.
   *
   * @phpstan-param array{
   *   endpoint: string,
   *   keys: array{p256dh: string, auth: string},
   *   expirationTime?: mixed
   * } $subscription
   */
  public function upsert(int $uid, array $subscription, ?string $userAgent = NULL): void {
    $endpoint = $subscription['endpoint'];
    $keys = $subscription['keys'];
    $record = [
      'uid' => $uid,
      'endpoint_hash' => hash('sha256', $endpoint),
      'endpoint' => $endpoint,
      'public_key' => $keys['p256dh'],
      'auth_token' => $keys['auth'],
      'content_encoding' => 'aes128gcm',
      'user_agent' => $userAgent,
      'created' => $this->time->getRequestTime(),
      'changed' => $this->time->getRequestTime(),
    ];

    $existing = $this->database->select('push_api_subscription', 's')
      ->fields('s', ['id'])
      ->condition('endpoint_hash', $record['endpoint_hash'])
      ->execute()
      ?->fetchField();

    if ($existing !== FALSE) {
      unset($record['created']);
      $this->database->update('push_api_subscription')
        ->fields($record)
        ->condition('id', is_numeric($existing) ? (int) $existing : 0)
        ->execute();
      return;
    }

    $this->database->insert('push_api_subscription')
      ->fields($record)
      ->execute();
  }

  /**
   * Removes a subscription for a given endpoint.
   */
  public function deleteByEndpoint(string $endpoint): void {
    $this->database->delete('push_api_subscription')
      ->condition('endpoint_hash', hash('sha256', $endpoint))
      ->execute();
  }

  /**
   * Returns all subscriptions for a user.
   *
   * @phpstan-return list<array{
   *   endpoint: string,
   *   public_key: string,
   *   auth_token: string,
   *   content_encoding: string
   * }>
   */
  public function forUser(int $uid): array {
    $result = $this->database->select('push_api_subscription', 's')
      ->fields('s', ['endpoint', 'public_key', 'auth_token', 'content_encoding'])
      ->condition('uid', $uid)
      ->execute()
      ?->fetchAllAssoc('endpoint') ?? [];

    $subscriptions = [];
    foreach ($result as $row) {
      if (!is_object($row)) {
        continue;
      }
      $endpoint = is_string($row->endpoint ?? NULL) ? $row->endpoint : '';
      $publicKey = is_string($row->public_key ?? NULL) ? $row->public_key : '';
      $authToken = is_string($row->auth_token ?? NULL) ? $row->auth_token : '';
      $contentEncoding = is_string($row->content_encoding ?? NULL) ? $row->content_encoding : 'aes128gcm';
      if ($endpoint !== '' && $publicKey !== '' && $authToken !== '') {
        $subscriptions[] = [
          'endpoint' => $endpoint,
          'public_key' => $publicKey,
          'auth_token' => $authToken,
          'content_encoding' => $contentEncoding,
        ];
      }
    }

    return $subscriptions;
  }

}
