<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\opening_hours\OpeningHoursService;

/**
 * Lists the regular opening hours for the week.
 */
#[Block(
  id: 'regular_block',
  admin_label: new TranslatableMarkup('Regular opening hours'),
)]
final class RegularBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected ConfigFactoryInterface $configFactory,
    protected OpeningHoursService $openingHoursService,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'opening_hours_group_days' => 0,
      'opening_hours_full_day_names' => 0,
      'opening_hours_add_spacer' => 0,
      'opening_hours_add_colon' => 0,
      'opening_hours_hide_closingtime' => 0,
      'opening_hours_block_body' => ['value' => '', 'format' => 'full_html'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $checkboxes = [
      'opening_hours_group_days' => $this->t('Group adjacent days with same opening hours?'),
      'opening_hours_full_day_names' => $this->t('Display full day names?'),
      'opening_hours_add_spacer' => $this->t('Add space between weekday and time?'),
      'opening_hours_add_colon' => $this->t('Add colon after weekday?'),
      'opening_hours_hide_closingtime' => $this->t('Hide the closing times?'),
    ];
    foreach ($checkboxes as $key => $title) {
      $form[$key] = [
        '#type' => 'checkbox',
        '#title' => $title,
        '#default_value' => $this->configuration[$key],
        '#weight' => '1',
      ];
    }

    $body = $this->configuration['opening_hours_block_body'];
    $form['opening_hours_block_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Message'),
      '#description' => $this->t('Enter a short message to go with the regular opening hours.'),
      '#default_value' => $body['value'],
      '#format' => $body['format'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    parent::blockSubmit($form, $form_state);
    foreach (array_keys($this->defaultConfiguration()) as $key) {
      $this->configuration[$key] = $form_state->getValue($key);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $days = $this->configuration['opening_hours_full_day_names'] == 1
      ? [
        $this->t('Monday'),
        $this->t('Tuesday'),
        $this->t('Wednesday'),
        $this->t('Thursday'),
        $this->t('Friday'),
        $this->t('Saturday'),
        $this->t('Sunday'),
      ]
      : [
        $this->t('Mon'),
        $this->t('Tue'),
        $this->t('Wed'),
        $this->t('Thu'),
        $this->t('Fri'),
        $this->t('Sat'),
        $this->t('Sun'),
      ];

    $settings = $this->configFactory->get('opening_hours.settings')->get('settings') ?? [];
    $group_days = $this->configuration['opening_hours_group_days'] === 1;

    // Previous day's hours, for grouping adjacent days with the same hours.
    $previous_day_open_hours = '';
    $previous_day_index = 0;
    $items = [];

    foreach ($days as $day_idx => $day_label) {
      $day_settings = $settings['day' . $day_idx] ?? [];
      $opens = $day_settings['day-' . $day_idx . '-opens'] ?? '09:00';
      $closes = $day_settings['day-' . $day_idx . '-closes'] ?? '17:00';
      $closed = (bool) ($day_settings['day-' . $day_idx . '-closed'] ?? FALSE);
      // A closed day keeps its stored times, which must not affect grouping.
      $open_hours = $closed ? 'closed' : $opens . ' - ' . $closes;

      if ($group_days && $open_hours === $previous_day_open_hours) {
        $items[array_key_last($items)]['day'] = $days[$previous_day_index] . ' - ' . $day_label;
        continue;
      }
      $previous_day_open_hours = $open_hours;
      $previous_day_index = $day_idx;

      $items[] = [
        'day' => (string) $day_label,
        'opening_time' => $opens,
        'closing_time' => $closes,
        'closed' => $closed,
      ];
    }

    $body = $this->configuration['opening_hours_block_body'];

    return [
      '#theme' => 'opening_hours_regular_block',
      '#items' => $items,
      '#hide_closing_time' => $this->configuration['opening_hours_hide_closingtime'],
      '#spacer' => $this->configuration['opening_hours_add_spacer'],
      '#colon' => $this->configuration['opening_hours_add_colon'],
      '#group' => $this->configuration['opening_hours_group_days'],
      '#message' => empty($body['value']) ? '' : [
        '#type' => 'processed_text',
        '#text' => $body['value'],
        '#format' => $body['format'] ?? NULL,
      ],
      '#attached' => [
        'library' => ['opening_hours/opening_hours_base_styles'],
      ],
      '#cache' => [
        'tags' => ['config:opening_hours.settings'],
        'max-age' => $this->openingHoursService->getMaxAgeUntilStartOfNextDay(),
        'contexts' => ['day'],
      ],
    ];
  }

}
