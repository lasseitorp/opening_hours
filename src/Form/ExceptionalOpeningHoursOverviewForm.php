<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

/**
 * Exceptional opening hours overview form.
 */
final class ExceptionalOpeningHoursOverviewForm extends FormBase {

  public function __construct(
    protected Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'exceptional_opening_hours_overview_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $rows = $this->database->select('opening_hours_exceptional', 'e')
      ->fields('e', ['id', 'date', 'opens', 'closes', 'closed', 'alias', 'note'])
      ->condition('e.date', date('Y-m-d'), '>=')
      ->orderBy('e.date', 'ASC')
      ->execute()
      ->fetchAll();

    $closed_label = $this->t('Closed', [], ['context' => 'Opening hours']);

    $options = [];
    foreach ($rows as $row) {
      $closed = $row->closed == 1;
      $options[$row->id] = [
        'date' => $row->date,
        'opens' => $closed ? '-' : $row->opens,
        'closes' => $closed ? '-' : $row->closes,
        'closed' => $closed ? $closed_label : '-',
        // Tableselect leaves out the cell of a NULL value, which shifts the row.
        'alias' => $row->alias ?? '',
        'note' => $row->note ?? '',
        'operations' => [
          'data' => [
            '#type' => 'operations',
            '#links' => [
              'edit' => [
                'title' => $this->t('Edit'),
                'url' => Url::fromRoute('opening_hours.exceptional_edit', ['id' => $row->id]),
              ],
              'delete' => [
                'title' => $this->t('Delete'),
                'url' => Url::fromRoute('opening_hours.exceptional_delete', ['id' => $row->id]),
                'attributes' => [
                  'class' => ['use-ajax'],
                  'data-dialog-type' => 'modal',
                  'data-dialog-options' => Json::encode(['width' => 880]),
                ],
              ],
            ],
          ],
        ],
      ];
    }

    $form['table'] = [
      '#type' => 'tableselect',
      '#header' => [
        'date' => $this->t('Date'),
        'alias' => $this->t('Alias'),
        'opens' => $this->t('Opens'),
        'closes' => $this->t('Closes'),
        'closed' => $closed_label,
        'note' => $this->t('Note'),
        'operations' => $this->t('Operations'),
      ],
      '#options' => $options,
      '#empty' => $this->t('No future exceptional dates found'),
      '#attached' => ['library' => ['core/drupal.dialog.ajax']],
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Delete'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $table = $form_state->getValue('table');
    if (!is_array($table)) {
      return;
    }
    $ids = array_filter($table, static fn ($id): bool => $id > 0);
    if ($ids) {
      $this->database->delete('opening_hours_exceptional')
        ->condition('id', $ids, 'IN')
        ->execute();
    }
    Cache::invalidateTags(['opening_hours_exceptional']);
  }

}
