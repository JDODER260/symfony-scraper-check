<?php

declare(strict_types=1);

namespace ScraperCheck\Symfony;

use ScraperCheck\Csp;
use ScraperCheck\Request as Visit;
use ScraperCheck\ScraperCheck;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class Listener implements EventSubscriberInterface
{
    /** On a route that is for programs: defaults: ['_scraper_check' => false] */
    public const OFF = '_scraper_check';
    private const ASKING = '_scraper_check_asking';

    public function __construct(private readonly ScraperCheck $check)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // The check's own address has no route, so it comes before the router (32). Everything else comes right after the
            // firewall (8), when it is known who is signed in.
            KernelEvents::REQUEST => [['own', 64], ['look', 7]],
            // After whoever writes a Content-Security-Policy.
            KernelEvents::RESPONSE => ['policy', -2000],
        ];
    }

    public function own(RequestEvent $event): void
    {
        if ($event->isMainRequest() && $this->check->isOwnPage($visit = self::visit($event->getRequest()))) {
            $this->answer($event, $visit);
        }
    }

    public function look(RequestEvent $event): void
    {
        if ($event->isMainRequest() && $event->getRequest()->attributes->get(self::OFF) !== false) {
            $this->answer($event, self::visit($event->getRequest()));
        }
    }

    public function policy(ResponseEvent $event): void
    {
        if ($event->getRequest()->attributes->get(self::ASKING)) {
            $headers = $event->getResponse()->headers;
            foreach ($headers->all() as $name => $values) {
                if (Csp::isPolicy($name)) {
                    $headers->set($name, array_map($this->check->csp(...), $values));
                }
            }
        }
    }

    private function answer(RequestEvent $event, Visit $visit): void
    {
        $answer = $this->check->check($visit);
        if ($answer !== null) {
            $event->getRequest()->attributes->set(self::ASKING, $answer->asking);
            $response = new Response($answer->body, $answer->status);
            foreach ($answer->headers as [$name, $value]) {
                $response->headers->set($name, $value);
            }
            $event->setResponse($response);
        }
    }

    private static function visit(Request $request): Visit
    {
        $route = $request->attributes->get('_route');

        return new Visit(
            $request->getMethod(),
            $request->getRequestUri(),
            $request->isSecure(),
            (string) $request->getClientIp(),       // these two follow Symfony's trusted proxies
            $request->headers->all(),
            $request->getBaseUrl(),
            is_string($route) ? $route : null,
            static fn (int $most): string => substr((string) $request->getContent(), 0, $most),
            $request,
        );
    }
}
