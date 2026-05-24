<?php
// modules/custom/opening_hours/src/Cache/DayContext.php
namespace Drupal\opening_hours\Cache;

use Drupal\Core\Cache\Context\CacheContextInterface;

/**
 * Cache context that changes once per calendar day.
 *
 * @ingroup cache
 */
class DayContext implements CacheContextInterface {

  /**
   * {@inheritdoc}
   */
  public function getContext(): string {
    // Return the date in Y-m-d format (server timezone).
    return date('Y-m-d');
  }

  /**
   * {@inheritdoc}
   */
  public static function getCacheContexts(): array {
    return ['day'];
  }

}
