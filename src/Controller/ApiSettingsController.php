<?php

namespace App\Controller;

use App\Entity\ApiToken;
use App\Entity\Webhook;
use App\Repository\ApiTokenRepository;
use App\Repository\WebhookDeliveryRepository;
use App\Repository\WebhookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/settings/api', name: 'settings_api_')]
#[IsGranted('ROLE_USER')]
class ApiSettingsController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ApiTokenRepository $tokenRepo, WebhookRepository $webhookRepo): Response
    {
        $user = $this->getUser();
        return $this->render('settings/api.html.twig', [
            'tokens'   => $tokenRepo->findByUser($user),
            'webhooks' => $webhookRepo->findByUser($user),
        ]);
    }

    // ── API Tokens ────────────────────────────────────────────────────────────

    #[Route('/tokens', name: 'token_create', methods: ['POST'])]
    public function createToken(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $d      = json_decode($request->getContent(), true) ?? [];
        $name   = mb_strimwidth(trim($d['name'] ?? ''), 0, 100, '…');
        $scopes = array_intersect($d['scopes'] ?? ['read'], ['read', 'write']);

        if (!$name) {
            return $this->json(['ok' => false, 'message' => 'Name is required.'], 422);
        }

        $token = ApiToken::generate($this->getUser(), $name, $scopes ?: ['read']);
        $em->persist($token);
        $em->flush();

        return $this->json([
            'ok'    => true,
            'id'    => $token->getId(),
            'name'  => $token->getName(),
            'token' => $token->getPlainToken(),
        ]);
    }

    #[Route('/tokens/{id}', name: 'token_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function deleteToken(int $id, ApiTokenRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $token = $repo->find($id);
        if (!$token || $token->getUser()->getId() !== $this->getUser()->getId()) {
            return $this->json(['ok' => false], 404);
        }
        $em->remove($token);
        $em->flush();
        return $this->json(['ok' => true]);
    }

    // ── Webhooks ──────────────────────────────────────────────────────────────

    #[Route('/webhooks', name: 'webhook_create', methods: ['POST'])]
    public function createWebhook(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $d      = json_decode($request->getContent(), true) ?? [];
        $url    = trim($d['url'] ?? '');
        $events = array_intersect(
            $d['events'] ?? [Webhook::EVENT_CHECKPOINT_CREATED, Webhook::EVENT_ANALYSIS_DONE],
            [Webhook::EVENT_CHECKPOINT_CREATED, Webhook::EVENT_ANALYSIS_DONE]
        );

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return $this->json(['ok' => false, 'message' => 'Invalid URL.'], 422);
        }
        if (empty($events)) {
            return $this->json(['ok' => false, 'message' => 'Select at least one event.'], 422);
        }

        $webhook = new Webhook();
        $webhook->setUser($this->getUser());
        $webhook->setUrl($url);
        $webhook->setEvents(array_values($events));
        $webhook->setSecret(!empty($d['secret']) ? $d['secret'] : null);
        $em->persist($webhook);
        $em->flush();

        return $this->json(['ok' => true, 'id' => $webhook->getId()]);
    }

    #[Route('/webhooks/{id}', name: 'webhook_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function deleteWebhook(int $id, WebhookRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $webhook = $repo->find($id);
        if (!$webhook || $webhook->getUser()->getId() !== $this->getUser()->getId()) {
            return $this->json(['ok' => false], 404);
        }
        $em->remove($webhook);
        $em->flush();
        return $this->json(['ok' => true]);
    }

    #[Route('/webhooks/{id}/toggle', name: 'webhook_toggle', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function toggleWebhook(int $id, WebhookRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $webhook = $repo->find($id);
        if (!$webhook || $webhook->getUser()->getId() !== $this->getUser()->getId()) {
            return $this->json(['ok' => false], 404);
        }
        $webhook->setIsActive(!$webhook->isActive());
        $em->flush();
        return $this->json(['ok' => true, 'isActive' => $webhook->isActive()]);
    }

    #[Route('/webhooks/{id}/deliveries', name: 'webhook_deliveries', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function webhookDeliveries(int $id, WebhookRepository $repo, WebhookDeliveryRepository $deliveryRepo): JsonResponse
    {
        $webhook = $repo->find($id);
        if (!$webhook || $webhook->getUser()->getId() !== $this->getUser()->getId()) {
            return $this->json(['ok' => false], 404);
        }

        $deliveries = $deliveryRepo->findRecentByWebhook($webhook, 20);
        $data = array_map(fn($d) => [
            'id'          => $d->getId(),
            'event'       => $d->getEvent(),
            'httpStatus'  => $d->getHttpStatus(),
            'success'     => $d->isSuccess(),
            'errorMessage'=> $d->getErrorMessage(),
            'attempt'     => $d->getAttempt(),
            'createdAt'   => $d->getCreatedAt()->format('Y-m-d H:i:s'),
        ], $deliveries);

        return $this->json(['ok' => true, 'deliveries' => $data]);
    }
}
