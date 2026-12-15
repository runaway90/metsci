# MetSci — DevLog

## Пункт 1 — Безопасность (коммит d556d4a)

### Шифрование токенов в БД
- **`src/Attribute/Encrypted.php`** — PHP-атрибут `#[Encrypted]` для маркировки полей
- **`src/Doctrine/EncryptionSubscriber.php`** — Doctrine listener (AES-256-CBC, ключ = sha256(APP_SECRET))
  - `postLoad` → расшифровывает + синхронизирует UoW snapshot (нет phantom updates)
  - `prePersist` / `postPersist` → шифрует перед записью, расшифровывает после
  - `preUpdate` / `postUpdate` → то же для обновлений
  - Поддерживает `#[ORM\Embedded]` — рекурсивно сканирует embeddable-объекты
  - Legacy-значения (без префикса `enc:`) возвращаются как есть
- **`src/Entity/Project.php`** — `#[Encrypted]` добавлен к `jiraApiToken`, `teamsWebhookUrl`
- **`migrations/Version20261214000001.php`** — колонки `jira_api_token`, `teams_webhook_url` → TEXT

### Скрытие внутренних ошибок из API
- `PublisherController.php:155,178` — убран `$e->getMessage()`, generic-сообщение клиенту
- `CompareController.php:199,254` — то же

### Валидация дат
- `CheckpointController` — `createFromFormat('Y-m-d', ...)` вместо `new \DateTimeImmutable($input)`
- `ProjectController` — то же для `start_date` и `end_date`

### Rate limiting
- `symfony/rate-limiter` добавлен в `composer.json`; нужен `composer install` внутри Docker
- Конфиг ещё не написан — сделать после установки пакета

---

## Пункт 2 — Архитектура: Project God Object (коммит 170b168)

`Project.php` был 300 строк / 50+ полей. Вынесены 5 групп в Doctrine Embeddables.

### Новые классы (`src/Entity/Embeddable/`)

| Файл | Поля | Column prefix |
|---|---|---|
| `EmailNotificationConfig.php` | enabled, emails, onCheckpoint, onAnalysis, subjectPrefix, customMessage, customFooter, includeProjectInfo, includeManagerInfo | `notify_` |
| `SmsNotificationConfig.php` | enabled, phones, onCheckpoint, onAnalysis | `sms_` |
| `TeamsNotificationConfig.php` | enabled, webhookUrl `#[Encrypted]`, notifyOnCheckpoint, notifyOnAnalysis | `teams_` |
| `TelegramNotificationConfig.php` | enabled, chatId, onCheckpoint, onAnalysis | `telegram_` |
| `JiraIntegrationConfig.php` | enabled, url, projectKey, userEmail, apiToken `#[Encrypted]` | `jira_` |

Данные физически в таблице `projects` — **миграция не нужна**, prefix совпадает с существующими именами колонок.

### Project.php после рефакторинга
- 300 → 150 строк
- Доступ через `getSms()`, `getTeams()`, `getTelegram()`, `getEmail()`, `getJira()`
- Три bool соцсетей (`facebookEnabled`, `instagramEnabled`, `linkedinEnabled`) остались напрямую

### Обновлённые вызывающие места
- `ProjectController::saveSettings` — `$project->getSms()->setEnabled(...)` и т.д.
- `ProjectController::jiraTest`, `createJiraIssue`, `teamsTest`
- `CheckpointController::new`
- `AnalyzeCheckpointHandler::__invoke`
- `CompareController` — `getJira()->isEnabled()`, `getEmail()->getSubjectPrefix()`

### EncryptionSubscriber обновлён
- Метод `findEncryptedFields()` рекурсивно сканирует `#[ORM\Embedded]` свойства
- UoW key для embeddable: `"jira.apiToken"` (dot-notation)

---

---

## Пункт 3 — Дедупликация уведомлений (коммит ec798d7)

Логика 6 каналов уведомлений была продублирована в трёх местах:
- `CheckpointController::new` (11 service-параметров в сигнатуре метода)
- `AnalyzeCheckpointHandler::__invoke` (9 зависимостей в конструкторе)
- `NotificationDispatcher` (частично существовал)

### Создан `src/Service/NotificationDispatcher`
- `notifyCheckpointCreated(Checkpoint $checkpoint): void`
- `notifyAnalysisDone(Checkpoint $checkpoint, array $highlights = []): void`
- Инжектирует `UrlGeneratorInterface` для генерации абсолютного URL чекпоинта (Teams)
- 12 зависимостей — но они теперь только здесь, не размножаются

