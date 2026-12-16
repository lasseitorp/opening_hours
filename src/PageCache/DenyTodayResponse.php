<?php

declare(strict_types=1);

namespace Drupal\opening_hours\PageCache;

use Drupal\Core\PageCache\ResponsePolicyInterface;
use Drupal\Core\Routing\RouteObjectInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the today endpoint out of the internal page cache.
 *
 * The page cache expires entries only by the Expires header, which core
 * replaces with a date in the past when the site's browser cache max age is
 * off. The entry would then never expire. It would also replay a
 * stale s-maxage on later hits. Dynamic Page Cache stores the response
 * instead, and it honours max-age.
 */
final class DenyTodayResponse implements ResponsePolicyInterface {

  /**
   * {@inheritdoc}
   */
  public function check(Response $response, Request $request) {
    if ($request->attributes->get(RouteObjectInterface::ROUTE_NAME) === 'opening_hours.today_json') {
      return static::DENY;
    }
    return NULL;
  }

}
