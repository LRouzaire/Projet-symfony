<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token
    ): ?Response {

        $user = $token->getUser();
        $roles = $user->getRoles();

        if (in_array('ROLE_ADMIN', $roles, true)) {
            $route = 'app_admin';
        } elseif (in_array('ROLE_ENTRAINEUR', $roles, true)) {
            $route = 'app_animateur';
        } elseif (in_array('ROLE_JOUEUR', $roles, true)) {
            $route = 'app_sportif';
        } else {
            throw new AccessDeniedException(
                'Aucun espace n’est associé à ce compte.'
            );
        }

        return new RedirectResponse(
            $this->urlGenerator->generate($route)
        );
    }
}
