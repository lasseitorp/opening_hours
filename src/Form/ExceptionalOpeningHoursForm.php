<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;

/**
 * Form to add an exceptional date.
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
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $openhours_intervals = $this->openingHoursService->openingHoursTimeList();

    $form = [
      '#prefix' => '<div id="exceptional-opening-hours">',
      '#suffix' => '</div>',
    ];

    $form['addform'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Add an exceptional date'),
    ];

    $form['addform']['date'] = [
      '#type' => 'date',
      '#title' => $this->t('Datum'),
      '#date_date_format' => 'Y-m-d',
      '#default_value' => $this->dateFormatter->format(time(), 'custom', 'Y-m-d'),
      '#required' => TRUE,
    ];

    $form['addform']['time'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['container-inline'],
      ],
      '#prefix' => '<div id="time">',
      '#suffix' => '</div>',
    ];

    $closed = $form_state->hasValue('closed') && $form_state->getValue('closed') == TRUE;

    $form['addform']['time']['opens'] = [
      '#type' => 'select',
      '#title' => $this->t('Opens'),
      '#options' => $openhours_intervals,
      '#default_value' => '11:00',
      '#disabled' => $closed,
    ];

    $form['addform']['time']['closes'] = [
      '#type' => 'select',
      '#title' => $this->t('Closes'),
      '#options' => $openhours_intervals,
      '#default_value' => '23:00',
      '#disabled' => $closed,
    ];

    $form['addform']['time']['closed'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Closed', [], ['context' => 'Opening hours']),
      '#ajax' => [
        'event' => 'change',
        'callback' => '::ajaxCallback',
        'wrapper' => 'time',
      ],
    ];

    $form['addform']['note'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Note'),
      '#description' => $this->t('A short note shown under the date and time, e.g. "Lunch only"'),
      '#maxlength' => 255,
    ];

    $form['addform']['alias'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Alias'),
      '#description' => $this->t('An alias for this date, e.g "Christmas Day"'),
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
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Form values are flat (no #tree on the fieldset/container), so read
    // each key directly from the top-level form state.
    $date = $form_state->getValue('date', '');
    if (empty($date)) {
      return;
    }

    $fields = [
      'opens' => $form_state->getValue('opens', '11:00'),
      'closes' => $form_state->getValue('closes', '23:00'),
      'closed' => (int) $form_state->getValue('closed', 0),
      'alias' => $form_state->getValue('alias', ''),
      'note' => $form_state->getValue('note', ''),
    ];

    $this->database->merge('opening_hours_exceptional')
      ->key('date', $date)
      ->insertFields(['date' => $date] + $fields)
      ->updateFields($fields)
      ->execute();

    Cache::invalidateTags(['opening_hours_exceptional']);
  }

  /**
   * Ajax callback: replaces the form when "Closed" changes.
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state): AjaxResponse {
    return new AjaxResponse()
      ->addCommand(new ReplaceCommand('#exceptional-opening-hours', $form));
  }

}
