<?php

declare(strict_types=1);

namespace Drupal\opening_hours\EventSubscriber;

use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

/**
 * Redirects the legacy help.page.opening_hours route to the help topic.
 *
 * The module uses a help topic instead of hook_help(); this subscriber
 * ensures /admin/help/opening_hours still works by redirecting to the topic.
 */
final class HelpPageRedirectSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the subscriber.
   *
   * @param \Drupal\Core\Routing\RouteMatchInterface $routeMatch
   *   The current route match.
   * @param \Symfony\Component\Routing\RouterInterface $router
   *   The router.
   */
  public function __construct(
    protected RouteMatchInterface $routeMatch,
    protected RouterInterface $router,
  ) {}

  /**
   * Redirects request for legacy module help to the help topic.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $route = $this->routeMatch->getRouteObject();
    if (!$route || $this->routeMatch->getRouteName() !== 'help.page') {
      return;
    }
    $name = $this->routeMatch->getParameter('name');
    if ($name !== 'opening_hours') {
      return;
    }
    $url = $this->router->generate('help.help_topic', ['id' => 'opening_hours']);
    $event->setResponse(new RedirectResponse($url, 302));
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events[KernelEvents::REQUEST][] = ['onRequest', 35];
    return $events;
  }

}
