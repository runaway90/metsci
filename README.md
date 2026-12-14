# MetSci

Scientific project management platform with AI-driven analysis, multi-channel notifications, and automated content generation.

© All rights reserved. Commercial and scientific use of this project is **prohibited**.

---

## Overview

MetSci helps research teams track measurable progress across projects. Each project has a set of **values** (objectives) with **metrics**, recorded at regular **checkpoints**. After each checkpoint, Claude AI analyzes trends, identifies risks, and generates written content — research articles and social media posts — from the collected data.

---

## Feature Map

### Projects

- Create and manage multiple research projects with title, description, project charter, and start/end dates
- Invite collaborators via email link; assign roles — **viewer** (read-only) or **editor** (full write access)
- Project manager has full ownership; members can be promoted, demoted, or removed at any time
- Each project has independent configuration for notifications, integrations, and AI prompts

### Values & Metrics

- Define **values** — the key objectives a project tracks (e.g. "Publication output", "Team efficiency")
- Each value holds one or more **metrics** with a name, unit of measurement, and optional description
- Values and metrics can be pre-defined in a shared **catalog** and reused across projects; system-provided entries are read-only

### Checkpoints

- A checkpoint captures the state of a project at a point in time: date, notes, and metric readings
- Metric values are entered per checkpoint with optional per-entry comments
- Multiple checkpoints form a time series that powers trend analysis and comparisons

### AI Analysis (Claude)

All AI calls are rate-limited (20 req/min per user) and routed through the active integration configured in Settings.

| Type | Trigger | Output |
|---|---|---|
| **Per-value** | Async after checkpoint submit | Trend analysis, future outlook, metric quality — one result per value |
| **Cross-cutting** | Async after checkpoint submit | Contradictions, scientific value, practical value, team collaboration, PM satisfaction |
| **Metric trend** | Manual, per metric | Trend direction, forecast, recommended action |
| **Project trends** | Manual, per project | Key trends, concerns, recommendations, overall assessment |
| **Checkpoint comparison** | Manual in Compare view | Summary, highlights, concerns, recommendations for a selected metric delta |

Per-value and cross-cutting analyses run asynchronously via RabbitMQ. While processing, checkpoint status transitions: *pending* → *processing* → *done*. Each `AiAnalysis` record is independently marked done or failed; a worker crash marks all stuck records as failed and re-queues the message for retry.

Custom prompts can be set per project to override the default Claude templates for per-value and cross-cutting analysis.

### Compare

- Select any two checkpoints from the same project and view metric deltas side by side
- Filter to specific metrics for focused analysis
- Ask Claude to interpret the deltas (rate-limited)
- Email the comparison report (metric table + AI analysis) to any recipient using the configured SMTP server

### Publisher

**Science articles**

- Write articles manually or generate a full draft (abstract, introduction, methodology, results, discussion, conclusion) from the project's checkpoint history and completed AI analyses
- Articles have draft/published status and an optional excerpt for listing pages

**Social media posts**

- Write social posts manually or generate a 400–600 character post from the latest checkpoint data
- Select one or more target platforms (Facebook, Instagram, LinkedIn) and publish in one click
- Link a post to a specific checkpoint for context
- Publish results (per platform success/failure) are stored with the post

### Notifications

Notifications fire on two events: **checkpoint created** and **analysis completed**.

| Channel | Config level | Notes |
|---|---|---|
| Email (SMTP) | Global + per-project | Custom subject prefix, message, footer; optionally include project/manager info |
| SMS (Twilio) | Global + per-project | Per-project enable toggle |
| Telegram | Global + per-project | Per-project enable toggle |
| Microsoft Teams | Per-project webhook | Webhook URL encrypted at rest |
| Facebook | Global credentials | Per-project enable flag |
| Instagram | Global credentials | Per-project enable flag |
| LinkedIn | Global credentials | Per-project enable flag |

### Reporting

Generate a PDF report covering project info, values, metrics, all checkpoints with their entries, and AI analysis results.

### Catalog

Shared library of values and metrics that can be attached to any project. System entries are locked; users can add custom entries.

### Admin Settings

Access restricted to `ROLE_ADMIN`.

**AI Integrations** (`/ai-integrations`)
- Register API keys for Anthropic, OpenAI, Google, or GitHub Copilot providers
- API keys are encrypted at rest (AES-256-CBC)
- One integration is active at a time; others can be tested without activating

**Notifications** (`/settings/notifications`)
- Configure global SMTP server (host, port, encryption, credentials, from address)
- Configure global Twilio account (SID, auth token, from number)
- Configure global Telegram bot token and default chat ID

**Social media** (`/settings/social`)
- Configure Facebook page access token and page ID
- Configure Instagram account credentials
- Configure LinkedIn OAuth token and author URN

---

## Architecture

### Stack

| Layer | Technology |
|---|---|
| Framework | Symfony 7.4 (PHP 8.2) |
| ORM | Doctrine ORM 3.6 + Migrations |
| Database | PostgreSQL 16 |
| Queue | RabbitMQ 3 (AMQP) |
| Cache | Redis 7 |
| Auth | JWT (lexik/jwt-authentication-bundle) |
| HTTP client | Symfony HttpClient |
| Email | Symfony Mailer (runtime SMTP from stored config) |
| PDF | Dompdf 3.1 |
| Frontend bundler | Vite 8.2 |
| Templates | Twig 3 |

### Services

