<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectInvitation;
use App\Entity\ProjectMember;
use App\Repository\ProjectRepository;
use App\Repository\SmtpConfigRepository;
use App\Repository\UserRepository;
use App\Service\SmtpMailer;
use App\Service\TeamsNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/projects', name: 'project_')]
class ProjectSettingsController extends AbstractController
{
    // ── Prompts & Settings ────────────────────────────────────────────────────

    #[Route('/{id}/prompts', name: 'prompts_save', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function savePrompts(Project $project, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);

        $data = json_decode($request->getContent(), true);

        $project->setPerValuePrompt($data['perValuePrompt'] ?: null);
        $project->setCrossCuttingPrompt($data['crossCuttingPrompt'] ?: null);

        $em->flush();

        return $this->json(['ok' => true]);
    }

    #[Route('/{id}/settings', name: 'settings_save', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function saveSettings(Project $project, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);
        $d = json_decode($request->getContent(), true);

        if (array_key_exists('notifyEnabled', $d)) {
            $project->getEmail()->setEnabled((bool) $d['notifyEnabled']);
            $project->getEmail()->setEmails($d['notifyEmails'] ?? []);
            $project->getEmail()->setOnCheckpoint((bool) ($d['notifyOnCheckpoint'] ?? true));
            $project->getEmail()->setOnAnalysis((bool) ($d['notifyOnAnalysis'] ?? true));
            $project->getEmail()->setSubjectPrefix($d['notifySubjectPrefix'] ?: '[MetSci]');
            $project->getEmail()->setCustomMessage($d['notifyCustomMessage'] ?: null);
            $project->getEmail()->setCustomFooter($d['notifyCustomFooter'] ?: null);
            $project->getEmail()->setIncludeProjectInfo((bool) ($d['notifyIncludeProjectInfo'] ?? true));
            $project->getEmail()->setIncludeManagerInfo((bool) ($d['notifyIncludeManagerInfo'] ?? true));
        }

        if (array_key_exists('jiraEnabled', $d)) {
            $project->getJira()->setEnabled((bool) $d['jiraEnabled']);
            $project->getJira()->setUrl($d['jiraUrl'] ?: null);
            $project->getJira()->setProjectKey($d['jiraProjectKey'] ?: null);
            $project->getJira()->setUserEmail($d['jiraUserEmail'] ?: null);
            if (!empty($d['jiraApiToken'])) {
                $project->getJira()->setApiToken($d['jiraApiToken']);
            }
        }

        if (array_key_exists('smsEnabled', $d)) {
            $project->getSms()->setEnabled((bool) $d['smsEnabled']);
            $project->getSms()->setPhones($d['smsPhones'] ?? []);
            $project->getSms()->setOnCheckpoint((bool) ($d['smsOnCheckpoint'] ?? true));
            $project->getSms()->setOnAnalysis((bool) ($d['smsOnAnalysis'] ?? true));
        }

        if (array_key_exists('teamsEnabled', $d)) {
            $project->getTeams()->setEnabled((bool) $d['teamsEnabled']);
            $project->getTeams()->setWebhookUrl($d['teamsWebhookUrl'] ?: null);
            $project->getTeams()->setNotifyOnCheckpoint((bool) ($d['teamsNotifyOnCheckpoint'] ?? true));
            $project->getTeams()->setNotifyOnAnalysis((bool) ($d['teamsNotifyOnAnalysis'] ?? true));
        }

        if (array_key_exists('telegramEnabled', $d)) {
            $project->getTelegram()->setEnabled((bool) $d['telegramEnabled']);
            $project->getTelegram()->setChatId($d['telegramChatId'] ?: null);
            $project->getTelegram()->setOnCheckpoint((bool) ($d['telegramOnCheckpoint'] ?? true));
            $project->getTelegram()->setOnAnalysis((bool) ($d['telegramOnAnalysis'] ?? true));
        }

        if (array_key_exists('facebookEnabled', $d)) {
            $project->setFacebookEnabled((bool) $d['facebookEnabled']);
        }
        if (array_key_exists('instagramEnabled', $d)) {
            $project->setInstagramEnabled((bool) $d['instagramEnabled']);
        }
        if (array_key_exists('linkedinEnabled', $d)) {
            $project->setLinkedinEnabled((bool) $d['linkedinEnabled']);
        }

        $em->flush();
        return $this->json(['ok' => true]);
    }

    // ── Public page ───────────────────────────────────────────────────────────

    #[Route('/{id}/public', name: 'public_save', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function savePublic(Project $project, Request $request, EntityManagerInterface $em, ProjectRepository $projectRepo): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);
        $d = json_decode($request->getContent(), true);

        $enable = (bool) ($d['isPublic'] ?? false);
        $project->setIsPublic($enable);

        if ($enable && !$project->getSlug()) {
            $base = $project->generateSlug();
            $slug = $base;
            $i = 2;
            while ($projectRepo->findOneBy(['slug' => $slug])) {
                $slug = $project->generateSlug((string) $i++);
            }
            $project->setSlug($slug);
        }

        if (!empty($d['slug'])) {
            $newSlug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim($d['slug'])));
            if ($newSlug && $newSlug !== $project->getSlug()) {
                if ($projectRepo->findOneBy(['slug' => $newSlug])) {
                    return $this->json(['ok' => false, 'message' => 'This slug is already taken.']);
                }
                $project->setSlug($newSlug);
            }
        }

        $em->flush();

        $url = $enable ? $this->generateUrl('public_project', ['slug' => $project->getSlug()], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL) : null;
        return $this->json(['ok' => true, 'slug' => $project->getSlug(), 'url' => $url]);
    }

    // ── Jira ──────────────────────────────────────────────────────────────────

    #[Route('/{id}/jira-test', name: 'jira_test', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function jiraTest(Project $project, Request $request, HttpClientInterface $http): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);
        $d = json_decode($request->getContent(), true);

        $url     = rtrim($d['jiraUrl'] ?? $project->getJira()->getUrl() ?? '', '/');
        $email   = $d['jiraUserEmail'] ?? $project->getJira()->getUserEmail() ?? '';
        $token   = $d['jiraApiToken'] ?? $project->getJira()->getApiToken() ?? '';
        $projKey = $d['jiraProjectKey'] ?? $project->getJira()->getProjectKey() ?? '';

        if (!$url || !$email || !$token) {
            return $this->json(['ok' => false, 'message' => 'URL, email and API token are required.'], 400);
        }

        try {
            $response = $http->request('GET', "{$url}/rest/api/3/project/{$projKey}", [
                'auth_basic' => [$email, $token],
                'headers'    => ['Accept' => 'application/json'],
                'timeout'    => 8,
            ]);
            $code = $response->getStatusCode();
            if ($code === 200) {
                $name = $response->toArray(false)['name'] ?? $projKey;
                return $this->json(['ok' => true, 'message' => "Connected — project \"{$name}\" found."]);
            }
            if ($code === 401) {
                return $this->json(['ok' => false, 'message' => 'Authentication failed. Check email and API token.']);
            }
            if ($code === 404) {
                return $this->json(['ok' => false, 'message' => "Project key \"{$projKey}\" not found in Jira."]);
            }
            return $this->json(['ok' => false, 'message' => "Jira returned HTTP {$code}."]);
        } catch (\Throwable) {
            return $this->json(['ok' => false, 'message' => 'Connection error. Check the Jira URL.']);
        }
    }

    #[Route('/{id}/jira-issue', name: 'jira_issue', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function createJiraIssue(Project $project, Request $request, HttpClientInterface $http): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);

        if (!$project->getJira()->isEnabled() || !$project->getJira()->getUrl() || !$project->getJira()->getProjectKey()) {
            return $this->json(['ok' => false, 'message' => 'Jira is not configured for this project.'], 400);
        }

        $d         = json_decode($request->getContent(), true);
        $title     = mb_strimwidth(trim($d['title'] ?? ''), 0, 254, '…');
        $body      = trim($d['description'] ?? '');
        $sourceUrl = trim($d['sourceUrl'] ?? '');

        if (!$title) {
            return $this->json(['ok' => false, 'message' => 'Title is required.'], 400);
        }

        $jiraUrl = rtrim($project->getJira()->getUrl(), '/');
        $email   = $project->getJira()->getUserEmail();
        $token   = $project->getJira()->getApiToken();

        $descContent = [];
        if ($body) {
            $descContent[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $body]]];
        }
        if ($sourceUrl) {
            $descContent[] = ['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => 'Source: '],
                ['type' => 'text', 'text' => $sourceUrl, 'marks' => [['type' => 'link', 'attrs' => ['href' => $sourceUrl]]]],
            ]];
        }

        $payload = [
            'fields' => [
                'project'     => ['key' => $project->getJira()->getProjectKey()],
                'summary'     => $title,
                'description' => ['type' => 'doc', 'version' => 1, 'content' => $descContent ?: [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => ' ']]]]],
                'issuetype'   => ['name' => 'Task'],
            ],
        ];

        try {
            $response = $http->request('POST', "{$jiraUrl}/rest/api/3/issue", [
                'auth_basic' => [$email, $token],
                'json'       => $payload,
                'headers'    => ['Accept' => 'application/json'],
                'timeout'    => 10,
            ]);
            $code = $response->getStatusCode();
            $data = $response->toArray(false);
        } catch (\Throwable) {
            return $this->json(['ok' => false, 'message' => 'Connection error. Check the Jira URL.']);
        }

        if ($code === 201 && isset($data['key'])) {
            return $this->json([
                'ok'  => true,
                'key' => $data['key'],
                'url' => "{$jiraUrl}/browse/{$data['key']}",
            ]);
        }

        $msg = $data['errors'] ?? ($data['errorMessages'][0] ?? "Jira returned HTTP {$code}");
        if (is_array($msg)) $msg = implode('; ', $msg);
        return $this->json(['ok' => false, 'message' => $msg]);
    }

    // ── Teams ─────────────────────────────────────────────────────────────────

    #[Route('/{id}/teams-test', name: 'teams_test', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function teamsTest(Project $project, Request $request, TeamsNotificationService $teams): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);
        $d   = json_decode($request->getContent(), true);
        $url = trim($d['teamsWebhookUrl'] ?? $project->getTeams()->getWebhookUrl() ?? '');

        if (!$url) {
            return $this->json(['ok' => false, 'message' => 'Webhook URL is required.']);
        }

        $ok = $teams->send($url, [
            '@type'      => 'MessageCard',
            '@context'   => 'https://schema.org/extensions',
            'themeColor' => '4F46E5',
            'summary'    => 'MetSci Teams connection test',
            'text'       => '✅ MetSci → Teams connection is working. You will receive notifications here.',
        ]);

        return $this->json($ok
            ? ['ok' => true,  'message' => 'Test message sent successfully.']
            : ['ok' => false, 'message' => 'Webhook did not return a success response. Check the URL and try again.']
        );
    }

    // ── Team / Members ────────────────────────────────────────────────────────

    #[Route('/{id}/members', name: 'members_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addMember(
        Project $project,
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        SmtpConfigRepository $smtpRepo,
        SmtpMailer $mailer
    ): JsonResponse {
        $this->denyAccessUnlessGranted('manage', $project);

        $d     = json_decode($request->getContent(), true);
        $email = strtolower(trim($d['email'] ?? ''));
        $role  = in_array($d['role'] ?? '', ['viewer', 'editor']) ? $d['role'] : 'viewer';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['ok' => false, 'message' => 'Invalid email address.']);
        }

        // ── Existing user: add directly ──────────────────────────────────────
        $user = $userRepo->findOneBy(['email' => $email]);
        if ($user) {
            if ($user->getId() === $project->getManager()->getId()) {
                return $this->json(['ok' => false, 'message' => 'This user is already the project manager.']);
            }
            foreach ($project->getMembers() as $m) {
                if ($m->getUser()->getId() === $user->getId()) {
                    return $this->json(['ok' => false, 'message' => 'This user is already a project member.']);
                }
            }
            $member = (new ProjectMember())->setProject($project)->setUser($user)->setRole($role);
            $em->persist($member);
            $em->flush();
            return $this->json(['ok' => true, 'type' => 'added', 'member' => [
                'id'       => $member->getId(),
                'userId'   => $user->getId(),
                'name'     => $user->getFullName(),
                'email'    => $user->getEmail(),
                'role'     => $role,
                'initials' => mb_strtoupper(mb_substr($user->getFullName(), 0, 1)),
            ]]);
        }

        // ── New user: create invitation ──────────────────────────────────────
        foreach ($project->getInvitations() as $inv) {
            if ($inv->isPending() && strtolower($inv->getEmail()) === $email) {
                return $this->json(['ok' => false, 'message' => 'An invitation has already been sent to this email.']);
            }
        }

        $invitation = (new ProjectInvitation())->setProject($project)->setEmail($email)->setRole($role);
        $em->persist($invitation);
        $em->flush();

        $link = $this->generateUrl('invitation_accept', ['token' => $invitation->getToken()], UrlGeneratorInterface::ABSOLUTE_URL);

        $emailSent = false;
        $smtp = $smtpRepo->findConfig();
        if ($smtp && $mailer->isConfigured($smtp)) {
            try {
                $body = $this->renderView('email/project_invitation.html.twig', [
                    'project_title' => $project->getTitle(),
                    'role'          => $role,
                    'link'          => $link,
                ]);
                $mailer->send($smtp, $email, "[MetSci] You've been invited to {$project->getTitle()}", $body);
                $emailSent = true;
            } catch (\Throwable) {}
        }

        return $this->json([
            'ok'        => true,
            'type'      => 'invited',
            'emailSent' => $emailSent,
            'link'      => $emailSent ? null : $link,
            'invitation' => [
                'id'    => $invitation->getId(),
                'email' => $email,
                'role'  => $role,
            ],
        ]);
    }

    #[Route('/{id}/invitations/{invId}', name: 'invitations_cancel', methods: ['DELETE'], requirements: ['id' => '\d+', 'invId' => '\d+'])]
    public function cancelInvitation(Project $project, int $invId, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('manage', $project);
        foreach ($project->getInvitations() as $inv) {
            if ($inv->getId() === $invId && $inv->isPending()) {
                $em->remove($inv);
                $em->flush();
                return $this->json(['ok' => true]);
            }
        }
        return $this->json(['ok' => false, 'message' => 'Invitation not found.'], 404);
    }

    #[Route('/{id}/members/{userId}', name: 'members_update', methods: ['PATCH'], requirements: ['id' => '\d+', 'userId' => '\d+'])]
    public function updateMember(Project $project, int $userId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('manage', $project);

        $d    = json_decode($request->getContent(), true);
        $role = in_array($d['role'] ?? '', ['viewer', 'editor']) ? $d['role'] : null;
        if (!$role) {
            return $this->json(['ok' => false, 'message' => 'Invalid role.'], 400);
        }

        foreach ($project->getMembers() as $m) {
            if ($m->getUser()->getId() === $userId) {
                $m->setRole($role);
                $em->flush();
                return $this->json(['ok' => true]);
            }
        }

        return $this->json(['ok' => false, 'message' => 'Member not found.'], 404);
    }

    #[Route('/{id}/members/{userId}', name: 'members_remove', methods: ['DELETE'], requirements: ['id' => '\d+', 'userId' => '\d+'])]
    public function removeMember(Project $project, int $userId, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('manage', $project);

        foreach ($project->getMembers() as $m) {
            if ($m->getUser()->getId() === $userId) {
                $em->remove($m);
                $em->flush();
                return $this->json(['ok' => true]);
            }
        }

        return $this->json(['ok' => false, 'message' => 'Member not found.'], 404);
    }
}
