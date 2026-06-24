# Push API

`push_api` provides reusable Web Push infrastructure for custom Drupal modules.

It owns:

- VAPID configuration
- browser subscription storage
- subscription HTTP endpoints
- a delivery service for user-targeted push notifications
- a `PushPayloadBuilder` plugin type

Base routes:

- `POST /push-api/subscription`
- `DELETE /push-api/subscription`
- `/admin/config/services/push-api`

## Submodules

### `push_api_pwa`

Integrates `push_api` with `pwa` and `pwa_service_worker`.

It provides:

- browser-side subscription bootstrap
- `hook_pwa_service_worker_data_alter()` integration
- notification click handling for `open_url` or `url`
- `/admin/config/services/push-api/pwa`

`push_api_pwa` handles wake-up of an installed PWA. Feature modules still need
to provide payload semantics and frontend handling for their own workflows.
