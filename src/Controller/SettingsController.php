<?php

namespace App\Controller;

use App\Entity\FacebookConfig;
use App\Entity\InstagramConfig;
use App\Entity\LinkedInConfig;
use App\Entity\SmtpConfig;
use App\Entity\SmsConfig;
use App\Entity\TelegramConfig;
use App\Repository\FacebookConfigRepository;
use App\Repository\InstagramConfigRepository;
use App\Repository\LinkedInConfigRepository;
use App\Repository\SmtpConfigRepository;
use App\Repository\SmsConfigRepository;
use App\Repository\TelegramConfigRepository;
use App\Service\FacebookService;
use App\Service\InstagramService;
use App\Service\LinkedInService;
use App\Service\SmsNotificationService;
use App\Service\TelegramNotificationService;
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
    #[Route('/notifications', name: 'notifications')]
    public function notifications(SmtpConfigRepository $smtpRepo, SmsConfigRepository $smsRepo, TelegramConfigRepository $telegramRepo): Response
    {
        return $this->render('settings/notifications.html.twig', [
            'smtp'     => $smtpRepo->findConfig()     ?? new SmtpConfig(),
            'sms'      => $smsRepo->findConfig()       ?? new SmsConfig(),
            'telegram' => $telegramRepo->findConfig()  ?? new TelegramConfig(),
        ]);
    }

    #[Route('/email', name: 'email')]
    public function email(): Response
    {
        return $this->redirectToRoute('settings_notifications');
    }

    #[Route('/sms', name: 'sms')]
    public function smsRedirect(): Response
    {
        return $this->redirectToRoute('settings_notifications', ['#' => 'sms']);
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

    #[Route('/sms/save', name: 'sms_save', methods: ['POST'])]
    public function smsSave(Request $request, SmsConfigRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new SmsConfig();

        $cfg->setEnabled((bool) ($d['enabled'] ?? false));
        $cfg->setTwilioSid($d['twilioSid'] ?: null);
        $cfg->setFromNumber($d['fromNumber'] ?: null);
        if (!empty($d['twilioToken'])) {
            $cfg->setTwilioToken($d['twilioToken']);
        }

        if ($cfg->getId() === null) {
            $em->persist($cfg);
        }
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/sms/test', name: 'sms_test', methods: ['POST'])]
    public function smsTest(Request $request, SmsConfigRepository $repo, SmsNotificationService $sms): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new SmsConfig();

        $sid   = $d['twilioSid']   ?? $cfg->getTwilioSid()   ?? '';
        $token = $d['twilioToken'] ?? $cfg->getTwilioToken() ?? '';
        $from  = $d['fromNumber']  ?? $cfg->getFromNumber()  ?? '';
        $to    = trim($d['testTo'] ?? '');

        if (!$sid || !$token || !$from) {
            return $this->json(['ok' => false, 'message' => 'Account SID, Auth Token and From number are required.']);
        }
        if (!$to) {
            return $this->json(['ok' => false, 'message' => 'Recipient phone number is required.']);
        }

        $testCfg = new SmsConfig();
        $testCfg->setEnabled(true);
        $testCfg->setTwilioSid($sid);
        $testCfg->setTwilioToken($token);
        $testCfg->setFromNumber($from);

        $ok = $sms->send($to, 'MetSci: test message — SMS notifications are working.', $testCfg);

        return $this->json($ok
            ? ['ok' => true,  'message' => "Test SMS sent to {$to}."]
            : ['ok' => false, 'message' => 'Twilio returned an error. Check your credentials and phone numbers.']
        );
    }

    #[Route('/telegram/save', name: 'telegram_save', methods: ['POST'])]
    public function telegramSave(Request $request, TelegramConfigRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new TelegramConfig();

        $cfg->setEnabled((bool) ($d['enabled'] ?? false));
        if (!empty($d['botToken'])) {
            $cfg->setBotToken($d['botToken']);
        }

        if ($cfg->getId() === null) {
            $em->persist($cfg);
        }
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/telegram/test', name: 'telegram_test', methods: ['POST'])]
    public function telegramTest(Request $request, TelegramConfigRepository $repo, TelegramNotificationService $telegram): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new TelegramConfig();

        $token  = $d['botToken'] ?? $cfg->getBotToken() ?? '';
        $chatId = trim($d['testChatId'] ?? '');

        if (!$token) {
            return $this->json(['ok' => false, 'message' => 'Bot token is required.']);
        }
        if (!$chatId) {
            return $this->json(['ok' => false, 'message' => 'Chat ID is required for the test.']);
        }

        $testCfg = new TelegramConfig();
        $testCfg->setEnabled(true);
        $testCfg->setBotToken($token);

        $ok = $telegram->send($chatId, 'MetSci: test message — Telegram notifications are working.', $testCfg);

        return $this->json($ok
            ? ['ok' => true,  'message' => "Test message sent to chat {$chatId}."]
            : ['ok' => false, 'message' => 'Telegram returned an error. Check your bot token and chat ID.']
        );
    }

    #[Route('/social', name: 'social')]
    public function social(FacebookConfigRepository $facebookRepo, InstagramConfigRepository $instagramRepo, LinkedInConfigRepository $linkedinRepo): Response
    {
        return $this->render('settings/social.html.twig', [
            'facebook'  => $facebookRepo->findConfig()  ?? new FacebookConfig(),
            'instagram' => $instagramRepo->findConfig() ?? new InstagramConfig(),
            'linkedin'  => $linkedinRepo->findConfig()  ?? new LinkedInConfig(),
        ]);
    }

    #[Route('/facebook/save', name: 'facebook_save', methods: ['POST'])]
    public function facebookSave(Request $request, FacebookConfigRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new FacebookConfig();

        $cfg->setEnabled((bool) ($d['enabled'] ?? false));
        $cfg->setPageId($d['pageId'] ?: null);
        $cfg->setPostOnCheckpoint((bool) ($d['postOnCheckpoint'] ?? true));
        $cfg->setPostOnAnalysis((bool) ($d['postOnAnalysis'] ?? true));
        if (!empty($d['pageAccessToken'])) {
            $cfg->setPageAccessToken($d['pageAccessToken']);
        }

        if ($cfg->getId() === null) {
            $em->persist($cfg);
        }
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/facebook/test', name: 'facebook_test', methods: ['POST'])]
    public function facebookTest(Request $request, FacebookConfigRepository $repo, FacebookService $facebook): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new FacebookConfig();

        $pageId = $d['pageId'] ?? $cfg->getPageId() ?? '';
        $token  = $d['pageAccessToken'] ?? $cfg->getPageAccessToken() ?? '';

        if (!$pageId || !$token) {
            return $this->json(['ok' => false, 'message' => 'Page ID and Page Access Token are required.']);
        }

        $testCfg = new FacebookConfig();
        $testCfg->setEnabled(true);
        $testCfg->setPageId($pageId);
        $testCfg->setPageAccessToken($token);

        $ok = $facebook->postWithConfig('MetSci: test post — Facebook integration is working. 🚀', $testCfg);

        return $this->json($ok
            ? ['ok' => true,  'message' => "Test post published to page {$pageId}."]
            : ['ok' => false, 'message' => 'Facebook API returned an error. Check your Page ID and Access Token.']
        );
    }

    #[Route('/instagram/save', name: 'instagram_save', methods: ['POST'])]
    public function instagramSave(Request $request, InstagramConfigRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new InstagramConfig();

        $cfg->setEnabled((bool) ($d['enabled'] ?? false));
        $cfg->setIgUserId($d['igUserId'] ?: null);
        $cfg->setDefaultImageUrl($d['defaultImageUrl'] ?: null);
        $cfg->setPostOnCheckpoint((bool) ($d['postOnCheckpoint'] ?? true));
        $cfg->setPostOnAnalysis((bool) ($d['postOnAnalysis'] ?? true));
        if (!empty($d['pageAccessToken'])) {
            $cfg->setPageAccessToken($d['pageAccessToken']);
        }

        if ($cfg->getId() === null) {
            $em->persist($cfg);
        }
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/instagram/test', name: 'instagram_test', methods: ['POST'])]
    public function instagramTest(Request $request, InstagramConfigRepository $repo, InstagramService $instagram): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new InstagramConfig();

        $igUserId     = $d['igUserId']        ?? $cfg->getIgUserId()        ?? '';
        $token        = $d['pageAccessToken'] ?? $cfg->getPageAccessToken() ?? '';
        $defaultImage = $d['defaultImageUrl'] ?? $cfg->getDefaultImageUrl() ?? '';

        if (!$igUserId || !$token) {
            return $this->json(['ok' => false, 'message' => 'Instagram Account ID and Page Access Token are required.']);
        }
        if (!$defaultImage) {
            return $this->json(['ok' => false, 'message' => 'Default image URL is required — Instagram feed posts must have an image.']);
        }

        $testCfg = new InstagramConfig();
        $testCfg->setEnabled(true);
        $testCfg->setIgUserId($igUserId);
        $testCfg->setPageAccessToken($token);
        $testCfg->setDefaultImageUrl($defaultImage);

        $ok = $instagram->postWithConfig('MetSci: test post — Instagram integration is working. 🚀 #MetSci', $testCfg);

        return $this->json($ok
            ? ['ok' => true,  'message' => "Test post published to Instagram account {$igUserId}."]
            : ['ok' => false, 'message' => 'Instagram API returned an error. Check your Account ID, token, and image URL.']
        );
    }

    #[Route('/linkedin/save', name: 'linkedin_save', methods: ['POST'])]
    public function linkedinSave(Request $request, LinkedInConfigRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new LinkedInConfig();

        $cfg->setEnabled((bool) ($d['enabled'] ?? false));
        $cfg->setOrganizationId($d['organizationId'] ?: null);
        $cfg->setPostOnCheckpoint((bool) ($d['postOnCheckpoint'] ?? true));
        $cfg->setPostOnAnalysis((bool) ($d['postOnAnalysis'] ?? true));
        if (!empty($d['accessToken'])) {
            $cfg->setAccessToken($d['accessToken']);
        }

        if ($cfg->getId() === null) {
            $em->persist($cfg);
        }
        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/linkedin/test', name: 'linkedin_test', methods: ['POST'])]
    public function linkedinTest(Request $request, LinkedInConfigRepository $repo, LinkedInService $linkedin): JsonResponse
    {
        $d   = json_decode($request->getContent(), true);
        $cfg = $repo->findConfig() ?? new LinkedInConfig();

        $orgId = $d['organizationId'] ?? $cfg->getOrganizationId() ?? '';
        $token = $d['accessToken']    ?? $cfg->getAccessToken()    ?? '';

        if (!$orgId || !$token) {
            return $this->json(['ok' => false, 'message' => 'Organization ID and Access Token are required.']);
        }

        $testCfg = new LinkedInConfig();
        $testCfg->setEnabled(true);
        $testCfg->setOrganizationId($orgId);
        $testCfg->setAccessToken($token);

        $ok = $linkedin->postWithConfig('MetSci: test post — LinkedIn integration is working. 🚀 #MetSci', $testCfg);

        return $this->json($ok
            ? ['ok' => true,  'message' => "Test post published to organization {$orgId}."]
            : ['ok' => false, 'message' => 'LinkedIn API returned an error. Check your Organization ID and Access Token.']
        );
    }
}
