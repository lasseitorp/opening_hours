<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Settings form for Opening Hours time range configuration.
 */
final class OpeningHoursSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'opening_hours_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['opening_hours.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('opening_hours.settings');
    $time_range = $config->get('time_range') ?? [];

    $hour_options = array_map(static fn (int $hour): string => sprintf('%02d', $hour), range(0, 24));

    $form['time_range'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Time range'),
      '#description' => $this->t('Configure the range and granularity of the time select lists.'),
      '#tree' => TRUE,
    ];

    $form['time_range']['minimum'] = [
      '#type' => 'select',
      '#title' => $this->t('Minimum'),
      // 24 can only end a range.
      '#options' => array_slice($hour_options, 0, 24, TRUE),
      '#default_value' => $time_range['minimum'] ?? 0,
      '#description' => $this->t('Earliest hour available in the time select lists.'),
    ];

    $form['time_range']['maximum'] = [
      '#type' => 'select',
      '#title' => $this->t('Maximum'),
      '#options' => $hour_options,
      '#default_value' => $time_range['maximum'] ?? 24,
      '#description' => $this->t('Latest hour available in the time select lists. Choose an hour lower than the minimum for a range past midnight, e.g. 10 to 01.'),
    ];

    $form['time_range']['interval'] = [
      '#type' => 'select',
      '#title' => $this->t('Interval'),
      '#options' => [
        15 => $this->t('15 minutes'),
        30 => $this->t('30 minutes'),
        60 => $this->t('60 minutes'),
      ],
      '#default_value' => $time_range['interval'] ?? 15,
      '#description' => $this->t('Time step granularity in minutes.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $min = (int) $form_state->getValue(['time_range', 'minimum']);
    $max = (int) $form_state->getValue(['time_range', 'maximum']);

    // A maximum lower than the minimum runs past midnight, so only an empty
    // range is invalid.
    if ($min === $max) {
      $form_state->setErrorByName('time_range][maximum', $this->t('Maximum must be different from minimum.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('opening_hours.settings')
      ->set('time_range', [
        'minimum' => (int) $form_state->getValue(['time_range', 'minimum']),
        'maximum' => (int) $form_state->getValue(['time_range', 'maximum']),
        'interval' => (int) $form_state->getValue(['time_range', 'interval']),
      ])
      ->save();

    parent::submitForm($form, $form_state);
  }

}
