<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/settings/2fa', name: 'settings_2fa_')]
class TwoFactorController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(TotpAuthenticatorInterface $totpAuth): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $qrCodeSvg = null;
        $tempSecret = null;

        if (!$user->isTotpAuthenticationEnabled()) {
            $tempSecret = $totpAuth->generateSecret();
        }

        return $this->render('settings/2fa.html.twig', [
            'enabled'    => $user->isTotpAuthenticationEnabled(),
            'tempSecret' => $tempSecret,
        ]);
    }

    #[Route('/qr', name: 'qr')]
    public function qr(Request $request, TotpAuthenticatorInterface $totpAuth): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $secret = $request->query->get('secret');
        if (!$secret) {
            throw $this->createNotFoundException();
        }

        $origSecret = $user->getTotpSecret();
        $user->setTotpSecret($secret);

        $uri = $totpAuth->getQRContent($user);

        $user->setTotpSecret($origSecret);

        $result = (new Builder(
            writer: new SvgWriter(),
            data: $uri,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 240,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        ))->build();

        return new Response($result->getString(), 200, ['Content-Type' => 'image/svg+xml']);
    }

    #[Route('/enable', name: 'enable', methods: ['POST'])]
    public function enable(Request $request, TotpAuthenticatorInterface $totpAuth, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->isTotpAuthenticationEnabled()) {
            return $this->redirectToRoute('settings_2fa_index');
        }

        $secret = $request->request->get('secret', '');
        $code   = $request->request->get('code', '');

        if (!$secret || !$code) {
            $this->addFlash('error', 'Secret and verification code are required.');
            return $this->redirectToRoute('settings_2fa_index');
        }

        $user->setTotpSecret($secret);

        if (!$totpAuth->checkCode($user, $code)) {
            $user->setTotpSecret(null);
            $this->addFlash('error', 'Invalid verification code. Please try again.');
            return $this->redirectToRoute('settings_2fa_index');
        }

        $em->flush();
        $this->addFlash('success', 'Two-factor authentication enabled.');
        return $this->redirectToRoute('settings_2fa_index');
    }

    #[Route('/disable', name: 'disable', methods: ['POST'])]
    public function disable(Request $request, TotpAuthenticatorInterface $totpAuth, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user->isTotpAuthenticationEnabled()) {
            return $this->redirectToRoute('settings_2fa_index');
        }

        $code = $request->request->get('code', '');

        if (!$code || !$totpAuth->checkCode($user, $code)) {
            $this->addFlash('error', 'Invalid verification code.');
            return $this->redirectToRoute('settings_2fa_index');
        }

        $user->setTotpSecret(null);
        $em->flush();

        $this->addFlash('success', 'Two-factor authentication disabled.');
        return $this->redirectToRoute('settings_2fa_index');
    }
}
