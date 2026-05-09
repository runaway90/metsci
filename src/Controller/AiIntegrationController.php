<?php

namespace App\Controller;

use App\Entity\AiIntegration;
use App\Repository\AiIntegrationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/ai-integrations', name: 'ai_integration_')]
#[IsGranted('ROLE_ADMIN')]
class AiIntegrationController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('ai/integrations.html.twig');
    }

    #[Route('/list', name: 'list', methods: ['GET'])]
    public function list(AiIntegrationRepository $repo): JsonResponse
    {
        return $this->json(array_map(
            fn(AiIntegration $i) => $this->serialize($i),
            $repo->findBy([], ['provider' => 'ASC'])
        ));
    }

    #[Route('', name: 'save', methods: ['POST'])]
    public function save(Request $request, AiIntegrationRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $provider = $data['provider'] ?? '';
        $model    = trim($data['selectedModel'] ?? '');
        $rawKey   = trim($data['apiKey'] ?? '');

        if (!$provider || !$model) {
            return $this->json(['error' => 'Provider and model are required'], 400);
        }

        $integration = $repo->findByProvider($provider) ?? new AiIntegration();
        $integration->setProvider($provider);
        $integration->setSelectedModel($model);

        // Only update key if user provided a real (non-masked) value
        if ($rawKey !== '' && !str_contains($rawKey, '•')) {
            $integration->setApiKey($rawKey);
        } elseif ($integration->getId() === null) {
            return $this->json(['error' => 'API key is required'], 400);
        }

        $em->persist($integration);
        $em->flush();

        return $this->json($this->serialize($integration));
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(AiIntegration $integration, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($integration);
        $em->flush();
        return $this->json(['ok' => true]);
    }

    #[Route('/{id}/activate', name: 'activate', methods: ['POST'])]
    public function activate(AiIntegration $integration, AiIntegrationRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        foreach ($repo->findAll() as $other) {
            $other->setIsActive(false);
        }
        $integration->setIsActive(true);
        $em->flush();

        return $this->json($this->serialize($integration));
    }

    #[Route('/{id}/deactivate', name: 'deactivate', methods: ['POST'])]
    public function deactivate(AiIntegration $integration, EntityManagerInterface $em): JsonResponse
    {
        $integration->setIsActive(false);
        $em->flush();
        return $this->json($this->serialize($integration));
    }

    #[Route('/{id}/test', name: 'test', methods: ['POST'])]
    public function test(AiIntegration $integration, EntityManagerInterface $em, HttpClientInterface $http): JsonResponse
    {
        try {
            $message = match ($integration->getProvider()) {
                'anthropic' => $this->testAnthropic($http, $integration->getApiKey(), $integration->getSelectedModel()),
                'openai'    => $this->testOpenAi($http, $integration->getApiKey(), $integration->getSelectedModel()),
                'google'    => $this->testGoogle($http, $integration->getApiKey(), $integration->getSelectedModel()),
                'github'    => $this->testGithub($http, $integration->getApiKey(), $integration->getSelectedModel()),
                default     => throw new \RuntimeException('Unknown provider'),
            };

            $integration->setLastStatus('ok');
            $integration->setLastStatusMessage($message);
        } catch (\Throwable $e) {
            $integration->setLastStatus('error');
            $integration->setLastStatusMessage($e->getMessage());
        }

        $integration->setLastTestedAt(new \DateTimeImmutable());
        $em->flush();

        return $this->json([
            'status'  => $integration->getLastStatus(),
            'message' => $integration->getLastStatusMessage(),
        ]);
    }

    // ── Test helpers ──────────────────────────────────────────────────────────

    private function testAnthropic(HttpClientInterface $http, string $key, string $model): string
    {
        $res = $http->request('POST', 'https://api.anthropic.com/v1/messages', [
            'headers' => [
                'x-api-key'         => $key,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'json' => [
                'model'      => $model,
                'max_tokens' => 10,
                'messages'   => [['role' => 'user', 'content' => 'Reply with: OK']],
            ],
        ]);

        $data = $res->toArray();
        return 'Connected · ' . ($data['model'] ?? $model);
    }

    private function testOpenAi(HttpClientInterface $http, string $key, string $model): string
    {
        $res = $http->request('POST', 'https://api.openai.com/v1/chat/completions', [
            'headers' => ['Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json'],
            'json'    => [
                'model'      => $model,
                'max_tokens' => 5,
                'messages'   => [['role' => 'user', 'content' => 'Reply: OK']],
            ],
        ]);

        $data = $res->toArray();
        return 'Connected · ' . ($data['model'] ?? $model);
    }

    private function testGoogle(HttpClientInterface $http, string $key, string $model): string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}";
        $res = $http->request('POST', $url, [
            'json' => ['contents' => [['parts' => [['text' => 'Reply: OK']]]]],
        ]);

        $res->toArray();
        return "Connected · {$model}";
    }

    private function testGithub(HttpClientInterface $http, string $key, string $model): string
    {
        $res = $http->request('POST', 'https://models.inference.ai.azure.com/chat/completions', [
            'headers' => ['Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json'],
            'json'    => [
                'model'      => $model,
                'max_tokens' => 5,
                'messages'   => [['role' => 'user', 'content' => 'Reply: OK']],
            ],
        ]);

        $res->toArray();
        return "Connected · {$model}";
    }

    // ── Serializer ────────────────────────────────────────────────────────────

    private function serialize(AiIntegration $i): array
    {
        return [
            'id'                => $i->getId(),
            'provider'          => $i->getProvider(),
            'maskedKey'         => $i->getMaskedKey(),
            'selectedModel'     => $i->getSelectedModel(),
            'isActive'          => $i->isActive(),
            'lastStatus'        => $i->getLastStatus(),
            'lastStatusMessage' => $i->getLastStatusMessage(),
            'lastTestedAt'      => $i->getLastTestedAt()?->format('d M Y, H:i'),
        ];
    }
}