### Результат
| Файл | До | После |
|---|---|---|
| `CheckpointController::new` | 11 сервисных параметров + ~70 строк логики | 1 параметр, 1 вызов |
| `AnalyzeCheckpointHandler` | 11 зависимостей | 3 зависимости |

---

## Пункт 4 — Замена curl на HttpClientInterface (коммит a8ec356)

### Файлы переписаны
- `SmsNotificationService` — Twilio API (Basic Auth + form body)
- `TeamsNotificationService` — webhook (JSON POST)
- `TelegramNotificationService` — Bot API (JSON POST)
- `FacebookService` — Graph API (form body)
- `InstagramService` — два шага: create container + publish (form body × 2)
- `LinkedInService` — UGC Posts API (JSON + Bearer + X-Restli-Protocol-Version)
- `ProjectController::jiraTest` — GET с Basic Auth
- `ProjectController::createJiraIssue` — POST JSON с Basic Auth

### Паттерн
```php
$this->http->request('POST', $url, ['json' => $payload, 'timeout' => 10]);
// вместо curl_init / curl_setopt_array / curl_exec / curl_close
```

### Побочное
- `TeamsNotificationService::$appUrl` и метод `buildCheckpointUrl()` удалены — URL теперь генерирует `NotificationDispatcher` через `UrlGeneratorInterface`
- Соответствующий binding из `config/services.yaml` удалён
- Все сетевые ошибки теперь ловятся `catch (\Throwable)` и возвращают `false`/generic message

---

## Пункт 5 — N+1 запросы (коммит 6534789)

### Проблема
При запуске анализа чекпоинта `AnalyzeCheckpointHandler` вызывал `analyzePerValue()` для каждого ProjectValue. Внутри — тройной foreach: values → checkpoints → metricEntries. Каждый `$cp->getMetricEntries()` = отдельный SQL запрос. При 10 чекпоинтах / 5 values / 8 метриках — сотни запросов на один анализ.

### Решение A — ORM (1 запрос вместо N)
Добавлен `CheckpointRepository::loadProjectCheckpointsEager(Project $project): void`:
```php
SELECT c, e, m FROM Checkpoint c
LEFT JOIN c.metricEntries e
LEFT JOIN e.metric m
WHERE c.project = :project
```
Вызывается в `AnalyzeCheckpointHandler` **до** цикла анализа — прогревает Doctrine identity map. Все последующие обращения к коллекциям — из памяти, без SQL.

### Решение B — PHP O(1) lookup (убран O(n²) inner loop)
Добавлен `ClaudeAnalysisService::entryIndex(Checkpoint $cp): array` — строит `[metricId => MetricEntry]` один раз на чекпоинт. Все четыре `build*`-метода (`buildMetricHistory`, `buildAllMetricsHistory`, `buildFullProjectHistory`, `buildSingleMetricHistory`) обновлены: вместо `foreach getMetricEntries() { if id === }` — прямой `$entryIdx[$metric->getId()]`.

---

---

## Пункт 6 — Раздутые конструкторы (коммит 4c4d6e7)

### Анализ до рефакторинга
| Место | Зависимостей | Проблема |
|---|---|---|
| `NotificationDispatcher` | 12 | 5 config-репозиториев лежат не у своих владельцев |
| `PublisherController::socialPublish` | 8 (метод) | service + repo пара для каждой из 3 платформ |
| `PublisherController::socialNew/Edit` | +3 config repos | только чтобы показать `fbAvailable` во view |

### Решение: config repo переехали в сервисы

**Facebook/Instagram/LinkedIn** получили свои репозитории в конструкторе:
- `post(string $message): bool` — загружает конфиг внутри, не требует передачи снаружи
- `isAvailable(): bool` — один вызов вместо `findConfig() + isEnabled() + getPageId()`
- `notifyCheckpointCreated/Done` принимают `bool $projectEnabled` вместо config-объекта
- Внутренняя логика вынесена в `doPost(string $message, Config $cfg): bool`

**SmsNotificationService / TelegramNotificationService** получили свои репозитории:
- `notify*` принимают `SmsNotificationConfig` / `TelegramNotificationConfig` (embeddable) — project-level настройки
- Внутри: проверка `isEnabled()`, `isOnCheckpoint/Analysis()`, затем `findConfig()` для global config

