<?php

declare(strict_types=1);

namespace Drupal\push_api\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;

/**
 * Defines a push payload builder plugin.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class PushPayloadBuilder extends Plugin {

  public function __construct(
    public readonly string $id,
  ) {}

}
