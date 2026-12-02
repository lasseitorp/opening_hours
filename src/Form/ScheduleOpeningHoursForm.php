<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;

/**
 * Form to add or edit a date-range schedule (batch).
 */
final class ScheduleOpeningHoursForm extends FormBase {

  public function __construct(
    protected OpeningHoursService $openingHoursService,
    protected Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'schedule_opening_hours_form';
  }

  /**
   * Loads schedule and day data for editing.
   *
   * @param int|string $id
   *   Schedule id, as a route parameter or form value.
   *
   * @return array
   *   ['schedule' => object, 'days' => [day_index => row, ...]].
   */
  protected function loadSchedule(int|string $id): array {
    $schedule = $this->database->select('opening_hours_schedule', 's')
      ->fields('s', ['id', 'label', 'start_date', 'end_date', 'weight'])
      ->condition('s.id', $id, '=')
      ->execute()
      ->fetchObject();

    if (!$schedule) {
      return ['schedule' => NULL, 'days' => []];
    }

    $day_rows = $this->database->select('opening_hours_schedule_day', 'd')
      ->fields('d', ['day_index', 'opens', 'closes', 'closed'])
      ->condition('d.schedule_id', $id, '=')
      ->execute()
      ->fetchAll();

    $days = [];
    foreach ($day_rows as $row) {
      $days[$row->day_index] = $row;
    }
    return ['schedule' => $schedule, 'days' => $days];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $id = $this->getRouteMatch()->getParameter('id');
    $is_edit = $id !== NULL;
    $schedule_data = $is_edit ? $this->loadSchedule($id) : ['schedule' => NULL, 'days' => []];

    $openhours_intervals = $this->openingHoursService->openingHoursTimeList();

    $form['#prefix'] = '<div id="schedule-opening-hours">';
    $form['#suffix'] = '</div>';
    $form['#tree'] = TRUE;

    if ($is_edit) {
      $form['schedule_id'] = [
        '#type' => 'value',
        '#value' => $id,
      ];
    }

    $form['schedule'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Schedule details'),
      '#description' => $this->t('Define the date range for this schedule. Exceptional dates within this range will still override these hours.'),
    ];

    $default_label = $schedule_data['schedule']->label ?? '';
    $default_start = $schedule_data['schedule']->start_date ?? date('Y-m-d');
    $default_end = $schedule_data['schedule']->end_date ?? date('Y-m-d');

    $form['schedule']['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#description' => $this->t('e.g. Easter'),
      '#default_value' => $default_label,
      '#required' => TRUE,
    ];

    $form['schedule']['start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Start date'),
      '#date_date_format' => 'Y-m-d',
      '#default_value' => $default_start,
      '#required' => TRUE,
    ];

    $form['schedule']['end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('End date'),
      '#date_date_format' => 'Y-m-d',
      '#default_value' => $default_end,
      '#required' => TRUE,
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

    $form['settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Opening hours for this schedule'),
      '#description' => $this->t('Set the weekly opening hours that apply during the date range above.'),
    ];

    for ($day_idx = 0; $day_idx < 7; $day_idx++) {
      $day_row = $schedule_data['days'][$day_idx] ?? NULL;
      $day_values = $form_state->getValue(['settings', 'day' . $day_idx]);
      $default_opens = $day_values['day-' . $day_idx . '-opens'] ?? ($day_row ? $day_row->opens : '09:00');
      $default_closes = $day_values['day-' . $day_idx . '-closes'] ?? ($day_row ? $day_row->closes : '17:00');
      $default_closed = isset($day_values['day-' . $day_idx . '-closed']) ? (bool) $day_values['day-' . $day_idx . '-closed'] : ($day_row ? (bool) $day_row->closed : FALSE);

      $form['settings']['day' . $day_idx] = [
        '#type' => 'fieldset',
        '#title' => $days[$day_idx],
        '#attributes' => ['class' => ['container-inline']],
        '#prefix' => '<div id="schedule-day-' . $day_idx . '">',
        '#suffix' => '</div>',
      ];

      $form['settings']['day' . $day_idx]['day-' . $day_idx . '-opens'] = [
        '#type' => 'select',
        '#title' => $this->t('Opens'),
        '#options' => $openhours_intervals,
        '#default_value' => $default_opens,
      ];

      $form['settings']['day' . $day_idx]['day-' . $day_idx . '-closes'] = [
        '#type' => 'select',
        '#title' => $this->t('Closes'),
        '#options' => $openhours_intervals,
        '#default_value' => $default_closes,
      ];

      $form['settings']['day' . $day_idx]['day-' . $day_idx . '-closed'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Closed'),
        '#default_value' => $default_closed,
      ];
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['copy_default'] = [
      '#type' => 'submit',
      '#value' => $this->t('Copy from default hours'),
      '#submit' => ['::copyFromDefaultSubmit'],
      '#limit_validation_errors' => [],
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $is_edit ? $this->t('Save schedule') : $this->t('Add schedule'),
    ];

    return $form;
  }

