<?php

declare(strict_types=1);

namespace Drupal\opening_hours\EventSubscriber;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Site\Settings;
use Drupal\opening_hours\OpeningHoursService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sets the HTTP caching headers for the today endpoint.
 *
 * Core's FinishResponseSubscriber replaces Cache-Control and Expires on every
 * cacheable response, depending on the site's browser cache max age. This
 * runs after it so the endpoint always gets these headers:
 * - Browsers: max-age=0 and an ETag, so they revalidate on every request and
 *   get a 304 when nothing has changed. Browsers can't be purged.
 * - Shared caches such as Varnish or a CDN: s-maxage until the hours can
 *   change, which is midnight, or the previous day's closing time while those
 *   hours run past midnight. It is never longer than the site's browser and
 *   proxy cache maximum age, and comes with "Vary: Cookie". Saving hours
 *   clears the response's cache tags, which purges them where tag purging is
 *   set up.
 *
 * Runs on every request, including Dynamic Page Cache hits, so s-maxage is
 * always counted from now.
 */
final class TodayResponseSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly OpeningHoursService $openingHoursService,
    private readonly TimeInterface $time,
    private readonly AccountInterface $currentUser,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Sets the caching headers and answers conditional requests.
   */
  public function onResponse(ResponseEvent $event): void {
    $request = $event->getRequest();
    if (!$event->isMainRequest()
      || $request->attributes->get(RouteObjectInterface::ROUTE_NAME) !== 'opening_hours.today_json') {
      return;
    }

    $response = $event->getResponse();
    if (!$response->isSuccessful()) {
      return;
    }

    // Logged-in users see "today" in their own timezone, so shared caches
    // must not keep their copy.
    if ($this->currentUser->isAuthenticated()) {
      $cache_control = 'private, max-age=0, must-revalidate';
    }
    else {
      $cache_control = 'public, max-age=0, must-revalidate';

      // Never longer than the site's "Browser and proxy cache maximum age",
      // since not every proxy is purged by cache tag. 0 means no shared
      // caching.
      $s_maxage = min(
        $this->openingHoursService->getCurrentHours($this->time->getRequestTime())['max_age'],
        (int) $this->configFactory->get('system.performance')->get('cache.page.max_age'),
      );
      if ($s_maxage > 0) {
        $cache_control .= ', s-maxage=' . $s_maxage;
      }

      // The anonymous copy must not be served to logged-in users, who send a
      // session cookie. Core adds this only to responses it marks cacheable.
      if (!Settings::get('omit_vary_cookie') && !in_array('Cookie', $response->getVary(), TRUE)) {
        $response->setVary('Cookie', FALSE);
      }
    }
    $response->headers->set('Cache-Control', $cache_control);

    // Cache-Control decides freshness. Core's Last-Modified is the request
    // time, which would change on every request and defeat revalidation.
    $response->headers->remove('Expires');
    $response->headers->remove('Last-Modified');

    $response->setEtag(hash('sha256', $response->getContent()));
    $response->isNotModified($request);
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // After FinishResponseSubscriber::onRespond(), which has priority 0.
    return [KernelEvents::RESPONSE => ['onResponse', -10]];
  }

}
