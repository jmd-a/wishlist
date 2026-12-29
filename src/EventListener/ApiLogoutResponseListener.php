<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Event\LogoutEvent;

// Priority 65: before DefaultLogoutListener (64), whose redirect has an absolute Location
#[AsEventListener(event: LogoutEvent::class, dispatcher: 'security.event_dispatcher.api', priority: 65)]
final class ApiLogoutResponseListener
{
    private const string HOME_PAGE_PATH = '/';

    public function __invoke(LogoutEvent $event): void
    {
        $event->setResponse(
            null === $event->getToken()
                ? new RedirectResponse(self::HOME_PAGE_PATH)
                : new Response(status: Response::HTTP_NO_CONTENT),
        );
    }
}
