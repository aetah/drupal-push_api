<?php

declare(strict_types=1);

namespace Drupal\push_api\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;

/**
 * Manages push payload builder plugins.
 */
final class PushPayloadBuilderManager extends DefaultPluginManager {

  /**
   * Constructs a new push payload builder manager.
   *
   * @param \Traversable<string, string> $namespaces
   *   The PSR-4 namespace map.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cacheBackend
   *   The cache backend used for plugin discovery.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cacheBackend,
    ModuleHandlerInterface $moduleHandler,
  ) {
    parent::__construct('Plugin/PushPayloadBuilder', $namespaces, $moduleHandler, PushPayloadBuilderInterface::class, 'Drupal\\push_api\\Attribute\\PushPayloadBuilder');
    $this->alterInfo('push_api_payload_builder_info');
    $this->setCacheBackend($cacheBackend, 'push_api_payload_builder_plugins');
  }

}