### Итог
| Место | До | После |
|---|---|---|
| `NotificationDispatcher` | 12 deps | 7 deps |
| `PublisherController::socialPublish` | 8 params | 5 params + `match` вместо `switch` |
| `PublisherController::socialNew/Edit` | 3 config repos | 3 services (уже были нужны) |
| `AnalyzeCheckpointHandler` | — | 4 deps (улучшился ещё в п.3) |

---

---

## Дополнительные улучшения (коммит 2d0f20e)

### 1. AnthropicClient — двойной findActive() устранён
Создан `src/Service/AnthropicClient.php` — выделен HTTP-вызов + разрешение ключа/модели из `ClaudeAnalysisService`. Кеширует `findActive()` через `$loaded` флаг — один SQL запрос на весь lifecycle запроса вместо двух. `ClaudeAnalysisService` потерял ~200 строк, конструктор — 2 зависимости.

### 2. PublisherAiService — SRP для ClaudeAnalysisService
Создан `src/Service/PublisherAiService.php` с `generateScienceArticle()` и `generateSocialPost()`. `PublisherController` инжектирует его вместо `ClaudeAnalysisService`.

### 3. LoggerInterface во всех 6 нотификационных сервисах
Все `catch (\Throwable) { return false; }` заменены на логирование через `Psr\Log\LoggerInterface`. Провалы интеграций теперь видны в `var/log/`.

### 4. Rate limiting на AI-эндпоинтах
`config/packages/rate_limiter.yaml` — 20 запросов/минуту на пользователя (sliding window, `cache.app`). Применено к:
- `POST /compare/analyze`
- `POST /publisher/ai/article/{id}`
- `POST /publisher/ai/social/{id}`

### 5. N+1 в PublisherController
`ProjectRepository::findByUserWithCheckpoints()` — DQL с LEFT JOIN на checkpoints. Используется в `socialNew` и `socialEdit` вместо `findByUser()`.

### 6. Batch flush в AnalyzeCheckpointHandler
Все PROCESSING-записи создаются и сохраняются одним flush до начала анализа. Итог: N initial flush → 1. Flush после каждого результата сохранён для resilience.

### 7. Баг в SettingsController (введён в пункте 6 плана)
`FacebookService::post()` / `InstagramService::post()` / `LinkedInService::post()` стали безпараметрическими (загружают конфиг сами). Тест-методы Settings использовали старую сигнатуру с 2 аргументами — исправлено через `postWithConfig(string $message, XxxConfig $cfg): bool` (публичный метод, обходит репозиторий).

---

## Пункт 7 — Финальные улучшения (uncommitted)

### 1. ClaudeAnalysisService — исправлен фатальный баг
При рефакторинге была случайно потеряна строка `class ClaudeAnalysisService {`. Файл содержал `public const` прямо после `use`-блока — PHP fatal error. Восстановлено + rewrite файла.

### 2. PromptDefaults — выделены prompt-константы
Создан `src/Service/PromptDefaults.php` с 5 константами: `PER_VALUE`, `METRIC`, `TRENDS`, `CROSS_CUTTING`, `COMPARISON`.
- `ClaudeAnalysisService` обновлён: `self::DEFAULT_*` → `PromptDefaults::*`, старые `public const` удалены
- `ProjectController::show` обновлён: `ClaudeAnalysisService::DEFAULT_*` → `PromptDefaults::*`

### 3. PHP-enums для AiAnalysis
Созданы `src/Enum/AiAnalysisStatus.php` (Pending/Processing/Done/Failed) и `src/Enum/AiAnalysisType.php` (PerValue/CrossCutting).
- `AiAnalysis.php` — удалены строковые константы `STATUS_*` / `TYPE_*`, default `'pending'` как литерал
- `AnalyzeCheckpointHandler` — переведён на `AiAnalysisStatus::Processing->value` и т.д.
- `PublisherAiService` — переведён аналогично
- Колонки БД остаются `varchar` — миграция не нужна, Twig-шаблоны работают без изменений

### 4. entryIndex() кешируется по checkpoint ID
`ClaudeAnalysisService::$entryIndexCache = []` — повторные вызовы `entryIndex($cp)` с одним `$cp->getId()` возвращают уже построенную карту без перебора коллекции.

