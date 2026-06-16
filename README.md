# PHP Code Samples — MVC & REST API

Representative **code excerpts** demonstrating PHP backend patterns from a production marketplace application. Built with **CodeIgniter 4** conventions.

> **This is not a runnable application.** These are hand-picked snippets for portfolio review — no database schema, routes, Docker, or deployable infrastructure is included.

## Skills Demonstrated

| Area | Pattern shown in snippets |
|------|---------------------------|
| Backend | PHP 8+, CodeIgniter 4, PSR-4 namespaces |
| Architecture | Controllers → Services → Models |
| Web auth | Session-based access in MVC chat flow |
| API auth | JWT Bearer filter + login endpoint |
| Validation | Central rules + custom `ChatAccessRule` |
| API design | Consistent JSON envelope (`JsonResponseTrait`) |
| Frontend integration | Vanilla JS `fetch`, CSRF rotation, polling |
| Security | Chat access checks, parameterized queries (in models, not shown) |

## Snippet Index

| File | Demonstrates |
|------|--------------|
| [`samples/web-mvc/ChatController.excerpt.php`](samples/web-mvc/ChatController.excerpt.php) | MVC page + AJAX JSON/HTML partial endpoints |
| [`samples/web-mvc/ConversationService.excerpt.php`](samples/web-mvc/ConversationService.excerpt.php) | Domain service with access control |
| [`samples/web-mvc/chat.js`](samples/web-mvc/chat.js) | CSRF-safe chat client with polling |
| [`samples/rest-api/UserAuthController.excerpt.php`](samples/rest-api/UserAuthController.excerpt.php) | JWT login endpoint |
| [`samples/rest-api/AdApiController.excerpt.php`](samples/rest-api/AdApiController.excerpt.php) | Thin REST controller → validation → service |
| [`samples/rest-api/JsonResponseTrait.php`](samples/rest-api/JsonResponseTrait.php) | Shared JSON response envelope |
| [`samples/rest-api/JwtAuthFilter.excerpt.php`](samples/rest-api/JwtAuthFilter.excerpt.php) | Bearer token authentication filter |
| [`samples/validation/ChatAccessRule.excerpt.php`](samples/validation/ChatAccessRule.excerpt.php) | Custom validation with authorization |

## Architecture Overview

```mermaid
flowchart TB
    subgraph webFlow [Web MVC + JS]
        Browser --> ChatController
        ChatController --> ConversationService
        ConversationService --> ConversationModel
        ChatController --> ViewHTML[View templates]
        Browser --> chatJS[chat.js polling]
        chatJS --> ChatController
    end

    subgraph apiFlow [REST API]
        Client --> JwtAuthFilter
        JwtAuthFilter --> AdApiController
        AdApiController --> ValidationService
        AdApiController --> ListingService
        AdApiController --> JsonResponseTrait
    end
```

## How to Read the Code

Start with [`docs/FLOWS.md`](docs/FLOWS.md) — a step-by-step walkthrough of both patterns with sequence diagrams.

For API request/response shapes, see [`docs/api-examples.http`](docs/api-examples.http).

## What This Repo Is Not

- Not a clone-and-run project
- Not a full application or framework distribution
- Not a database dump, seed file, or infrastructure template

Names and identifiers are **anonymized** (`ListingModel`, `ChatController`) to illustrate patterns without exposing production implementation details.

## Future Optimizations

Technical directions applied or planned in production work:

- Replace AJAX polling with WebSockets or Server-Sent Events
- API versioning (`/v1/`) with OpenAPI documentation
- Expand automated test coverage for ads and chat flows
- Image thumbnails and WebP conversion on upload
- Redis caching for listing queries
- Production container hardening (secrets, healthchecks)

## License

MIT — see [LICENSE](LICENSE).

## Author

**Pardeep Poria** — PHP / Backend Developer
