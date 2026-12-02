<?php

declare(strict_types=1);

namespace Drupal\Tests\opening_hours\Unit\Cache;

use Drupal\opening_hours\Cache\DayContext;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\opening_hours\Cache\DayContext
 * @group opening_hours
 */
class DayContextTest extends UnitTestCase {

  protected DayContext $context;

  protected function setUp(): void {
    parent::setUp();
    $this->context = new DayContext();
  }

  /**
   * @covers ::getCacheContexts
   */
  public function testGetCacheContexts(): void {
    $this->assertSame(['day'], DayContext::getCacheContexts());
  }

  /**
   * @covers ::getContext
   */
  public function testGetContextReturnsYmd(): void {
    $result = $this->context->getContext();
    $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result,
      'Cache context value must be a Y-m-d date string.');
  }

  /**
   * @covers ::getContext
   */
  public function testGetContextMatchesToday(): void {
    $this->assertSame(date('Y-m-d'), $this->context->getContext(),
      'Cache context must match today\'s date so a new cache key is generated each day.');
  }

  /**
   * Two DayContext instances created on the same day must return the same key,
   * ensuring the cache is shared across requests within a day.
   *
   * @covers ::getContext
   */
  public function testGetContextIsStableWithinSameDay(): void {
    $a = new DayContext();
    $b = new DayContext();
    $this->assertSame($a->getContext(), $b->getContext());
  }

}