### 5. Rate limiting на всех AI-эндпоинтах
Добавлен лимит (тот же `ai_calls`, 20/мин) на:
- `MetricController::analyze` (`POST /projects/.../metrics/{id}/analyze`)
- `ProjectController::analyzeTrends` (`POST /projects/{id}/analyze-trends`)

### 6. Email в Twig-шаблон
Создан `templates/email/checkpoint_analysis.html.twig`.
`CompareController::buildEmailHtml` — 60 строк inline-HTML → `renderView(...)` с 7 переменными.

### 7. AnalyzeCheckpointHandler — защита от катастрофических сбоев
Весь блок анализа обёрнут во внешний `try/catch (\Throwable)`:
- Если что-то падает за пределами per-analysis try/catch (например flush, Doctrine connection) — все PROCESSING-записи переводятся в FAILED
- Handler делает `throw $e` для Messenger retry/DLQ

---

## Пункт 8 — Доработка Publisher + рефакторинг контроллеров

### 1. ArticleStatus / SocialPostStatus enums
Созданы `src/Enum/ArticleStatus.php` и `src/Enum/SocialPostStatus.php` (Draft/Published).
- `Article.php`, `SocialPost.php` — удалены строковые константы STATUS_*, default как литерал
- `PublisherController::publish` — `ArticleStatus::Draft->value` / `ArticleStatus::Published->value`
- `PublisherController::socialPublish` — `SocialPostStatus::Published->value`

### 2. CheckpointStatus enum
Создан `src/Enum/CheckpointStatus.php` (Pending/Processing/Done).
- `AnalyzeCheckpointHandler` — переведён на `CheckpointStatus::Done->value`

### 3. Пагинация в Publisher
- `ArticleRepository::findByUser` / `SocialPostRepository::findByUser` — добавлены `$limit`, `$offset`
- Добавлены `countByUser()` в оба репозитория
- `PublisherController::index` — `PER_PAGE = 20`, пагинация, передаёт `totalArticles`, `totalPosts`, `page`, `perPage`
- `templates/publisher/index.html.twig` — Prev/Next навигация для обеих вкладок

### 4. Валидация контента в Publisher
- `PublisherController` — `mb_strimwidth` на title (254), excerpt (500), content (200000) для статей
- `mb_strimwidth` на content (5000) для социальных постов в `socialNew()` и `socialEdit()`

### 5. SmtpMailer сервис
Создан `src/Service/SmtpMailer.php` с `isConfigured()` и `send()`.
- `CompareController::sendEmail` — использует `SmtpMailer` вместо inline SMTP
- `ProjectController::addMember` — переведён на `SmtpMailer`; inline HTML-тело заменено шаблоном `email/project_invitation.html.twig`
- Создан `templates/email/project_invitation.html.twig`

### 6. ProjectController → ProjectController + ProjectSettingsController
`ProjectController` (517 строк) разбит:
- `ProjectController` (~130 строк) — только CRUD: index, new, show, edit, delete, analyzeTrends
- `ProjectSettingsController` (~280 строк) — settings, integrations, Jira, Teams, team management (9 методов)
- Все имена маршрутов (`project_*`) сохранены без изменений

### 7. ProjectRepository::findByUserWithMetricData
Новый метод с DQL JOIN FETCH для `values`, `metrics`, `checkpoints`, `metricEntries`.
- `DashboardController::charts` — заменяет `findByUser` на `findByUserWithMetricData`

---

## Итого по всем пунктам

| # | Что | Коммит |
|---|---|---|
| 1 | Безопасность (шифрование, валидация, скрытие ошибок) | d556d4a |
| 2 | Project God Object → Embeddables | 170b168 |
| 3 | NotificationDispatcher — дедупликация уведомлений | ec798d7 |
| 4 | curl → HttpClientInterface (7 файлов) | a8ec356 |
| 5 | N+1 запросы — eager load + O(1) lookup | 6534789 |
| 6 | Раздутые конструкторы — config repos в сервисы | 4c4d6e7 |
| 7 | Финальные улучшения (enums, PromptDefaults, rate limit, email template, bug fix) | — |
| 8 | Publisher enums + пагинация + SmtpMailer + разбивка контроллера | f9993bc |
| 9 | OAuth, публичные страницы проектов, REST API + Webhooks | d5abbaf |

---

## Пункт 9 — OAuth, публичные страницы, REST API + Webhooks

