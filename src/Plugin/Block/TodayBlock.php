<?php

namespace Drupal\opening_hours\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Provides a 'TodayBlock' block.
 *
 * @Block(
 *  id = "today_block",
 *  admin_label = @Translation("Opening hours today"),
 * )
 */
class TodayBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
   * Constructs a new OpeningHoursService object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory holding resource settings.
   * @param Drupal\opening_hours\OpeningHoursService $openingHoursService
   *   Services for the opening hours.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, ConfigFactoryInterface $config_factory, OpeningHoursService $openingHoursService) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->openingHoursService = $openingHoursService;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('config.factory'),
      $container->get('opening_hours.services')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
  
    $form['opening_hours_hide_closingtime'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide the closing times?'),
      '#default_value' => (isset($this->configuration['opening_hours_hide_closingtime']) ? $this->configuration['opening_hours_hide_closingtime'] : 0),
      '#weight' => '1',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();
    $this->configuration['opening_hours_hide_closingtime'] = $values['opening_hours_hide_closingtime'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $todays_date = $this->openingHoursService->getTodaysDateYmd();
    $hours = $this->openingHoursService->getHoursForDate($todays_date);

    $build = [
      '#closed' => $hours['closed'],
      '#opening_time' => $hours['opens'],
      '#closing_time' => $hours['closes'],
      '#theme' => 'today_block',
      '#hide_closing_time' => $this->configuration['opening_hours_hide_closingtime'],
      '#title' => $this->t("Today's opening hours"),
      '#attached' => [
        'library' => ['opening_hours/opening_hours_base_styles'],
      ],
      '#cache' => [
        'tags' => [
          'config:opening_hours.settings',
          'opening_hours_exceptional',
          'opening_hours_schedule',
        ],
        'max-age' => $this->openingHoursService->getMaxAgeUntilStartOfNextDay(),
      ],
    ];
    return $build;
  }
}