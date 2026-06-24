<?php

declare(strict_types=1);

namespace Drupal\push_api_pwa\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configures Push API browser behavior for the PWA integration.
 */
final class PushApiPwaSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   *
   * @return string[]
   *   Editable config names.
   */
  protected function getEditableConfigNames(): array {
    return ['push_api_pwa.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'push_api_pwa_settings_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form structure.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The active form state.
   *
   * @phpstan-return array<string, mixed>
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('push_api_pwa.settings');

    $form['auto_request_permission'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto-request browser notification permission'),
      '#default_value' => $config->get('auto_request_permission'),
      '#description' => $this->t('If disabled, the browser will only subscribe after permission has already been granted by custom frontend code or prior site interaction.'),
    ];

    /** @var array<string, mixed> $builtForm */
    $builtForm = parent::buildForm($form, $form_state);
    return $builtForm;
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form structure.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The active form state.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->configFactory->getEditable('push_api_pwa.settings')
      ->set('auto_request_permission', (bool) $form_state->getValue('auto_request_permission'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
