<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\opening_hours\OpeningHoursService;

/**
 * Lists upcoming exceptional dates.
 */
#[Block(
  id: 'exceptional_block',
  admin_label: new TranslatableMarkup('Exceptional opening hours'),
)]
final class ExceptionalBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected OpeningHoursService $openingHoursService,
    protected Connection $database,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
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
    $form['opening_hours_add_spacer'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add space between weekday and time?'),
      '#default_value' => $this->configuration['opening_hours_add_spacer'],
      '#weight' => '1',
    ];

    $form['opening_hours_add_colon'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add colon after weekday?'),
      '#default_value' => $this->configuration['opening_hours_add_colon'],
      '#weight' => '1',
    ];

    $form['opening_hours_hide_closingtime'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide the closing times?'),
      '#default_value' => $this->configuration['opening_hours_hide_closingtime'],
      '#weight' => '1',
    ];

    $body = $this->configuration['opening_hours_block_body'];
    $form['opening_hours_block_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Message'),
      '#description' => $this->t('Enter a short message to go with the exceptional opening hours.'),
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
    $rows = $this->database->select('opening_hours_exceptional', 'e')
      ->fields('e', ['id', 'date', 'opens', 'closes', 'closed', 'alias', 'note'])
      ->condition('e.date', date('Y-m-d'), '>=')
      ->orderBy('e.date', 'ASC')
      ->execute()
      ->fetchAll();

    $items = array_map(static fn (object $row): array => [
      'date' => $row->date,
      'alias' => $row->alias,
      'note' => $row->note,
      'closed' => $row->closed,
      'opening_time' => $row->opens,
      'closing_time' => $row->closes,
    ], $rows);

    $body = $this->configuration['opening_hours_block_body'];

    return [
      '#theme' => 'opening_hours_exceptional_block',
      '#items' => $items,
      '#hide_closing_time' => $this->configuration['opening_hours_hide_closingtime'],
      '#spacer' => $this->configuration['opening_hours_add_spacer'],
      '#colon' => $this->configuration['opening_hours_add_colon'],
      '#message' => empty($body['value']) ? '' : [
        '#type' => 'processed_text',
        '#text' => $body['value'],
        '#format' => $body['format'] ?? NULL,
      ],
      '#attached' => [
        'library' => ['opening_hours/opening_hours_base_styles'],
      ],
      '#cache' => [
        'tags' => ['opening_hours_exceptional'],
        'max-age' => $this->openingHoursService->getMaxAgeUntilStartOfNextDay(),
        'contexts' => ['day'],
      ],
    ];
  }

}
