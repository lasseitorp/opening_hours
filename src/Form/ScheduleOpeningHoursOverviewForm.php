<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * Overview form for date-range schedules (list, edit link, delete).
 */
final class ScheduleOpeningHoursOverviewForm extends FormBase {

  public function __construct(
    protected Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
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
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   Translated status.
   */
  protected function getScheduleStatus(string $start_date, string $end_date): TranslatableMarkup {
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
  protected function scheduleOverlaps(object $schedule, array $all_schedules): bool {
    return array_any(
      $all_schedules,
      static fn (object $other): bool => (int) $other->id !== (int) $schedule->id
        && $schedule->start_date <= $other->end_date
        && $schedule->end_date >= $other->start_date,
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $rows = $this->database->select('opening_hours_schedule', 's')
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
      $label_raw = (string) ($row->label ?: $this->t('—'));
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
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $selected = $form_state->getValue('table');
    if (!is_array($selected)) {
      return;
    }

    $ids = array_keys(array_filter($selected, static fn ($checked, $id): bool => $checked && $id > 0, ARRAY_FILTER_USE_BOTH));
    if ($ids) {
      $this->database->delete('opening_hours_schedule_day')
        ->condition('schedule_id', $ids, 'IN')
        ->execute();
      $this->database->delete('opening_hours_schedule')
        ->condition('id', $ids, 'IN')
        ->execute();
    }
    Cache::invalidateTags(['opening_hours_schedule']);
    $this->messenger()->addStatus($this->t('Selected schedules have been deleted.'));
  }

}
