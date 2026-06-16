# Code Flow Walkthrough

This guide explains how to read the snippets in order. Each file is a **representative excerpt** from a production marketplace application built with CodeIgniter 4 — not a runnable project.

---

## Flow 1 — Web MVC + JavaScript (Session Auth)

**Pattern:** Controller loads a view for the page shell; AJAX endpoints return JSON (POST) or HTML partials (GET) for live updates.

### Reading order

| Step | File | What to notice |
|------|------|----------------|
| 1 | [`samples/web-mvc/ChatController.excerpt.php`](../samples/web-mvc/ChatController.excerpt.php) | `show()` returns a full view; `sendMessage()` and `loadMessages()` handle AJAX |
| 2 | [`samples/web-mvc/ConversationService.excerpt.php`](../samples/web-mvc/ConversationService.excerpt.php) | Access control lives in a service, not duplicated in every action |
| 3 | [`samples/web-mvc/chat.js`](../samples/web-mvc/chat.js) | Vanilla `fetch`, CSRF token rotation, 5-second polling |

### Request lifecycle (chat send)

```mermaid
sequenceDiagram
    participant Browser
    participant ChatController
    participant ConversationService
    participant ConversationModel

    Browser->>ChatController: POST /chat/send (FormData + CSRF)
    ChatController->>ConversationService: userCanAccessChat()
    ChatController->>ConversationModel: store_message()
    ChatController-->>Browser: JSON success + new csrf hash
    Browser->>ChatController: GET /chat/load/{id}
    ChatController-->>Browser: HTML partial
```

### Key design choices

- **403 before 404 on access checks** — user existence is not leaked when chat ID is valid but user is not a participant.
- **CSRF rotation on POST** — `respondSuccessWithCsrf()` returns a fresh token so the next AJAX request stays valid.
- **HTML partial for polling** — server renders message markup; client injects it. No client-side templating needed.

---

## Flow 2 — REST API (JWT Auth)

**Pattern:** Thin controller validates input, delegates to services, returns a consistent JSON envelope.

### Reading order

| Step | File | What to notice |
|------|------|----------------|
| 1 | [`samples/rest-api/JwtAuthFilter.excerpt.php`](../samples/rest-api/JwtAuthFilter.excerpt.php) | Bearer token parsed and decoded before controller runs |
| 2 | [`samples/rest-api/UserAuthController.excerpt.php`](../samples/rest-api/UserAuthController.excerpt.php) | Public login endpoint issues JWT |
| 3 | [`samples/rest-api/AdApiController.excerpt.php`](../samples/rest-api/AdApiController.excerpt.php) | Protected create endpoint — validation → service → JSON |
| 4 | [`samples/rest-api/JsonResponseTrait.php`](../samples/rest-api/JsonResponseTrait.php) | Shared `{ success, message, data/errors }` shape |
| 5 | [`samples/validation/ChatAccessRule.excerpt.php`](../samples/validation/ChatAccessRule.excerpt.php) | Custom validation rule with authorization logic |

### Request lifecycle (create listing)

```mermaid
sequenceDiagram
    participant Client
    participant JwtAuthFilter
    participant AdApiController
    participant ListingValidation
    participant ListingService

    Client->>JwtAuthFilter: POST /listings + Bearer token
    JwtAuthFilter->>AdApiController: token_data in session
    AdApiController->>ListingValidation: rulesForCategory()
    AdApiController->>ListingValidation: verifyLocation()
    AdApiController->>ListingService: save()
    AdApiController-->>Client: JSON resourceId
```

### Key design choices

- **Filter sets session bridge** — JWT payload stored in session so controllers read `token_data` uniformly.
- **Validation service for category rules** — controller does not contain category-specific field matrices.
- **JsonResponseTrait** — every API endpoint returns the same envelope; clients parse one shape.

---

## API smoke-test examples

See [`api-examples.http`](api-examples.http) for generic REST Client / VS Code `.http` file examples (login, create listing, list).

---

## What is intentionally omitted

These excerpts do **not** include:

- Database migrations, seeds, or schema
- Full model implementations
- Routes, environment config, or Docker setup
- Views, CSS, or complete frontend markup
- Image upload pipelines or category-specific form logic

That material exists in the private production codebase and is not published here.
