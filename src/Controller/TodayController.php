<?php

namespace Drupal\opening_hours\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\opening_hours\OpeningHoursService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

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

  public function today(): JsonResponse {
    $hours = $this->openingHoursService->getHoursForDate(date('Y-m-d'));

    $response = new JsonResponse([
      'opens'  => $hours['opens'],
      'closes' => $hours['closes'],
      'closed' => (bool) $hours['closed'],
    ]);

    // Allow Varnish/CDN to cache this response until midnight so it is
    // served quickly, but expires independently of the page HTML.
    $maxAge = $this->openingHoursService->getMaxAgeUntilStartOfNextDay();
    $response->setMaxAge($maxAge);
    $response->setSharedMaxAge($maxAge);
    $response->setPublic();

    return $response;
  }

}
