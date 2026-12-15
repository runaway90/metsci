<?php

namespace App\Controller;

use App\Entity\PasswordResetToken;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\SmtpConfigRepository;
use App\Repository\UserRepository;
use App\Service\SmtpMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('PUBLIC_ACCESS')]
class PasswordResetController extends AbstractController
{
    #[Route('/forgot-password', name: 'password_forgot')]
    public function forgot(
        Request $request,
        UserRepository $userRepo,
        PasswordResetTokenRepository $tokenRepo,
        SmtpConfigRepository $smtpRepo,
        SmtpMailer $mailer,
        EntityManagerInterface $em
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('dashboard');
        }

        $sent  = false;
        $error = null;

        if ($request->isMethod('POST')) {
            $email = trim($request->request->get('email', ''));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                // Always show success to prevent user enumeration
                $user = $userRepo->findOneBy(['email' => $email]);
                if ($user) {
                    $smtp = $smtpRepo->findConfig();
                    if ($smtp && $smtp->isEnabled()) {
                        // Invalidate old tokens for this email
                        $tokenRepo->deleteExpiredTokens();

                        $token = new PasswordResetToken($email);
                        $em->persist($token);
                        $em->flush();

                        $resetUrl = $this->generateUrl(
                            'password_reset',
                            ['token' => $token->getToken()],
                            UrlGeneratorInterface::ABSOLUTE_URL
                        );

                        $html = $this->renderView('email/password_reset.html.twig', [
                            'resetUrl'  => $resetUrl,
                            'fullName'  => $user->getFullName(),
                            'expiresIn' => '1 hour',
                        ]);

                        try {
                            $mailer->send($smtp, $email, 'Reset your MetSci password', $html);
                        } catch (\Throwable) {
                            // Log silently — still show success to prevent enumeration
                        }
                    }
                }
                $sent = true;
            }
        }

        return $this->render('auth/forgot_password.html.twig', [
            'sent'  => $sent,
            'error' => $error,
        ]);
    }

    #[Route('/reset-password/{token}', name: 'password_reset')]
    public function reset(
        string $token,
        Request $request,
        PasswordResetTokenRepository $tokenRepo,
        UserRepository $userRepo,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('dashboard');
        }

        $resetToken = $tokenRepo->findValidToken($token);

        if (!$resetToken) {
            return $this->render('auth/reset_password_invalid.html.twig');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $password = $request->request->get('password', '');
            $confirm  = $request->request->get('confirm', '');

            if (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $user = $userRepo->findOneBy(['email' => $resetToken->getEmail()]);
                if ($user) {
                    $user->setPassword($hasher->hashPassword($user, $password));
                    $resetToken->markUsed();
                    $em->flush();

                    $this->addFlash('success', 'Password changed successfully. Please sign in.');
                    return $this->redirectToRoute('app_login');
                }
            }
        }

        return $this->render('auth/reset_password.html.twig', [
            'token' => $token,
            'error' => $error,
        ]);
    }
}
