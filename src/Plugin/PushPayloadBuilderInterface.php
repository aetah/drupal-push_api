<?php

declare(strict_types=1);

namespace Drupal\push_api\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;

/**
 * Builds normalized push notification payloads.
 */
interface PushPayloadBuilderInterface extends PluginInspectionInterface {

  /**
   * Builds a push payload.
   *
   * @param array<string, mixed> $context
   *   Source context for the notification.
   *
   * @return array<string, mixed>
   *   The normalized push payload.
   */
  public function build(array $context): array;

}
