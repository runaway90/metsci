<?php

namespace App\Controller;

use App\Entity\SmtpConfig;
use App\Repository\SmtpConfigRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/settings', name: 'settings_')]
#[IsGranted('ROLE_ADMIN')]
class SettingsController extends AbstractController
{
    #[Route('/email', name: 'email')]
    public function email(SmtpConfigRepository $repo): Response
    {
        $cfg = $repo->findConfig() ?? new SmtpConfig();

        return $this->render('settings/email.html.twig', [
            'cfg' => $cfg,
        ]);
    }

    #[Route('/email/save', name: 'email_save', methods: ['POST'])]
    public function emailSave(Request $request, SmtpConfigRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new SmtpConfig();

        $cfg->setEnabled((bool) ($d['enabled'] ?? false));
        $cfg->setHost($d['host'] ?: null);
        $cfg->setPort((int) ($d['port'] ?? 587) ?: 587);
        $cfg->setEncryption($d['encryption'] ?? 'tls');
        $cfg->setUsername($d['username'] ?: null);
        $cfg->setFromEmail($d['fromEmail'] ?: null);
        $cfg->setFromName($d['fromName'] ?: null);
        if (!empty($d['password'])) {
            $cfg->setPassword($d['password']);
        }

        if ($cfg->getId() === null) {
            $em->persist($cfg);
        }
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/email/test', name: 'email_test', methods: ['POST'])]
    public function emailTest(Request $request, SmtpConfigRepository $repo): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new SmtpConfig();

        $host     = $d['host']      ?? $cfg->getHost() ?? '';
        $port     = (int) ($d['port'] ?? $cfg->getPort() ?? 587);
        $username = $d['username']  ?? $cfg->getUsername() ?? '';
        $password = $d['password']  ?? $cfg->getPassword() ?? '';
        $enc      = $d['encryption'] ?? $cfg->getEncryption() ?? 'tls';
        $from     = $d['fromEmail'] ?? $cfg->getFromEmail() ?? '';
        $to       = $d['testTo']    ?? $from;

        if (!$host || !$from || !$to) {
            return $this->json(['ok' => false, 'message' => 'Host, From email and recipient are required.']);
        }

        $prefix = match ($enc) {
            'ssl'  => 'ssl',
            'tls'  => 'tls',
            default => '',
        };
        $socket = ($prefix ? "{$prefix}://" : '') . $host;

        $fp = @fsockopen($socket, $port, $errno, $errstr, 5);
        if (!$fp) {
            return $this->json(['ok' => false, 'message' => "Cannot connect to {$host}:{$port} — {$errstr}"]);
        }

        $banner = fgets($fp, 256);
        fclose($fp);

        if (str_starts_with(trim($banner), '220')) {
            return $this->json(['ok' => true, 'message' => "Connected to {$host}:{$port} — server responded: " . trim($banner)]);
        }

        return $this->json(['ok' => false, 'message' => "Unexpected server response: " . trim($banner)]);
    }
}
