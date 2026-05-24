<?php

namespace Drupal\opening_hours\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\opening_hours\OpeningHoursService;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Provides a 'RegularBlock' block.
 *
 * @Block(
 *  id = "regular_block",
 *  admin_label = @Translation("Regular opening hours"),
 * )
 */
class RegularBlock extends BlockBase implements ContainerFactoryPluginInterface {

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

    $form['opening_hours_group_days'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Group adjacent days with same opening hours?'),
      '#default_value' => (isset($this->configuration['opening_hours_group_days']) ? $this->configuration['opening_hours_group_days'] : 0),
      '#weight' => '1',
    ];

    $form['opening_hours_full_day_names'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display full day names?'),
      '#default_value' => (isset($this->configuration['opening_hours_full_day_names']) ? $this->configuration['opening_hours_full_day_names'] : 0),
      '#weight' => '1',
    ];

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
      '#description' => t('Enter a short message to go with the regular opening hours.'),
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
    $this->configuration['opening_hours_group_days'] = $values['opening_hours_group_days'];
    $this->configuration['opening_hours_full_day_names'] = $values['opening_hours_full_day_names'];
    $this->configuration['opening_hours_add_spacer'] = $values['opening_hours_add_spacer'];
    $this->configuration['opening_hours_add_colon'] = $values['opening_hours_add_colon'];
    $this->configuration['opening_hours_hide_closingtime'] = $values['opening_hours_hide_closingtime'];
    $this->configuration['opening_hours_block_body'] = $values['opening_hours_block_body'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $items = [];
    $days = [
      t('Mon'),
      t('Tue'),
      t('Wed'),
      t('Thu'),
      t('Fri'),
      t('Sat'),
      t('Sun'),
    ];

    if ($this->configuration['opening_hours_full_day_names'] == 1) {
      $days = [
        t('Monday'),
        t('Tuesday'),
        t('Wednesday'),
        t('Thursday'),
        t('Friday'),
        t('Saturday'),
        t('Sunday'),
      ];
    }

    $settings = $this->configFactory->get('opening_hours.settings')->get('settings') ?? [];

    // Hold previous dates info in case we should group days.
    $previous_day_open_hours = '';
    $previous_day_index = 0;
    $current_item_index = -1; //$items.length -1
    $group_start_day = '';
    $items = [];

    for ($day_idx = 0; $day_idx < 7; $day_idx++) {
      $day_settings = $settings['day' . $day_idx] ?? [];
      $opens = $day_settings['day-' . $day_idx . '-opens'] ?? '09:00';
      $closes = $day_settings['day-' . $day_idx . '-closes'] ?? '17:00';
      $closed = $day_settings['day-' . $day_idx . '-closed'] ?? FALSE;
      $open_hours = $opens . ' - ' . $closes;
      if ($open_hours == $previous_day_open_hours && $this->configuration['opening_hours_group_days'] === 1) {
        $items[$current_item_index]['day'] = $days[$previous_day_index] . ' - ' . $days[$day_idx];
        continue;
      }
      $previous_day_open_hours = $open_hours;
      $previous_day_index = $day_idx;
      $current_item_index++;

      $items[] = [
        'day' => $days[$day_idx] . '',
        'opening_time' => $opens,
        'closing_time' => $closes,
        'closed' => $closed,
      ];
    }

    $build = [];
    $build['#theme'] = 'opening_hours_regular_block';
    $build['#items'] = $items;
    $build['#hide_closing_time'] = $this->configuration['opening_hours_hide_closingtime'];
    $build['#spacer'] = $this->configuration['opening_hours_add_spacer'];
    $build['#colon'] = $this->configuration['opening_hours_add_colon'];
    $build['#group'] = $this->configuration['opening_hours_group_days'];
    $build['#message'] = $this->configuration['opening_hours_block_body']['value'] ?? '';
    $build['#attached']['library'][] = 'opening_hours/opening_hours_base_styles';
    $build['#cache']['tags'] = ['config:opening_hours.settings'];
    $build['#cache']['max-age'] = $this->openingHoursService->getMaxAgeUntilStartOfNextDay();
    $build['#cache']['contexts'][] = 'day';
    return $build;
  }

}
