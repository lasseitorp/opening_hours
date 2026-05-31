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
    $build = [
      '#theme' => 'opening_hours_today_block',
      '#hide_closing_time' => $this->configuration['opening_hours_hide_closingtime'],
      '#attached' => [
        'library' => [
          'opening_hours/opening_hours_base_styles',
          'opening_hours/opening_hours_today',
        ],
        'drupalSettings' => [
          'openingHours' => [
            'endpoint' => '/opening-hours/today',
            'strings' => [
              'closed'        => (string) $this->t('Today we are closed', [], ['context' => 'Opening hours']),
              'openToday'     => (string) $this->t('Open today', [], ['context' => 'Opening hours']),
              'openTodayFrom' => (string) $this->t('Open today from', [], ['context' => 'Opening hours']),
            ],
          ],
        ],
      ],
      // The block renders only a placeholder — the actual hours come from JS.
      // Cache permanently; vary by language so translations are correct.
      '#cache' => [
        'max-age' => \Drupal\Core\Cache\Cache::PERMANENT,
        'contexts' => ['languages:language_interface'],
        'tags' => ['config:opening_hours.settings'],
      ],
    ];
    return $build;
  }
}