  /**
   * Submit handler for "Copy from default hours".
   */
  public function copyFromDefaultSubmit(array &$form, FormStateInterface $form_state): void {
    $settings = $this->configFactory()->get('opening_hours.settings')->get('settings') ?? [];
    for ($day_idx = 0; $day_idx < 7; $day_idx++) {
      $day_settings = $settings['day' . $day_idx] ?? [];
      $form_state->setValue(
        ['settings', 'day' . $day_idx],
        [
          'day-' . $day_idx . '-opens' => $day_settings['day-' . $day_idx . '-opens'] ?? '09:00',
          'day-' . $day_idx . '-closes' => $day_settings['day-' . $day_idx . '-closes'] ?? '17:00',
          'day-' . $day_idx . '-closed' => $day_settings['day-' . $day_idx . '-closed'] ?? FALSE,
        ]
      );
    }
    $form_state->setRebuild(TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $start = $form_state->getValue(['schedule', 'start_date']);
    $end = $form_state->getValue(['schedule', 'end_date']);
    if ($start && $end && $end < $start) {
      $form_state->setErrorByName('schedule][end_date', $this->t('End date must be on or after start date.'));
      return;
    }

    // Warn when the range overlaps another schedule (higher weight wins at runtime).
    $id = $form_state->getValue('schedule_id');
    $query = $this->database->select('opening_hours_schedule', 's')
      ->fields('s', ['id', 'label', 'start_date', 'end_date'])
      ->condition('s.start_date', $end, '<=')
      ->condition('s.end_date', $start, '>=');
    if ($id !== NULL) {
      $query->condition('s.id', $id, '<>');
    }
    $overlaps = $query->execute()->fetchAll();
    if ($overlaps) {
      $this->messenger()->addWarning($this->t('This date range overlaps with another schedule. When ranges overlap, the schedule with the higher weight is used.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $schedule_values = $form_state->getValue('schedule');
    $settings_values = $form_state->getValue('settings');

    $id = $form_state->getValue('schedule_id');
    $is_edit = $id !== NULL;

    if ($is_edit) {
      $this->database->update('opening_hours_schedule')
        ->fields([
          'label' => $schedule_values['label'] ?? '',
          'start_date' => $schedule_values['start_date'],
          'end_date' => $schedule_values['end_date'],
        ])
        ->condition('id', $id)
        ->execute();

      $this->database->delete('opening_hours_schedule_day')
        ->condition('schedule_id', $id)
        ->execute();
    }
    else {
      $this->database->insert('opening_hours_schedule')
        ->fields([
          'label' => $schedule_values['label'] ?? '',
          'start_date' => $schedule_values['start_date'],
          'end_date' => $schedule_values['end_date'],
          'weight' => 0,
        ])
        ->execute();
      $id = (int) $this->database->lastInsertId();
    }

    for ($day_idx = 0; $day_idx < 7; $day_idx++) {
      $day = $settings_values['day' . $day_idx] ?? [];
      $closed = !empty($day['day-' . $day_idx . '-closed']) ? 1 : 0;
      $this->database->insert('opening_hours_schedule_day')
        ->fields([
          'schedule_id' => $id,
          'day_index' => $day_idx,
          'opens' => $day['day-' . $day_idx . '-opens'] ?? '09:00',
          'closes' => $day['day-' . $day_idx . '-closes'] ?? '17:00',
          'closed' => $closed,
        ])
        ->execute();
    }

    Cache::invalidateTags(['opening_hours_schedule']);

    $this->messenger()->addStatus($is_edit ? $this->t('Schedule has been updated.') : $this->t('Schedule has been added.'));
    $form_state->setRedirect('opening_hours.schedules');
  }

}
