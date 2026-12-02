<?php

declare(strict_types=1);

namespace Drupal\Tests\opening_hours\Unit\Service;

use Drupal\opening_hours\OpeningHoursService;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\opening_hours\OpeningHoursService
 * @group opening_hours
 */
class OpeningHoursServiceCurrentHoursTest extends UnitTestCase {

  /**
   * Builds the service with fixed hours per date.
   *
   * @param array $hours_by_date
   *   Hours (opens, closes, closed) keyed by Y-m-d.
   */
  protected function createService(array $hours_by_date): OpeningHoursService {
    $service = $this->createPartialMock(OpeningHoursService::class, ['getHoursForDate']);
    $service->method('getHoursForDate')
      ->willReturnCallback(fn (string $date) => $hours_by_date[$date] + ['source' => 'default']);
    return $service;
  }

  /**
   * Hours from 10:00 to 01:00.
   */
  protected function lateHours(): array {
    return ['opens' => '10:00', 'closes' => '01:00', 'closed' => FALSE];
  }

  /**
   * After midnight, yesterday's hours apply until they close.
   *
   * @covers ::getCurrentHours
   */
  public function testYesterdayStillOpenAfterMidnight(): void {
    $service = $this->createService([
      '2026-12-04' => $this->lateHours(),
      '2026-12-05' => ['opens' => '12:00', 'closes' => '22:00', 'closed' => FALSE],
    ]);
    $now = strtotime('2026-12-05 00:30');

    $hours = $service->getCurrentHours($now);

    $this->assertSame('2026-12-04', $hours['date']);
    $this->assertSame('10:00', $hours['opens']);
    $this->assertSame(strtotime('2026-12-05 01:00') - $now, $hours['max_age']);
  }

  /**
   * Once yesterday's hours have closed, today's apply until midnight.
   *
   * @covers ::getCurrentHours
   */
  public function testTodayAfterYesterdayCloses(): void {
    $service = $this->createService([
      '2026-12-04' => $this->lateHours(),
      '2026-12-05' => ['opens' => '12:00', 'closes' => '22:00', 'closed' => FALSE],
    ]);
    $now = strtotime('2026-12-05 01:00');

    $hours = $service->getCurrentHours($now);

    $this->assertSame('2026-12-05', $hours['date']);
    $this->assertSame('12:00', $hours['opens']);
    $this->assertSame(strtotime('2026-12-06 00:00') - $now, $hours['max_age']);
  }

  /**
   * A closed day with late hours stored does not carry over.
   *
   * @covers ::getCurrentHours
   */
  public function testClosedYesterdayIsIgnored(): void {
    $service = $this->createService([
      '2026-12-04' => ['closed' => TRUE] + $this->lateHours(),
      '2026-12-05' => ['opens' => '12:00', 'closes' => '22:00', 'closed' => FALSE],
    ]);

    $hours = $service->getCurrentHours(strtotime('2026-12-05 00:30'));

    $this->assertSame('2026-12-05', $hours['date']);
  }

  /**
   * Hours that close on the same day never carry over.
   *
   * @covers ::getCurrentHours
   */
  public function testSameDayHoursDoNotCarryOver(): void {
    $service = $this->createService([
      '2026-12-04' => ['opens' => '10:00', 'closes' => '23:00', 'closed' => FALSE],
      '2026-12-05' => $this->lateHours(),
    ]);

    $hours = $service->getCurrentHours(strtotime('2026-12-05 00:30'));

    $this->assertSame('2026-12-05', $hours['date']);
  }

}
