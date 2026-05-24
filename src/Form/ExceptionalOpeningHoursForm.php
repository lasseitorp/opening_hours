<?php

namespace Drupal\opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;

/**
 * Class ExceptionalOpeningHoursForm.
 */
class ExceptionalOpeningHoursForm extends FormBase {
  /**
   * The Opening hours service.
   *
   * @var \Drupal\opening_hours\OpeningHoursService;
   */
  protected $openingHoursService;

  /**
   * Constructs a opening service object.
   *
   * @param Drupal\opening_hours\OpeningHoursService $openingHoursService
   *   Services for th opening hours.
   */
  public function __construct(OpeningHoursService $openingHoursService) {
    $this->openingHoursService = $openingHoursService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('opening_hours.services')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'exceptional_opening_hours_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $interval = 15;
    $openhours_intervals = $this->openingHoursService->openingshoursTimeList($interval);

    $form = [];

    $form['#prefix'] = '<div id="exceptional-opening-hours">';
    $form['#suffix'] = '</div>';

    $form['addform'] = [
      '#type' => 'fieldset',
      '#title' => t('Add an exceptional date'),
    ];

    $default_date = \Drupal::service('date.formatter')->format(time(), 'custom', 'Y-m-d');

    $form['addform']['date'] = [
      '#type' => 'date',
      '#title' => t('Datum'),
      '#date_date_format' => 'Y-m-d',
      '#default_value' => $default_date,
      '#required' => true,
    ];

    $form['addform']['time'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => [
          'container-inline',
        ],
      ],
      '#prefix' => '<div id="time">',
      '#suffix' => '</div>',
    ];

    $form['addform']['time']['opens'] = [
      '#type' => 'select',
      '#title' => t('Opens'),
      '#options' => $openhours_intervals,
      '#default_value' => '11:00',
    ];

    $form['addform']['time']['closes'] = [
      '#type' => 'select',
      '#title' => t('Closes'),
      '#options' => $openhours_intervals,
      '#default_value' => '23:00',
    ];

    if (($form_state->hasValue('closed') &&
      $form_state->getValue('closed') == TRUE)) {
      $form['addform']['time']['closes']['#disabled'] = TRUE;
      $form['addform']['time']['opens']['#disabled'] = TRUE;
}

    $form['addform']['time']['closed'] = [
      '#type' => 'checkbox',
      '#title' => t('Closed', array(), array('context' => 'Opening hours')),
      '#ajax' => [
        'event' => 'change',
        'callback' => '::ajaxCallback',
        'wrapper' => 'time',
      ],
    ];

    $form['addform']['alias'] = [
      '#type' => 'textfield',
      '#title' => t('Alias'),
      '#description' => t('An alias for this date, e.g "Christmas Day"'),
    ];

    $form['addform']['submit'] = [
      '#type' => 'submit',
      '#value' => t('Save'),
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
    // Save or update db.
    $addform = $form_state->getValue('addform', []);
    $time = $addform['time'] ?? [];
    $date = $addform['date'] ?? '';
    $database = \Drupal::database();
    $query = $database->merge('opening_hours_exceptional')
      ->key(['date' => $date])
      ->insertFields([
        'date' => $date,
        'opens' => $time['opens'] ?? '11:00',
        'closes' => $time['closes'] ?? '23:00',
        'closed' => $time['closed'] ?? 0,
        'alias' => $addform['alias'] ?? '',
      ]);
    $query->execute();
    Cache::invalidateTags(['opening_hours_exceptional']);
  }

  /**
   * Ajax callback.
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#exceptional-opening-hours', $form));
    return $response;
  }

}
