<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Form to add or edit an exceptional date.
 */
final class ExceptionalOpeningHoursForm extends FormBase {

  public function __construct(
    protected OpeningHoursService $openingHoursService,
    protected DateFormatterInterface $dateFormatter,
    protected Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'exceptional_opening_hours_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param string|null $id
   *   ID of the exceptional date to edit, or NULL to add one.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?string $id = NULL): array {
    $row = NULL;
    if ($id !== NULL) {
      $row = $this->database->select('opening_hours_exceptional', 'e')
        ->fields('e', ['date', 'opens', 'closes', 'closed', 'alias', 'note'])
        ->condition('e.id', $id)
        ->execute()
        ->fetchObject() ?: throw new NotFoundHttpException();
    }

    $openhours_intervals = $this->openingHoursService->openingHoursTimeList();
    if ($row) {
      // Keep the stored times selectable when the time range or the interval has
      // changed since, or saving would replace them with the first option.
      $openhours_intervals += [$row->opens => $row->opens, $row->closes => $row->closes];
    }

    $form['id'] = [
      '#type' => 'value',
      '#value' => $id,
    ];

    $form['addform'] = [
      '#type' => 'fieldset',
      '#title' => $row ? $this->t('Edit exceptional date') : $this->t('Add an exceptional date'),
    ];

    $form['addform']['date'] = [
      '#type' => 'date',
      '#title' => $this->t('Datum'),
      '#date_date_format' => 'Y-m-d',
      '#default_value' => $row->date ?? $this->dateFormatter->format(time(), 'custom', 'Y-m-d'),
      '#required' => TRUE,
    ];

    $form['addform']['time'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['container-inline'],
      ],
    ];

    $disabled_when_closed = [
      'disabled' => [':input[name="closed"]' => ['checked' => TRUE]],
    ];

    $form['addform']['time']['opens'] = [
      '#type' => 'select',
      '#title' => $this->t('Opens'),
      '#options' => $openhours_intervals,
      '#default_value' => $row->opens ?? '11:00',
      '#states' => $disabled_when_closed,
    ];

    $form['addform']['time']['closes'] = [
      '#type' => 'select',
      '#title' => $this->t('Closes'),
      '#options' => $openhours_intervals,
      '#default_value' => $row->closes ?? '23:00',
      '#states' => $disabled_when_closed,
    ];

    $form['addform']['time']['closed'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Closed', [], ['context' => 'Opening hours']),
      '#default_value' => $row->closed ?? 0,
    ];

    $form['addform']['note'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Note'),
      '#description' => $this->t('A short note shown under the date and time, e.g. "Lunch only"'),
      '#maxlength' => 255,
      '#default_value' => $row->note ?? '',
    ];

    $form['addform']['alias'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Alias'),
      '#description' => $this->t('An alias for this date, e.g "Christmas Day"'),
      '#default_value' => $row->alias ?? '',
    ];

    $form['addform']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $id = $form_state->getValue('id');
    if ($id === NULL) {
      return;
    }
    // Each date can only be stored once.
    $date_is_taken = $this->database->select('opening_hours_exceptional', 'e')
      ->fields('e', ['id'])
      ->condition('e.date', $form_state->getValue('date'))
      ->condition('e.id', $id, '<>')
      ->execute()
      ->fetchField();
    if ($date_is_taken) {
      $form_state->setErrorByName('date', $this->t('There is already an exceptional date on this day.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Form values are flat (no #tree on the fieldset/container), so read
    // each key directly from the top-level form state.
    $date = $form_state->getValue('date', '');
    if (empty($date)) {
      return;
    }

    $fields = [
      'date' => $date,
      'opens' => $form_state->getValue('opens', '11:00'),
      'closes' => $form_state->getValue('closes', '23:00'),
      'closed' => (int) $form_state->getValue('closed', 0),
      'alias' => $form_state->getValue('alias', ''),
      'note' => $form_state->getValue('note', ''),
    ];

    $id = $form_state->getValue('id');
    if ($id !== NULL) {
      $this->database->update('opening_hours_exceptional')
        ->fields($fields)
        ->condition('id', $id)
        ->execute();
      $this->messenger()->addStatus($this->t('The exceptional date has been updated.'));
      $form_state->setRedirect('opening_hours.exceptional');
    }
    else {
      $this->database->merge('opening_hours_exceptional')
        ->key('date', $date)
        ->fields($fields)
        ->execute();
    }

    Cache::invalidateTags(['opening_hours_exceptional']);
  }

}
