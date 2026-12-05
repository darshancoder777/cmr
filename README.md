# CRM Inbox Workshop

A simplified Laravel + MongoDB CRM inbox for simulated Instagram and Facebook conversations. The browser UI communicates exclusively with the Laravel REST API; Laravel fetches contact profiles and sends replies to the mock server. A local poller forwards inbound mock messages to the webhook.

## Requirements

- PHP 8.2+, Composer, MongoDB, and the PHP MongoDB extension (`ext-mongodb`)
- Python 3.9+ for the poller
- Your assigned mock API token

## Run the Laravel app

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set `MOCK_SERVER_API_TOKEN` in `.env` to the assigned token and configure `DB_URI` / `DB_DATABASE` for MongoDB. Keep `WEBHOOK_TOKEN=secret123` aligned with the poller (or set the poller's `WEBHOOK_TOKEN` environment variable to the same value).

Start the app:

```bash
php artisan serve
```

Open <http://localhost:8000>. Conversations are stored in MongoDB collections `conversations` and `messages`; no schema migration is required.

## Run the inbound poller

In another terminal, from the project root:

```bash
pip install -r poller/requirements.txt
python poller/poller.py --token <your_assigned_token> --target http://localhost:8000
```

Keep it running. It polls the simulation service every two seconds and forwards each message body unchanged to `POST /api/webhook` using `X-Webhook-Token`.

## REST API

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/api/webhook` | Receive poller messages; requires `X-Webhook-Token` |
| `GET` | `/api/conversations?q=...` | List/search conversations by contact fields or any message text |
| `GET` | `/api/conversations/{sender_id}` | Get contact/conversation details and chronological messages |
| `POST` | `/api/conversations/{sender_id}/messages` | Send `{ "message": "..." }` through the mock service |
| `POST` | `/api/conversations/{sender_id}/tags` | Add `{ "tag": "..." }` |
| `DELETE` | `/api/conversations/{sender_id}/tags` | Remove `{ "tag": "..." }` |

The `sender_id` in every route must be an ID received from an inbound webhook. The app does not generate contact IDs. The browser refreshes conversation data periodically so queued contact auto-responses appear after the poller forwards them (typically about five seconds after sending).

## Notes

The mock API token is deliberately not included in this repository. Add it locally to `.env`; do not commit credentials. Webhook payloads are validated and retained for troubleshooting, message text is rendered as escaped text in the UI, tags are restricted to safe characters, and endpoints are rate-limited.
