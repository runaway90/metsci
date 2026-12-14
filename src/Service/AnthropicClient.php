<?php

namespace App\Service;

use App\Repository\AiIntegrationRepository;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AnthropicClient
{
    private const FALLBACK_MODEL  = 'claude-sonnet-4-6';
    private const MAX_ATTEMPTS    = 3;
    private const RETRY_STATUSES  = [429, 500, 503, 529];

    private bool  $loaded = false;
    private mixed $active = null;

    public function __construct(
        private HttpClientInterface     $http,
        private AiIntegrationRepository $integrationRepo,
        private string                  $apiKey,
    ) {}

    public function call(string $prompt, int $maxTokens = 1024): array
    {
        $delay    = 1;
        $lastErr  = null;

        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            try {
                $response = $this->http->request('POST', 'https://api.anthropic.com/v1/messages', [
                    'headers' => [
                        'x-api-key'         => $this->resolvedKey(),
                        'anthropic-version' => '2023-06-01',
                        'content-type'      => 'application/json',
                    ],
                    'json' => [
                        'model'      => $this->resolvedModel(),
                        'max_tokens' => $maxTokens,
                        'messages'   => [['role' => 'user', 'content' => $prompt]],
                    ],
                    'timeout' => 60,
                ]);

                $code = $response->getStatusCode();

                if (in_array($code, self::RETRY_STATUSES, true) && $attempt < self::MAX_ATTEMPTS - 1) {
                    sleep($delay);
                    $delay *= 3;
                    continue;
                }

                $data = $response->toArray();
                $text = $data['content'][0]['text'] ?? '';

                if (preg_match('/\{.*\}/s', $text, $matches)) {
                    $decoded = json_decode($matches[0], true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }

                throw new \RuntimeException("Claude returned non-JSON response: {$text}");

            } catch (TransportExceptionInterface $e) {
                $lastErr = $e;
                if ($attempt < self::MAX_ATTEMPTS - 1) {
                    sleep($delay);
                    $delay *= 3;
                    continue;
                }
                throw $e;
            }
        }

        throw $lastErr ?? new \RuntimeException('Claude API call failed after retries.');
    }

    private function integration(): mixed
    {
        if (!$this->loaded) {
            $this->active = $this->integrationRepo->findActive();
            $this->loaded = true;
        }
        return $this->active;
    }

    private function resolvedKey(): string
    {
        $active = $this->integration();
        if ($active && $active->getProvider() === 'anthropic') {
            return $active->getApiKey();
        }
        return $this->apiKey;
    }

    private function resolvedModel(): string
    {
        $active = $this->integration();
        if ($active && $active->getProvider() === 'anthropic') {
            return $active->getSelectedModel();
        }
        return self::FALLBACK_MODEL;
    }
}