| Service | Responsibility |
|---|---|
| `AnthropicClient` | HTTP calls to Claude API; caches active integration lookup per request |
| `ClaudeAnalysisService` | Builds prompts from `PromptDefaults`, calls `AnthropicClient`, parses JSON |
| `PublisherAiService` | Article and social post generation prompts |
| `PromptDefaults` | 5 default Claude prompt templates with `{{PLACEHOLDER}}` substitution |
| `NotificationDispatcher` | Fans out checkpoint/analysis events to all 6 channels |
| `SmsNotificationService` | Twilio API (HttpClient, Basic Auth) |
| `TeamsNotificationService` | Teams adaptive card via webhook POST |
| `TelegramNotificationService` | Telegram Bot API |
| `FacebookService` | Graph API page posts |
| `InstagramService` | Graph API two-step container → publish |
| `LinkedInService` | UGC Posts API (Bearer + X-Restli-Protocol-Version) |

### Async analysis flow

```
POST /checkpoints/{id}/analyze
  └─ dispatch(AnalyzeCheckpointMessage)
       └─ RabbitMQ → AnalyzeCheckpointHandler (worker process)
            ├─ loadProjectCheckpointsEager()   — 1 DQL JOIN, warms Doctrine identity map
            ├─ delete previous analyses
            ├─ create AiAnalysis[PROCESSING] for each value + cross-cutting  — 1 flush
            ├─ for each value:
            │    analyzePerValue() → setStatus(done|failed) — flush after each
            ├─ analyzeCrossCutting() → setStatus(done|failed)
            ├─ checkpoint.status = 'done'  — flush
            └─ notifyAnalysisDone()
            
            (outer try/catch: any crash → all PROCESSING → FAILED, re-throw for Messenger retry)
```

### Data model

```
User
└── Project  (manager_id)
    ├── ProjectMember → User           role: viewer | editor
    ├── ProjectInvitation              token (unique), email, role
    ├── ProjectValue
    │   └── Metric
    │       └── MetricEntry ──────────┐
    └── Checkpoint                    │
        ├── MetricEntry → Metric ─────┘
        └── AiAnalysis
              type:   per_value | cross_cutting
              status: pending | processing | done | failed

Article    → Project, User
SocialPost → Project, User, ?Checkpoint

── Global singletons ──────────────────────────────
AiIntegration    (one active at a time)
SmtpConfig
SmsConfig
TelegramConfig
FacebookConfig / InstagramConfig / LinkedInConfig

── Embeddables in `projects` table ────────────────
EmailNotificationConfig     (notify_*)
SmsNotificationConfig       (sms_*)
TeamsNotificationConfig     (teams_*)
TelegramNotificationConfig  (telegram_*)
JiraIntegrationConfig       (jira_*)
```

### Security

- All routes require `ROLE_USER`; admin routes additionally require `ROLE_ADMIN`
- Project-level access controlled by `ProjectVoter`:
  - **manage** — project manager only
  - **edit** — manager or member with role `editor`
  - **view** — manager or any member
- Sensitive credentials (API keys, tokens, webhook URLs, SMTP password) encrypted at rest via `EncryptionSubscriber` using AES-256-CBC with a key derived from `APP_SECRET`; prefixed `enc:` to distinguish from plaintext legacy values
- Internal exception messages never returned to API clients — only generic error strings
- Date inputs validated with `createFromFormat('Y-m-d', …)` before use

---

## Getting Started

### Prerequisites

- Docker + Docker Compose

### Setup

```bash
git clone <repo> && cd metsci
cp .env .env.local          # set APP_SECRET; set ANTHROPIC_API_KEY if not using UI
docker compose up -d
docker compose exec app composer install
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

The app is available at **http://localhost:8001**.

The analysis worker runs automatically as a separate container. Monitor it:

```bash
docker compose logs -f worker
```

### Key environment variables

| Variable | Purpose |
|---|---|
| `APP_SECRET` | Symfony secret; also used to derive the AES encryption key |
| `DATABASE_URL` | PostgreSQL DSN |
| `MESSENGER_TRANSPORT_DSN` | RabbitMQ AMQP DSN |
| `ANTHROPIC_API_KEY` | Fallback key if no AI integration is configured in the UI |

SMTP, Twilio, Telegram, and social media credentials are configured in the app UI under **Settings**, not in `.env`.

---

## Project Structure

```
src/
├── Controller/          Route handlers — one file per feature area
├── Entity/              Doctrine entities and Embeddable config objects
├── Enum/                AiAnalysisStatus, AiAnalysisType (PHP 8.1 backed enums)
├── Message/             Async message DTOs (AnalyzeCheckpointMessage)
├── MessageHandler/      RabbitMQ consumers (AnalyzeCheckpointHandler)
├── Repository/          Doctrine repositories with custom DQL queries
├── Security/            ProjectVoter
├── Service/             Business logic, external integrations, AI calls
└── Doctrine/            EncryptionSubscriber (transparent AES-256-CBC field encryption)

templates/
├── dashboard/           Overview page
├── project/             Project CRUD and settings
├── checkpoint/          Checkpoint form and analysis view
├── compare/             Two-checkpoint comparison tool
├── publisher/           Articles and social posts
├── catalog/             Shared values/metrics library
├── report/              PDF report template
├── settings/            Admin notification and social config
├── ai/                  AI integration management
└── email/               HTML email template for analysis reports

migrations/              Doctrine schema migrations (PostgreSQL)

config/packages/
└── rate_limiter.yaml    ai_calls: sliding_window, 20 req/min per user
```
