<?php

namespace Drupal\opening_hours\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\opening_hours\OpeningHoursService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Returns today's opening hours as JSON.
 */
class TodayController extends ControllerBase {

  protected OpeningHoursService $openingHoursService;

  public function __construct(OpeningHoursService $openingHoursService) {
    $this->openingHoursService = $openingHoursService;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('opening_hours.services'));
  }

  public function today(): CacheableJsonResponse {
    // Includes yesterday's hours while they run past midnight.
    $hours = $this->openingHoursService->getCurrentHours();
    $max_age = $hours['max_age'];

    $response = new CacheableJsonResponse([
      'opens'  => $hours['opens'],
      'closes' => $hours['closes'],
      'closed' => (bool) $hours['closed'],
    ]);

    // The tags are cleared when hours are saved, which also purges Varnish.
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheTags([
        'config:opening_hours.settings',
        'opening_hours_exceptional',
        'opening_hours_schedule',
      ])
      ->setCacheMaxAge($max_age));

    // Browsers can't be purged, so they must check for changes every time.
    $response->setPublic();
    $response->setMaxAge(0);
    $response->headers->addCacheControlDirective('must-revalidate');

    // The internal page cache ignores max-age and only expires on this header.
    // \DateTime, since Symfony in Drupal 8 doesn't accept \DateTimeImmutable.
    $response->setExpires(new \DateTime('@' . (time() + $max_age)));

    return $response;
  }

}
