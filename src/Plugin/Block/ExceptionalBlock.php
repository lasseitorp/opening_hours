<?php

namespace Drupal\opening_hours\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Provides a 'ExceptionalBlock' block.
 *
 * @Block(
 *  id = "exceptional_block",
 *  admin_label = @Translation("Exceptional opening hours"),
 * )
 */
class ExceptionalBlock extends BlockBase implements ContainerFactoryPluginInterface {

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

    $form['opening_hours_add_spacer'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add space between weekday and time?'),
      '#default_value' => (isset($this->configuration['opening_hours_add_spacer']) ? $this->configuration['opening_hours_add_spacer'] : 0),
      '#weight' => '1',
    ];

    $form['opening_hours_add_colon'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add colon after weekday?'),
      '#default_value' => (isset($this->configuration['opening_hours_add_colon']) ? $this->configuration['opening_hours_add_colon'] : 0),
      '#weight' => '1',
    ];

    $form['opening_hours_hide_closingtime'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide the closing times?'),
      '#default_value' => (isset($this->configuration['opening_hours_hide_closingtime']) ? $this->configuration['opening_hours_hide_closingtime'] : 0),
      '#weight' => '1',
    ];

    $default_value = (isset($this->configuration['opening_hours_block_body']) ? $this->configuration['opening_hours_block_body'] : ['value' => '','format' => 'full_html']);

    $form['opening_hours_block_body'] = array(
      '#type' => 'text_format',
      '#title' => t('Message'),
      '#description' => t('Enter a short message to go with the exceptional opening hours.'),
      '#default_value' => $default_value['value'],
      '#format' => $default_value['format'],
    );

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $values = $form_state->getValues();
    $this->configuration['opening_hours_add_spacer'] = $values['opening_hours_add_spacer'];
    $this->configuration['opening_hours_add_colon'] = $values['opening_hours_add_colon'];
    $this->configuration['opening_hours_hide_closingtime'] = $values['opening_hours_hide_closingtime'];
    $this->configuration['opening_hours_block_body'] = $values['opening_hours_block_body'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    $items = [];

    $todays_date = $this->openingHoursService->getTodaysDateYmd();

    $database = \Drupal::database();
    $query = $database->select('opening_hours_exceptional', 'e')
      ->fields('e', ['id', 'date', 'opens', 'closes', 'closed', 'alias'])
      ->orderBy('e.date', 'ASC')
      ->condition('e.date', $todays_date, '>=');
    $result = $query->execute()->fetchAll();

    foreach($result as $row) {
      $timestamp = strtotime($row->date);

      $items[] = [
        'date' => $row->date,
        'alias' => $row->alias,
        'closed' => $row->closed,
        'opening_time' => $row->opens,
        'closing_time' => $row->closes,
      ];
    }

    $build['#theme'] = 'exceptional_block';
    $build['#items'] = $items;
    $build['#hide_closing_time'] = $this->configuration['opening_hours_hide_closingtime'];
    $build['#spacer'] = $this->configuration['opening_hours_add_spacer'];
    $build['#colon'] = $this->configuration['opening_hours_add_colon'];
    $build['#message'] = $this->configuration['opening_hours_block_body']['value'] ?? '';
    $build['#title'] = $this->t('Exceptional opening hours');
    $build['#attached']['library'][] = 'opening_hours/opening_hours_base_styles';
    $build['#cache'] = [
      'tags' => ['opening_hours_exceptional'],
      'max-age' => $this->openingHoursService->getMaxAgeUntilStartOfNextDay(),
    ];
    return $build;
  }

}