### 1. OAuth (Google / GitHub)
Пакеты: `knpuniversity/oauth2-client-bundle`, `league/oauth2-google`, `league/oauth2-github`.
- `src/Security/GoogleAuthenticator.php` / `GitHubAuthenticator.php` — кастомные аутентификаторы (KnpU OAuth2Authenticator), создают пользователя при первом входе
- `src/Controller/OAuthController.php` — маршруты `/oauth/google`, `/oauth/github` и callback'и
- `config/packages/knpu_oauth2_client.yaml` — конфигурация клиентов
- `config/packages/security.yaml` — добавлены `custom_authenticators` в `main` firewall; `/oauth/` и `/p/` в `PUBLIC_ACCESS`
- `src/Entity/User.php` — поля `googleId`, `githubId` (nullable unique); `password` стал nullable
- `templates/auth/login.html.twig` — кнопки «Google» и «GitHub» с SVG-логотипами
- `.env` — переменные `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`

### 2. Публичные страницы проектов
- `src/Entity/Project.php` — поля `isPublic` (bool) и `slug` (varchar 255, unique nullable)
- `generateSlug()` — транслитерация кириллицы + slugify + проверка коллизий
- `src/Controller/ProjectSettingsController.php` — метод `savePublic()` (`POST /projects/{id}/public`): включает флаг, генерирует slug, принимает кастомный slug
- `src/Controller/PublicProjectController.php` — `GET /p/{slug}` без авторизации
- `templates/public/project.html.twig` — чистый шаблон: заголовок, ценности, 5 последних чекпоинтов с метриками и AI-инсайтом (cross_cutting), ссылка на MetSci

### 3. REST API
- `src/Entity/ApiToken.php` — id, user, name, tokenHash (SHA-256), scopes (json), createdAt, lastUsedAt
- `ApiToken::generate()` — статический factory, `mts_` + 32 случайных байта; plain token возвращается один раз
- `src/Repository/ApiTokenRepository.php` — `findByHash()`, `findByUser()`
- `src/Security/ApiTokenAuthenticator.php` — stateless, читает `Authorization: Bearer mts_...`, хеширует, ищет в БД, обновляет `lastUsedAt`
- `config/packages/security.yaml` — firewall `api` (pattern `^/api/`, stateless)
- `src/Controller/Api/V1/ProjectApiController.php`:
  - `GET /api/v1/projects` — список проектов пользователя
  - `GET /api/v1/projects/{id}` — проект с values и метриками
  - `GET /api/v1/projects/{id}/checkpoints` — список чекпоинтов
  - `POST /api/v1/projects/{id}/checkpoints` — создать чекпоинт
- `src/Controller/Api/V1/CheckpointApiController.php`:
  - `GET /api/v1/checkpoints/{id}` — чекпоинт с entries и AI-анализами
- `src/Controller/ApiSettingsController.php` — CRUD для токенов и вебхуков (`/settings/api`)
- `templates/settings/api.html.twig` — UI для управления токенами (create/revoke) и вебхуками (create/delete/toggle)
- Ссылка «API & Webhooks» добавлена в боковое меню

### 4. Webhooks
- `src/Entity/Webhook.php` — id, user, url, events (json), secret (nullable), isActive, createdAt, lastFiredAt, lastStatus
- `src/Repository/WebhookRepository.php` — `findActiveForEvent()`, `findByUser()`
- `src/Message/WebhookDeliveryMessage.php` — DTO: webhookId, event, payload
- `src/MessageHandler/WebhookDeliveryHandler.php` — HTTP POST на URL вебхука; добавляет заголовок `X-MetSci-Signature: sha256=<hmac>` если задан secret; обновляет `lastFiredAt` / `lastStatus`
- `src/Service/WebhookDispatcher.php` — `dispatchCheckpointCreated()` / `dispatchAnalysisDone()`; находит активные вебхуки пользователя и кидает `WebhookDeliveryMessage` в очередь
- `src/Service/NotificationDispatcher.php` — вызывает `WebhookDispatcher` в конце обоих методов notify
- `config/packages/messenger.yaml` — `WebhookDeliveryMessage` → transport `async`

### 5. Миграция
`migrations/Version20261214000002.php`:
- `users`: `password` → nullable; добавлены `google_id`, `github_id` (unique)
- `projects`: добавлены `is_public` (bool default false), `slug` (varchar unique nullable)
- Новые таблицы: `api_tokens`, `webhooks`

---

## Пункт 10 — Целевые значения метрик, 2FA, шаблоны проектов, комментарии к чекпоинтам

