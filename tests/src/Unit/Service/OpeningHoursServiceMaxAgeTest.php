<?php

declare(strict_types=1);

namespace Drupal\Tests\opening_hours\Unit\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\opening_hours\OpeningHoursService;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\opening_hours\OpeningHoursService
 * @group opening_hours
 */
class OpeningHoursServiceMaxAgeTest extends UnitTestCase {

  protected OpeningHoursService $service;

  protected function setUp(): void {
    parent::setUp();
    $database = $this->createMock(Connection::class);
    $configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->service = new OpeningHoursService($database, $configFactory);
  }

  /**
   * @covers ::getMaxAgeUntilStartOfNextDay
   */
  public function testReturnsPositiveInteger(): void {
    $maxAge = $this->service->getMaxAgeUntilStartOfNextDay();
    $this->assertIsInt($maxAge);
    $this->assertGreaterThan(0, $maxAge,
      'max-age must be positive so the cache does not expire immediately.');
  }

  /**
   * @covers ::getMaxAgeUntilStartOfNextDay
   */
  public function testNeverExceedsOneDay(): void {
    $maxAge = $this->service->getMaxAgeUntilStartOfNextDay();
    $this->assertLessThanOrEqual(86400, $maxAge,
      'max-age must not exceed 86400 seconds (one day) or the block will not refresh at midnight.');
  }

  /**
   * The value must be reasonably close to the real time remaining until
   * midnight — guards against off-by-day bugs (e.g. 'next monday' instead of
   * 'tomorrow midnight').
   *
   * @covers ::getMaxAgeUntilStartOfNextDay
   */
  public function testApproximatesSecondsUntilMidnight(): void {
    $expected = strtotime('tomorrow midnight') - time();
    $actual = $this->service->getMaxAgeUntilStartOfNextDay();
    // Allow 2 seconds of drift for slow test environments.
    $this->assertEqualsWithDelta($expected, $actual, 2,
      'max-age should equal the seconds remaining until tomorrow midnight.');
  }

}
