<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Priority 7: right after the security firewall (8), which has already authenticated the user
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
final readonly class RedirectAdminToAdminLoginListener
{
    private const string ADMIN_LOGIN_PATH = '/admin/login';
    private const string REGISTRATION_PATH = '/api/auth/register';

    public function __construct(
        private Security $security,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if ('api' !== $this->security->getFirewallConfig($request)?->getName()) {
            return;
        }

        if (self::REGISTRATION_PATH === $request->getPathInfo()) {
            return;
        }

        $user = $this->security->getUser();

        if ($user instanceof User && $user->isAdmin()) {
            $event->setResponse(new RedirectResponse(self::ADMIN_LOGIN_PATH));
        }
    }
}