### 1. Целевые значения метрик
- `src/Entity/Metric.php` — добавлены поля `target` (`DECIMAL(15,4)` nullable) и `targetDirection` (`VARCHAR(10)`, default `'up'`)
- `getTargetProgress(?float $current): ?float` — возвращает `%` достижения цели
- Значения хранятся как строка, возвращаются как float через `getTarget()`

### 2. TOTP двухфакторная аутентификация
Пакеты: `scheb/2fa-bundle`, `scheb/2fa-totp`, `endroid/qr-code`
- `src/Entity/User.php` — добавлено поле `totpSecret` (nullable); реализован интерфейс `TwoFactorInterface`:
  - `isTotpAuthenticationEnabled()`, `getTotpAuthenticationUsername()`, `getTotpAuthenticationConfiguration()`
- `config/packages/scheb_2fa.yaml` — TOTP включён, issuer `MetSci`, кастомный шаблон `security/2fa.html.twig`
- `config/packages/security.yaml` — в `main` firewall добавлен блок `two_factor`; путь `/2fa` доступен через `IS_AUTHENTICATED_2FA_IN_PROGRESS`
- `src/Controller/TwoFactorController.php` — `/settings/2fa`:
  - `GET /settings/2fa` — показывает статус + QR для новых пользователей
  - `GET /settings/2fa/qr` — возвращает SVG QR-код (endroid/qr-code Builder)
  - `POST /settings/2fa/enable` — проверяет TOTP-код и сохраняет секрет
  - `POST /settings/2fa/disable` — проверяет текущий код и удаляет секрет
- `templates/security/2fa.html.twig` — форма ввода кода при входе
- `templates/settings/2fa.html.twig` — страница настройки: QR + ручной ключ + включение/выключение
- Ссылка «2FA» + индикатор состояния в нижней части sidebar

### 3. Шаблоны проектов
- `src/Service/ProjectTemplates.php` — 4 шаблона: `phd`, `clinical`, `software`, `agro`; каждый содержит массив `values` с метриками (имя, единица, цель, направление)
- `src/Controller/ProjectController.php::new()` — при POST считывает `template`, создаёт `ProjectValue` + `Metric` по шаблону
- `templates/project/new.html.twig` — сетка из 5 карточек (Blank + 4 шаблона) с JS-подсветкой выбранного

### 4. Комментарии к чекпоинтам
- `src/Entity/CheckpointComment.php` — поля: `checkpoint` (ManyToOne CASCADE), `author` (User), `content` (TEXT), `createdAt`
- `src/Repository/CheckpointCommentRepository.php` — `findByCheckpoint()` (ORDER BY createdAt ASC)
- `src/Controller/CheckpointCommentController.php` — JSON API:
  - `POST /checkpoints/{id}/comments` — создать (валидация длины ≤2000)
  - `DELETE /checkpoints/{id}/comments/{id}` — удалить (только автор или менеджер проекта)
- `src/Controller/CheckpointController.php::show()` — передаёт `comments` в шаблон
- `templates/checkpoint/show.html.twig` — панель комментариев: список + форма ввода через `<textarea>` (Enter = отправить, Shift+Enter = перенос); live добавление/удаление через fetch без перезагрузки страницы

### 5. Миграция
`migrations/Version20261214000003.php`:
- `metrics`: добавлены `target NUMERIC(15,4)`, `target_direction VARCHAR(10) DEFAULT 'up'`
- `users`: добавлено `totp_secret VARCHAR(255)`
- Новая таблица `checkpoint_comments` с FK на `checkpoints` (CASCADE) и `users`

### 6. Переход на PHP 8.4 в Docker
Пакеты `scheb/2fa-bundle` и `endroid/qr-code` требуют PHP ≥8.4. Обновлены Docker-образы:
- `Dockerfile` — `php:8.2-cli` → `php:8.4-cli` (dev stage), `php:8.2-fpm` → `php:8.4-fpm` (prod stage)
- Перестроены контейнеры `web` и `worker`

---

## Пункт 11 — REST API v1, Redis cache, webhook delivery history, CSV import, scheduler reminders (коммит 6e664ba)

### 1. REST API v1

