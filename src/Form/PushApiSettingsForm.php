<?php

declare(strict_types=1);

namespace Drupal\push_api\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Minishlink\WebPush\VAPID;

/**
 * Configures Push API.
 */
final class PushApiSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   *
   * @return string[]
   *   Editable config names.
   */
  protected function getEditableConfigNames(): array {
    return ['push_api.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'push_api_settings_form';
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
    $config = $this->config('push_api.settings');

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Push API delivery'),
      '#default_value' => $config->get('enabled'),
    ];
    $form['vapid_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('VAPID subject'),
      '#default_value' => $config->get('vapid_subject'),
      '#description' => $this->t('Use a mailto: address or HTTPS URL.'),
      '#required' => TRUE,
    ];
    $form['vapid_public_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('VAPID public key'),
      '#default_value' => $config->get('vapid_public_key'),
      '#maxlength' => 255,
    ];
    $form['vapid_private_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('VAPID private key'),
      '#default_value' => $config->get('vapid_private_key'),
      '#maxlength' => 255,
    ];
    $form['regenerate_keys'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Generate a fresh VAPID key pair on save'),
      '#default_value' => FALSE,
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
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $subjectValue = $form_state->getValue('vapid_subject');
    $subject = is_scalar($subjectValue) ? trim((string) $subjectValue) : '';
    if ($subject !== '' && !str_starts_with($subject, 'mailto:') && !preg_match('@^https://@', $subject)) {
      $form_state->setErrorByName('vapid_subject', $this->t('The VAPID subject must be a mailto: address or HTTPS URL.'));
    }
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
    $publicValue = $form_state->getValue('vapid_public_key');
    $privateValue = $form_state->getValue('vapid_private_key');
    $publicKey = is_scalar($publicValue) ? trim((string) $publicValue) : '';
    $privateKey = is_scalar($privateValue) ? trim((string) $privateValue) : '';

    if ((bool) $form_state->getValue('regenerate_keys') || $publicKey === '' || $privateKey === '') {
      $keys = VAPID::createVapidKeys();
      $publicKey = $keys['publicKey'];
      $privateKey = $keys['privateKey'];
    }

    $subjectValue = $form_state->getValue('vapid_subject');
    $this->configFactory->getEditable('push_api.settings')
      ->set('enabled', (bool) $form_state->getValue('enabled'))
      ->set('vapid_subject', is_scalar($subjectValue) ? trim((string) $subjectValue) : '')
      ->set('vapid_public_key', $publicKey)
      ->set('vapid_private_key', $privateKey)
      ->save();

    parent::submitForm($form, $form_state);
  }

}
