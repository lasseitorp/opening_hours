<?php

namespace Drupal\opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\Component\Utility\Html;

/**
 * Overview form for date-range schedules (list, edit link, delete).
 */
class ScheduleOpeningHoursOverviewForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'schedule_opening_hours_overview_form';
  }

  /**
   * Returns status label (Active, Upcoming, Past) for a schedule.
   *
   * @param string $start_date
   *   Start date Y-m-d.
   * @param string $end_date
   *   End date Y-m-d.
   *
   * @return string
   *   Translated status.
   */
  protected function getScheduleStatus($start_date, $end_date) {
    $today = date('Y-m-d');
    if ($today >= $start_date && $today <= $end_date) {
      return $this->t('Active');
    }
    if ($today < $start_date) {
      return $this->t('Upcoming');
    }
    return $this->t('Past');
  }

  /**
   * Checks whether a schedule's date range overlaps another schedule.
   *
   * @param object $schedule
   *   Schedule row with id, start_date, end_date.
   * @param object[] $all_schedules
   *   All schedule rows.
   *
   * @return bool
   *   TRUE if this schedule overlaps at least one other.
   */
  protected function scheduleOverlaps($schedule, array $all_schedules) {
    foreach ($all_schedules as $other) {
      if ((int) $other->id === (int) $schedule->id) {
        continue;
      }
      if ($schedule->start_date <= $other->end_date && $schedule->end_date >= $other->start_date) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $database = \Drupal::database();
    $rows = $database->select('opening_hours_schedule', 's')
      ->fields('s', ['id', 'label', 'start_date', 'end_date', 'weight'])
      ->orderBy('s.start_date', 'DESC')
      ->execute()
      ->fetchAll();

    $header = [
      'label' => $this->t('Label'),
      'start_date' => $this->t('Start date'),
      'end_date' => $this->t('End date'),
      'status' => $this->t('Status'),
      'edit' => $this->t('Edit'),
    ];

    $options = [];
    foreach ($rows as $row) {
      $overlaps = $this->scheduleOverlaps($row, $rows);
      $label_raw = $row->label ?: $this->t('—');
      $title_attr = $overlaps ? ' title="' . Html::escape($this->t('This date range overlaps another schedule. When ranges overlap, the schedule with the higher weight is used.')->render()) . '"' : '';
      $start_content = $overlaps
        ? '<span class="schedule-overlap-dates"' . $title_attr . '>' . Html::escape($row->start_date) . '</span>'
        : Html::escape($row->start_date);
      $end_content = $overlaps
        ? '<span class="schedule-overlap-dates"' . $title_attr . '>' . Html::escape($row->end_date) . '</span>'
        : Html::escape($row->end_date);
      $edit_link = Link::fromTextAndUrl($this->t('Edit'), Url::fromRoute('opening_hours.schedule_edit', ['id' => $row->id]));
      $options[$row->id] = [
        'label' => Markup::create(Html::escape($label_raw)),
        'start_date' => Markup::create($start_content),
        'end_date' => Markup::create($end_content),
        'status' => $this->getScheduleStatus($row->start_date, $row->end_date),
        'edit' => Markup::create($edit_link->toString()),
      ];
    }

    $form['table'] = [
      '#type' => 'tableselect',
      '#header' => $header,
      '#options' => $options,
      '#empty' => $this->t('No schedules yet. Add one below.'),
      '#prefix' => '<div class="schedule-overview-table">',
      '#suffix' => '</div>',
      '#attached' => [
        'library' => ['opening_hours/opening_hours_base_styles'],
      ],
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['delete'] = [
      '#type' => 'submit',
      '#value' => $this->t('Delete selected'),
      '#submit' => ['::submitForm'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $selected = $form_state->getValue('table');
    if (!is_array($selected)) {
      return;
    }

    $database = \Drupal::database();
    foreach ($selected as $id => $checked) {
      if ($checked && $id > 0) {
        $database->delete('opening_hours_schedule_day')
          ->condition('schedule_id', $id)
          ->execute();
        $database->delete('opening_hours_schedule')
          ->condition('id', $id)
          ->execute();
      }
    }
    Cache::invalidateTags(['opening_hours_schedule']);
    $this->messenger()->addStatus($this->t('Selected schedules have been deleted.'));
  }

}
