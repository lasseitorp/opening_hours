<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Shows today's opening hours, loaded by JS from /opening-hours/today.
 */
#[Block(
  id: 'today_block',
  admin_label: new TranslatableMarkup('Opening hours today'),
)]
final class TodayBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'opening_hours_hide_closingtime' => 0,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['opening_hours_hide_closingtime'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide the closing times?'),
      '#default_value' => $this->configuration['opening_hours_hide_closingtime'],
      '#weight' => '1',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    parent::blockSubmit($form, $form_state);
    $this->configuration['opening_hours_hide_closingtime'] = $form_state->getValue('opening_hours_hide_closingtime');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return [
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
              'closed' => (string) $this->t('Today we are closed', [], ['context' => 'Opening hours']),
              'openToday' => (string) $this->t('Open today', [], ['context' => 'Opening hours']),
              'openTodayFrom' => (string) $this->t('Open today from', [], ['context' => 'Opening hours']),
            ],
          ],
        ],
      ],
      // The block renders only a placeholder — the actual hours come from JS.
      // Cache permanently; vary by language so translations are correct.
      '#cache' => [
        'max-age' => Cache::PERMANENT,
        'contexts' => ['languages:language_interface'],
        'tags' => ['config:opening_hours.settings'],
      ],
    ];
  }

}
