<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\opening_hours\OpeningHoursService;

/**
 * Returns today's opening hours as JSON.
 *
 * The HTTP caching headers are set by TodayResponseSubscriber, because core
 * replaces any set here.
 *
 * @see \Drupal\opening_hours\EventSubscriber\TodayResponseSubscriber
 */
final class TodayController extends ControllerBase {

  public function __construct(
    private readonly OpeningHoursService $openingHoursService,
    private readonly TimeInterface $time,
  ) {}

  public function today(): CacheableJsonResponse {
    // Includes yesterday's hours while they run past midnight. Uses the
    // request time, so the hours and their expiry come from one clock reading.
    $hours = $this->openingHoursService->getCurrentHours($this->time->getRequestTime());

    $response = new CacheableJsonResponse([
      'opens'  => $hours['opens'],
      'closes' => $hours['closes'],
      'closed' => (bool) $hours['closed'],
    ]);

    // Dynamic Page Cache stores this response. The tags clear it when hours
    // are saved. "Today" and midnight depend on the user's timezone, so it
    // varies by timezone and day.
    $response->addCacheableDependency(new CacheableMetadata()
      ->setCacheTags([
        'config:opening_hours.settings',
        'opening_hours_exceptional',
        'opening_hours_schedule',
      ])
      ->setCacheContexts(['timezone', 'day'])
      ->setCacheMaxAge($hours['max_age']));

    return $response;
  }

}
