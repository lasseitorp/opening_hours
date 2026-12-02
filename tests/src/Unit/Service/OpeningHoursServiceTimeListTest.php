<?php

declare(strict_types=1);

namespace Drupal\Tests\opening_hours\Unit\Service;

use Drupal\Core\Database\Connection;
use Drupal\opening_hours\OpeningHoursService;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\opening_hours\OpeningHoursService
 * @group opening_hours
 */
class OpeningHoursServiceTimeListTest extends UnitTestCase {

  /**
   * Builds the service with the given time range.
   */
  protected function createService(int $minimum, int $maximum, int $interval): OpeningHoursService {
    $configFactory = $this->getConfigFactoryStub([
      'opening_hours.settings' => [
        'time_range' => [
          'minimum' => $minimum,
          'maximum' => $maximum,
          'interval' => $interval,
        ],
      ],
    ]);
    return new OpeningHoursService($this->createMock(Connection::class), $configFactory);
  }

  /**
   * @covers ::openingHoursTimeList
   */
  public function testSameDayRange(): void {
    $times = array_keys($this->createService(10, 12, 30)->openingHoursTimeList());
    $this->assertSame(['10:00', '10:30', '11:00', '11:30', '12:00'], $times);
  }

  /**
   * @covers ::openingHoursTimeList
   */
  public function testFullDayEndsAtMidnight(): void {
    $times = array_keys($this->createService(0, 24, 60)->openingHoursTimeList());
    $this->assertCount(25, $times);
    $this->assertSame('00:00', $times[0]);
    $this->assertSame('24:00', end($times));
  }

  /**
   * A maximum below the minimum runs past midnight, in service order.
   *
   * @covers ::openingHoursTimeList
   */
  public function testRangePastMidnight(): void {
    $times = array_keys($this->createService(22, 1, 30)->openingHoursTimeList());
    $this->assertSame(['22:00', '22:30', '23:00', '23:30', '00:00', '00:30', '01:00'], $times);
  }

}
