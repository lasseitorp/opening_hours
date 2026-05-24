<?php

/**
 * @file
 * Contains \Drupal\opening_hours\Form\RegularOpeningHoursForm.
 */
namespace Drupal\opening_hours\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;

/**
 * Regular Opening Hours Form.
 */
class RegularOpeningHoursForm extends ConfigFormBase {

  /**
   * The Opening Hours Service.
   *
   * @var \Drupal\opening_hours\OpeningHoursService
   */
  protected $openingHoursService;

  /**
   * The Drupal configuration factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new RegularOpeningHoursForm.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typedConfigManager
   *   The typed config manager.
   * @param \Drupal\opening_hours\OpeningHoursService $openingHoursService
   *   The opening hours service.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typedConfigManager,
    OpeningHoursService $openingHoursService,
  ) {
    parent::__construct($config_factory, $typedConfigManager);
    $this->openingHoursService = $openingHoursService;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('opening_hours.services')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'regular_opening_hours_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'opening_hours.settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $settings = $this->configFactory->get('opening_hours.settings')->get('settings') ?? [];
    $interval = 15;
    $openhours_intervals = $this->openingHoursService->openingshoursTimeList($interval);

    $form['#prefix'] = '<div id="regular-opening-hours">';
    $form['#suffix'] = '</div>';

    $form['#tree'] = true;
    $form['settings'] =[
        '#type' => 'fieldset',
        '#title' => $this->t('Regular open hours'),
        '#description' => $this->t('Enter the regular open hours')
    ];
    
    $days =[
        t('Monday'),
        t('Tuesday'),
        t('Wednesday'),
        t('Thursday'),
        t('Friday'),
        t('Saturday'),
        t('Sunday'),
    ];

    
    
      for($day_idx = 0; $day_idx < 7; $day_idx++) {
        $form['settings']['day' . $day_idx] = [
          '#type' => 'fieldset',
          '#title' => $days[$day_idx],
          '#attributes' => [
            'class' => [
              'container-inline',
            ],
        ],
          '#prefix' => '<div id="week-day-' . $day_idx . '">',
          '#suffix' => '</div>',
        ];

        $form['settings']['day' . $day_idx]['day-' . $day_idx . '-opens'] = [
            '#type' => 'select',
            '#title' => $this->t('Opens'),
            '#options' => $openhours_intervals,
            '#default_value' => $settings['day' . $day_idx]['day-' . $day_idx . '-opens'] ?? '11:00',
        ];

        $form['settings']['day' . $day_idx]['day-' . $day_idx . '-closes'] = [
            '#type' => 'select',
            '#title' => $this->t('Closes'),
            '#options' => $openhours_intervals,
            '#default_value' => $settings['day' . $day_idx]['day-' . $day_idx . '-closes'] ?? '23:00',
        ];
  

        $day_settings = $settings['day' . $day_idx] ?? [];
        if (($form_state->hasValue(['settings', 'day' . $day_idx, 'day-' . $day_idx . '-closed']) &&
            $form_state->getValue(['settings', 'day' . $day_idx, 'day-' . $day_idx . '-closed']) == TRUE) ||
            (!$form_state->hasValue(['settings', 'day' . $day_idx, 'day-' . $day_idx . '-closed']) &&
            ($day_settings['day-' . $day_idx . '-closed'] ?? FALSE))) {
            $form['settings']['day' . $day_idx]['day-' . $day_idx . '-closes']['#disabled'] = TRUE;
            $form['settings']['day' . $day_idx]['day-' . $day_idx . '-opens']['#disabled'] = TRUE;
        }

        $form['settings']['day' . $day_idx]['day-' . $day_idx . '-closed'] = [
            '#type' => 'checkbox',
            '#title' => $this->t('Closed'),
            '#default_value' => $settings['day' . $day_idx]['day-' . $day_idx . '-closed'] ?? FALSE,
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
  public function validateForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $form_value = $form_state->getValue('settings');
    $this->config('opening_hours.settings')
      ->set('settings', $form_value)
      ->save();
    parent::submitForm($form, $form_state);
  }

  /**
   * Ajax callback
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#regular-opening-hours', $form));  
    return $response;  
  }

}
