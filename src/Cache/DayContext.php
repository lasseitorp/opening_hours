<?php

namespace Drupal\opening_hours\Cache;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\Context\CacheContextInterface;

/**
 * Cache context that varies per calendar day (Y-m-d).
 *
 * A new cache entry is created each day so opening hours refresh at midnight
 * without requiring a manual cache clear.
 *
 * @ingroup cache
 */
class DayContext implements CacheContextInterface {

  /**
   * {@inheritdoc}
   */
  public static function getLabel() {
    return t('Day');
  }

  /**
   * {@inheritdoc}
   */
  public function getContext(): string {
    return date('Y-m-d');
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheableMetadata(): CacheableMetadata {
    // Tell Drupal this context value is valid until midnight.
    return (new CacheableMetadata())
      ->setCacheMaxAge(strtotime('tomorrow midnight') - time());
  }

}
