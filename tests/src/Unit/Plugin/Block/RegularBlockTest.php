<?php

declare(strict_types=1);

namespace Drupal\Tests\opening_hours\Unit\Plugin\Block;

use Drupal\opening_hours\OpeningHoursService;
use Drupal\opening_hours\Plugin\Block\RegularBlock;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\opening_hours\Plugin\Block\RegularBlock
 * @group opening_hours
 */
class RegularBlockTest extends UnitTestCase {

  /**
   * Builds the grouped items for a week that is open 17:00 - 00:00.
   *
   * @param array<int, string> $closed_days
   *   Stored opening time of each closed day, keyed by day index.
   */
  protected function buildItems(array $closed_days): array {
    $settings = [];
    for ($day = 0; $day < 7; $day++) {
      $settings['day' . $day] = [
        'day-' . $day . '-opens' => $closed_days[$day] ?? '17:00',
        'day-' . $day . '-closes' => '00:00',
        'day-' . $day . '-closed' => isset($closed_days[$day]),
      ];
    }
    $block = new RegularBlock(
      ['opening_hours_group_days' => 1, 'opening_hours_full_day_names' => 1],
      'regular_block',
      ['provider' => 'opening_hours', 'admin_label' => 'Regular opening hours'],
      $this->getConfigFactoryStub(['opening_hours.settings' => ['settings' => $settings]]),
      $this->createMock(OpeningHoursService::class),
    );
    $block->setStringTranslation($this->getStringTranslationStub());
    return array_map(
      fn (array $item): array => [$item['day'], $item['closed']],
      $block->build()['#items'],
    );
  }

  /**
   * @covers ::build
   */
  public function testClosedDayIsNotGroupedWithOpenDays(): void {
    $this->assertSame([
      ['Monday - Saturday', FALSE],
      ['Sunday', TRUE],
    ], $this->buildItems([6 => '17:00']));
  }

  /**
   * @covers ::build
   */
  public function testClosedDaysAreGroupedWhateverTheirStoredTimes(): void {
    $this->assertSame([
      ['Monday - Friday', FALSE],
      ['Saturday - Sunday', TRUE],
    ], $this->buildItems([5 => '17:00', 6 => '12:00']));
  }

  /**
   * @covers ::build
   */
  public function testMessageIsRenderedWithItsTextFormat(): void {
    $body = ['value' => '<p>Welcome</p>', 'format' => 'basic_html'];
    $this->assertSame([
      '#type' => 'processed_text',
      '#text' => '<p>Welcome</p>',
      '#format' => 'basic_html',
    ], $this->buildMessage(['opening_hours_block_body' => $body]));
  }

  /**
   * @covers ::build
   */
  public function testEmptyMessageIsLeftOut(): void {
    $this->assertSame('', $this->buildMessage([]));
  }

  /**
   * Builds the block's message for a week without any stored hours.
   *
   * @param array<string, mixed> $configuration
   *   The block's configuration.
   */
  protected function buildMessage(array $configuration): array|string {
    $block = new RegularBlock(
      $configuration,
      'regular_block',
      ['provider' => 'opening_hours', 'admin_label' => 'Regular opening hours'],
      $this->getConfigFactoryStub(['opening_hours.settings' => ['settings' => []]]),
      $this->createMock(OpeningHoursService::class),
    );
    $block->setStringTranslation($this->getStringTranslationStub());
    return $block->build()['#message'];
  }

}
