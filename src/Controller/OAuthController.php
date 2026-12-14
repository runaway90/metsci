<?php

namespace App\Controller;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

class OAuthController extends AbstractController
{
    #[Route('/oauth/google', name: 'oauth_google_start')]
    public function googleStart(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry->getClient('google')->redirect(['email', 'profile'], []);
    }

    #[Route('/oauth/google/callback', name: 'oauth_google_callback')]
    public function googleCallback(): never
    {
        throw new \LogicException('Handled by GoogleAuthenticator.');
    }

    #[Route('/oauth/github', name: 'oauth_github_start')]
    public function githubStart(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry->getClient('github')->redirect(['user:email'], []);
    }

    #[Route('/oauth/github/callback', name: 'oauth_github_callback')]
    public function githubCallback(): never
    {
        throw new \LogicException('Handled by GitHubAuthenticator.');
    }
}
