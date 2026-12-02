<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;

/**
 * Regular Opening Hours Form.
 */
final class RegularOpeningHoursForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config_manager,
    protected OpeningHoursService $openingHoursService,
  ) {
    parent::__construct($config_factory, $typed_config_manager);
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'regular_opening_hours_form';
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
    $settings = $this->configFactory()->get('opening_hours.settings')->get('settings') ?? [];
    $openhours_intervals = $this->openingHoursService->openingHoursTimeList();

    $form['#prefix'] = '<div id="regular-opening-hours">';
    $form['#suffix'] = '</div>';
    $form['#tree'] = TRUE;

    $form['settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Regular open hours'),
      '#description' => $this->t('Enter the regular open hours'),
    ];

    $days = [
      $this->t('Monday'),
      $this->t('Tuesday'),
      $this->t('Wednesday'),
      $this->t('Thursday'),
      $this->t('Friday'),
      $this->t('Saturday'),
      $this->t('Sunday'),
    ];

    foreach ($days as $day_idx => $day_label) {
      $day_key = 'day' . $day_idx;
      $prefix = 'day-' . $day_idx;
      $day_settings = $settings[$day_key] ?? [];

      // The submitted value wins over the saved one during Ajax rebuilds.
      $closed_parents = ['settings', $day_key, $prefix . '-closed'];
      $closed = $form_state->hasValue($closed_parents)
        ? $form_state->getValue($closed_parents) == TRUE
        : (bool) ($day_settings[$prefix . '-closed'] ?? FALSE);

      $form['settings'][$day_key] = [
        '#type' => 'fieldset',
        '#title' => $day_label,
        '#attributes' => [
          'class' => ['container-inline'],
        ],
        '#prefix' => '<div id="week-day-' . $day_idx . '">',
        '#suffix' => '</div>',
      ];

      $form['settings'][$day_key][$prefix . '-opens'] = [
        '#type' => 'select',
        '#title' => $this->t('Opens'),
        '#options' => $openhours_intervals,
        '#default_value' => $day_settings[$prefix . '-opens'] ?? '11:00',
        '#disabled' => $closed,
      ];

      $form['settings'][$day_key][$prefix . '-closes'] = [
        '#type' => 'select',
        '#title' => $this->t('Closes'),
        '#options' => $openhours_intervals,
        '#default_value' => $day_settings[$prefix . '-closes'] ?? '23:00',
        '#disabled' => $closed,
      ];

      $form['settings'][$day_key][$prefix . '-closed'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Closed'),
        '#default_value' => $day_settings[$prefix . '-closed'] ?? FALSE,
        '#ajax' => [
          'event' => 'change',
          'callback' => '::ajaxCallback',
          'wrapper' => 'week-day-' . $day_idx,
        ],
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('opening_hours.settings')
      ->set('settings', $form_state->getValue('settings'))
      ->save();
    parent::submitForm($form, $form_state);
  }

  /**
   * Ajax callback: replaces the form when a "Closed" checkbox changes.
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state): AjaxResponse {
    return new AjaxResponse()
      ->addCommand(new ReplaceCommand('#regular-opening-hours', $form));
  }

}
