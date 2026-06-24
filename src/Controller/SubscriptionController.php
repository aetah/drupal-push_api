<?php

declare(strict_types=1);

namespace Drupal\push_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\push_api\PushSubscriptionStore;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Stores and removes browser push subscriptions for the current user.
 */
final class SubscriptionController extends ControllerBase {

  public function __construct(
    private readonly PushSubscriptionStore $subscriptionStore,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('push_api.subscription_store'),
    );
  }

  /**
   * Saves the current browser push subscription.
   */
  public function upsert(Request $request): JsonResponse {
    $payload = json_decode($request->getContent(), TRUE);
    if (!is_array($payload)) {
      return new JsonResponse(['message' => 'Invalid JSON payload.'], 400);
    }

    $endpoint = is_scalar($payload['endpoint'] ?? NULL) ? trim((string) $payload['endpoint']) : '';
    $keys = is_array($payload['keys'] ?? NULL) ? $payload['keys'] : NULL;
    $p256dh = is_scalar($keys['p256dh'] ?? NULL) ? trim((string) $keys['p256dh']) : '';
    $auth = is_scalar($keys['auth'] ?? NULL) ? trim((string) $keys['auth']) : '';
    if ($endpoint === '' || $p256dh === '' || $auth === '') {
      return new JsonResponse(['message' => 'Incomplete subscription payload.'], 400);
    }

    $this->subscriptionStore->upsert((int) $this->currentUser()->id(), [
      'endpoint' => $endpoint,
      'keys' => [
        'p256dh' => $p256dh,
        'auth' => $auth,
      ],
    ], $request->headers->get('User-Agent'));

    return new JsonResponse(['status' => 'ok']);
  }

  /**
   * Deletes a stored browser push subscription.
   */
  public function delete(Request $request): JsonResponse {
    $payload = json_decode($request->getContent(), TRUE);
    $endpoint = is_array($payload) && is_scalar($payload['endpoint'] ?? NULL) ? trim((string) $payload['endpoint']) : '';
    if ($endpoint === '') {
      return new JsonResponse(['message' => 'Missing endpoint.'], 400);
    }

    $this->subscriptionStore->deleteByEndpoint($endpoint);
    return new JsonResponse(['status' => 'ok']);
  }

}