**Projects** (`src/Controller/Api/V1/ProjectApiController.php`):
- `GET /api/v1/projects` — постраничный список (`{data, meta}`)
- `PATCH /api/v1/projects/{id}` — обновление title / description / charter / dates
- `DELETE /api/v1/projects/{id}` — удаление проекта
- `GET /api/v1/projects/{id}/checkpoints` — чекпоинты проекта (сортировка DESC)
- `POST /api/v1/projects/{id}/checkpoints` — создать чекпоинт

**Checkpoints** (`src/Controller/Api/V1/CheckpointApiController.php`):
- `PATCH /api/v1/checkpoints/{id}` — обновление title / notes / date
- `DELETE /api/v1/checkpoints/{id}` — удаление

**Metrics** (`src/Controller/Api/V1/MetricApiController.php`):
- `GET /api/v1/projects/{id}/metrics` — список активных метрик
- `GET /api/v1/metrics/{id}` — одна метрика
- `PATCH /api/v1/metrics/{id}` — name / unit / target / direction / isActive
- `GET /api/v1/checkpoints/{id}/entries` — записи метрик
- `PUT /api/v1/checkpoints/{id}/entries` — bulk-сохранение записей
- `POST /api/v1/checkpoints/{id}/import-csv` — импорт из CSV (колонки: `metric,value,comment`)

### 2. Redis cache
- `config/packages/cache.yaml` — пул `cache.analysis` (TTL 3600) и `cache.project_list` (TTL 300)
- `DashboardController::charts()` — результат оборачивается в `$cache->get()` с TTL 300 с; ключ `dashboard_charts_{userId}`

### 3. Webhook delivery history + retry
- `src/Entity/WebhookDelivery.php` — поля: webhook, event, httpStatus, success, errorMessage, attempt, createdAt; индекс по (webhook_id, created_at)
- `src/Repository/WebhookDeliveryRepository.php` — `findRecentByWebhook(limit=20)`
- `src/MessageHandler/WebhookDeliveryHandler.php` — логирует каждую попытку, retry до 3 раз с задержками 60 с → 300 с через `DelayStamp`
- `migrations/Version20261215000001.php` — создаёт таблицу `webhook_deliveries` с FK CASCADE
- `GET /settings/api/webhooks/{id}/deliveries` — JSON-эндпоинт (последние 20 доставок)
- `templates/settings/api.html.twig` — кнопка «History» на каждом webhook: раскрывает таблицу доставок inline без перезагрузки; обновлён API Reference

### 4. Scheduled checkpoint reminders
- `src/Scheduler/CheckpointReminderSchedule.php` — `#[AsSchedule('checkpoint_reminders')]`, cron `0 8 * * *`
- `src/Message/CheckpointReminderMessage.php` — DTO-маркер
- `src/MessageHandler/CheckpointReminderHandler.php` — находит проекты, у которых последний чекпоинт старше 7 дней; отправляет email менеджеру + дополнительным адресам через SmtpMailer
- `config/packages/messenger.yaml` — транспорт `scheduler_checkpoint_reminders: schedule://checkpoint_reminders`

---

## Анализ конкурентов (2026-12-15)

Ниша MetSci — между тяжёлыми ELN и general-purpose PM:

| Инструмент | Категория | Пересечение |
|---|---|---|
| **SciNote** (scinote.net) | Research ELN + PM | Проекты/задачи. Нет метрик, AI, нотификаций |
| **ResearchDock** (scholardock.com) | Research PM + milestones | Близко по структуре. Нет метрик, AI, Telegram |
| **Benchling** (benchling.com) | ELN + AI-анализ данных | AI-анализ пересекается. Нет чекпоинтов, publishing. От $15k/год |
| **Labguru** (labguru.com) | ELN + LIMS + agentic AI | AI-ассистент. Нет milestone-системы, соцсетей |
| **LabArchives** (labarchives.com) | Облачный ELN | Только документация. Free (1 GB), от $330/год |
| **Notion** | General PM | Гибкость. Нет метрик, science-domain, нотификаций |
| **Asana** | General PM | Milestones + Gantt. Нет метрик, AI-анализа |
| **ClickUp** | General PM + webhooks | Webhook-интеграции, цели. Нет science-фич |

**Уникальное позиционирование MetSci** — единственный инструмент, который одновременно закрывает:
1. Science-специфичные чекпоинты (не просто задачи)
2. Количественные метрики во времени с целевыми значениями
3. AI-анализ прогресса по данным чекпоинтов
4. Мульти-канальные нотификации (email + SMS + Telegram + webhook)
5. Publisher для научных статей и соцсетей
