# Fall Alarm Trigger API

`POST /trigger_alarm.php` accepts a JSON body containing an existing alarm UUID. It never creates an alarm row or generates a UUID.

```sh
curl -i -X POST 'https://peppy-blueviolet-eel-21.hostingersite.com/trigger_alarm.php' \
  -H 'Content-Type: application/json' \
  --data '{"event_uuid":"8c6dc8bc-5fc5-4c79-a31c-4f817e59dd46"}'
```

Request validation examples:

```sh
# Missing UUID: HTTP 400
curl -i -X POST 'https://peppy-blueviolet-eel-21.hostingersite.com/trigger_alarm.php' \
  -H 'Content-Type: application/json' --data '{}'

# Invalid UUID: HTTP 400
curl -i -X POST 'https://peppy-blueviolet-eel-21.hostingersite.com/trigger_alarm.php' \
  -H 'Content-Type: application/json' --data '{"event_uuid":"not-a-uuid"}'

# Unsupported method: HTTP 405
curl -i 'https://peppy-blueviolet-eel-21.hostingersite.com/trigger_alarm.php'
```

Unknown well-formed UUIDs return HTTP 404. Already-sent events return HTTP 200 without incrementing attempts. A pending event is locked in a transaction before its attempt count and status are updated, so concurrent requests cannot both claim it. Failed events are terminal in this MVP; a repeated request returns the stored failure without another attempt.

## Notification provider status

No notification sender or provider configuration exists in the repository. For that reason, pending events are recorded as `failed` with `last_error` set to `No fall alarm notification provider is configured.` and `processed_at` left `NULL`. The endpoint does not mark them `sent` or claim delivery. Connect the project's existing provider before expecting HTTP 200 for a pending event.

## Database checks

After submitting an event, inspect its PHP-managed processing state:

```sql
SELECT event_uuid, status, attempt_count, last_error, processed_at
FROM fall_alarms
WHERE event_uuid = '8c6dc8bc-5fc5-4c79-a31c-4f817e59dd46';
```

The status is changed only in PHP. Raspberry Pi code should create the `pending` row and POST its existing UUID; it must not update alarm processing columns.
