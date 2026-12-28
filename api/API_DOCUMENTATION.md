# Fall Detection Platform --- External Integration API

**API version:** v1\
**Protocol:** HTTPS / REST (JSON)\
**Authentication:** Client ID, Client Secret and Bearer Access Token\
**Audience:** External integration partners

## 1. Overview

The Fall Detection External Integration API allows authorized
third-party systems to retrieve data from the Fall Detection platform,
receive new fall events, and reset fall alarms after an incident has
been handled.

The platform is the data provider. External systems are API consumers.

Capabilities: 1. Retrieve buildings. 2. Retrieve floors. 3. Retrieve
rooms. 4. Retrieve step records. 5. Retrieve fall records. 6. Retrieve
new fall events. 7. Reset fall alarms.

> **Implementation note:** The supplied Postman collection currently
> defines event retrieval through `GET /events` using a cursor. This is
> polling, not WebSocket. A WebSocket service must be separately
> implemented and deployed before WebSocket subscriptions can be
> offered.

## 2. Base URL

Production:

``` text
https://your-domain.com/api/v1
```

Local development (as configured in the supplied Postman collection):

``` text
http://localhost/falldetection/api/v1
```

All request and response bodies use JSON unless otherwise stated.

## 3. Authentication

### 3.1 Obtain credentials

The platform administrator provisions an API client and provides its
Client ID and Client Secret. The administrator assigns the client's
permitted data scope.

### 3.2 Request an access token

**Method:** `POST`\
**Path:** `/auth/token`

Headers:

``` http
Content-Type: application/json
```

Request:

``` json
{
  "client_id": "YOUR_CLIENT_ID",
  "client_secret": "YOUR_CLIENT_SECRET"
}
```

Successful response shape:

``` json
{
  "success": true,
  "data": {
    "access_token": "YOUR_ACCESS_TOKEN",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

### 3.3 Authenticate API requests

Include the token on every protected request:

``` http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Request a new token when the current token expires or is rejected as
expired.

**Credential handling** - Keep the Client Secret on a trusted server. -
Do not embed it in browser JavaScript, mobile application binaries, or
public repositories. - Never log Client Secrets or access tokens. -
Contact the platform administrator if credentials are compromised.

## 4. Common request conventions

### 4.1 Pagination

List requests use these parameters where supported:

  Parameter    Type      Description
  ------------ --------- --------------------------------------
  `page`       Integer   Page number
  `per_page`   Integer   Number of records requested per page

The supplied Postman examples use `page=1&per_page=50`. Confirm the
maximum page size and response pagination fields against the deployed
implementation.

### 4.2 Date filters

Steps and falls examples use:

  Parameter     Format         Description
  ------------- -------------- -------------
  `date_from`   `YYYY-MM-DD`   Start date
  `date_to`     `YYYY-MM-DD`   End date

Example: `?date_from=2026-12-01&date_to=2026-12-27`

Confirm the platform timezone and date-boundary behavior with the API
administrator.

## 5. Retrieve buildings

**Method:** `GET`\
**Path:** `/buildings`

Query parameters:

  Parameter    Required   Description
  ------------ ---------- ------------------
  `page`       No         Page number
  `per_page`   No         Records per page

Example:

``` http
GET /buildings?page=1&per_page=50
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Returns buildings available to the authenticated client.
Each row includes `id` and `building_id` (same identifier), plus `name` and
`building_name` (same display name).

## 6. Retrieve floors

**Method:** `GET`\
**Path:** `/floors`

Query parameters:

  Parameter       Required   Description
  --------------- ---------- --------------------
  `building_id`   No         Filter by building
  `page`          No         Page number
  `per_page`      No         Records per page

Example:

``` http
GET /floors?building_id=1&page=1&per_page=50
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Each row includes `id`/`floor_id`, `building_id`, `floor_name`/`name`,
`floor_number`, and `building_name`.

## 7. Retrieve rooms

**Method:** `GET`\
**Path:** `/rooms`

Query parameters:

  Parameter       Required   Description
  --------------- ---------- --------------------
  `building_id`   No         Filter by building
  `floor_id`      No         Filter by floor
  `page`          No         Page number
  `per_page`      No         Records per page

Example:

``` http
GET /rooms?building_id=1&floor_id=1&page=1&per_page=50
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Each row includes `id`/`room_id`, `building_id`, `building_name`, `floor_id`,
`floor_name`, `floor_number`, `room_name`/`name`, and `room_no` (also returned
as the schema-compatible `room_number`).

## 8. Retrieve steps

**Method:** `GET`\
**Path:** `/steps`

The endpoint supports `room_id`, `date_from`, `date_to`, `page`, and
`per_page`, as well as the location and device filters below.

  Parameter       Required   Description
  --------------- ---------- ---------------------------------------
  `building_id`   No         Filter by building
  `floor_id`      No         Filter by floor
  `room_id`       No         Filter by room
  `device_id`     No         Filter by numeric device ID
  `device_name`   No         Filter by device name
  `date_from`     No         Start date
  `date_to`       No         End date
  `page`          No         Page number
  `per_page`      No         Records per page

Example:

``` http
GET /steps?room_id=1&date_from=2026-12-01&date_to=2026-12-27&page=1&per_page=50
Authorization: Bearer YOUR_ACCESS_TOKEN
```

This is a read endpoint. External systems retrieve existing step
records; they do not submit step data through it.
Each record includes `device_id` (numeric), `device_name`, `building_id`,
`building_name`, `floor_id`, `floor_name`, `floor_number`, `room_id`,
`room_name`, `room_no` (and `room_number`), `recorded_at`, and `step_count`.

## 9. Retrieve fall records

**Method:** `GET`\
**Path:** `/falls`

Supported filters:

  Parameter       Required   Description
  --------------- ---------- ---------------------------
  `building_id`   No         Filter by building
  `floor_id`      No         Filter by floor
  `room_id`       No         Filter by room
  `device_id`     No         Filter by device
  `device_name`   No         Filter by device name
  `date_from`     No         Start date
  `date_to`       No         End date
  `status`        No         Filter by alarm status
  `event_uuid`    No         Identify a specific event
  `page`          No         Page number
  `per_page`      No         Records per page

Example:

``` http
GET /falls?building_id=1&date_from=2026-12-01&date_to=2026-12-27&page=1&per_page=50
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Use the original event UUID when referring to a fall event in later
requests. Each record includes `device_id` (numeric), `device_name`, the
building/floor/room identifiers and names, `room_no` (and `room_number`),
`detected_at`, `event_uuid`, and `alarm_status`.

## 10. Retrieve new fall events

The supplied Postman collection provides cursor-based event polling.

**Method:** `GET`\
**Path:** `/events`

  -----------------------------------------------------------------------
  Parameter               Required                Description
  ----------------------- ----------------------- -----------------------
  `after_id`              No                      Return events after
                                                  this event ID;
                                                  collection default is
                                                  `0`

  `limit`                 No                      Maximum number of
                                                  events requested;
                                                  collection example uses
                                                  `100`
  -----------------------------------------------------------------------

Example:

``` http
GET /events?after_id=0&limit=100
Authorization: Bearer YOUR_ACCESS_TOKEN
```

### Consumer workflow

1.  Request events using the last successfully processed event ID.
2.  Process the returned events.
3.  Persist the latest successfully processed ID in the external system.
4.  Use that ID as `after_id` on the next request.
5.  Repeat at an agreed polling interval.

Do not advance the saved cursor past events that have not been safely
processed.

### WebSocket status

Cursor polling through `GET /events` is what the supplied collection
documents. It is not a WebSocket connection.

If WebSocket delivery is implemented separately, the platform
administrator must provide the WebSocket URL, authentication procedure,
subscription format, event schema, reconnection behavior, and heartbeat
requirements. Do not assume a WebSocket endpoint exists until it has
been deployed and tested.

## 11. Reset a fall alarm

**Method:** `POST`\
**Path:** `/falls/{event_uuid}/reset`

Replace `{event_uuid}` with the UUID of the fall event.

Headers:

``` http
Authorization: Bearer YOUR_ACCESS_TOKEN
Content-Type: application/json
```

Request body:

``` json
{
  "reset_reason": "Incident handled by external monitoring team",
  "external_reference": "INC-2026-001"
}
```

Example:

``` http
POST /falls/8c6dc8bc-5fc5-4c79-a31c-4f817e59dd46/reset
Authorization: Bearer YOUR_ACCESS_TOKEN
Content-Type: application/json
```

The external client must only reset events within its authorized data
scope.

A successful reset should update the alarm state while retaining the
original fall event and history. Confirm exact response fields, status
values, and idempotency behavior against the deployed implementation.

## 12. HTTP status codes

  Status   Meaning
  -------- ----------------------------------------------
  `200`    Request successful
  `201`    Resource created, where applicable
  `400`    Invalid request
  `401`    Authentication required, invalid, or expired
  `403`    Authenticated client is not authorized
  `404`    Route or resource not found
  `409`    Duplicate or conflicting request
  `413`    Request body too large, where applicable
  `422`    Validation failed
  `500`    Internal server error

Confirm actual status-code behavior against the deployed routes.

## 13. Access control

API clients must only retrieve and update information within the scope
assigned by the platform administrator.

Authorization must be enforced server-side for buildings, floors, rooms,
steps, falls, event retrieval, and reset operations.

Supplying a building, floor, room, or device ID in a query does not
itself grant access to that resource.

## 14. Postman collection

Use the supplied `Fall-Detection-API.postman_collection.json` collection
to test the requests.

Configure these collection variables:

  Variable          Description
  ----------------- -------------------------------------------
  `base_url`        API base URL
  `client_id`       Client ID issued by the administrator
  `client_secret`   Client Secret issued by the administrator
  `token`           Access token returned by authentication
  `building_id`     Building identifier
  `floor_id`        Floor identifier
  `room_id`         Room identifier
  `after_id`        Last processed event ID
  `event_uuid`      Fall event UUID to reset

The authentication request includes a Postman test script that saves the
returned access token into the `token` collection variable after a
successful response.

## 15. Recommended integration sequence

1.  Obtain API credentials from the platform administrator.
2.  Configure the production base URL.
3.  Request an access token.
4.  Retrieve authorized buildings.
5.  Retrieve floors for each building.
6.  Retrieve rooms for each floor.
7.  Retrieve steps for the required locations and date ranges.
8.  Retrieve fall records.
9.  Poll for new fall events using the event cursor, or subscribe
    through WebSocket if separately enabled and documented.
10. Process the incident in the external system.
11. Reset the fall alarm when the incident has been handled.

## 16. Operational guidance

-   Use HTTPS in production.
-   Keep credentials and tokens confidential.
-   Cache access tokens only until shortly before expiry.
-   Handle `401` by obtaining a new token where appropriate.
-   Use bounded retries for transient network and server errors.
-   Avoid repeatedly downloading the full historical dataset; use
    filters and pagination.
-   Persist the event cursor in the external system.
-   Log event UUIDs and external references for support and
    reconciliation, but never log secrets or bearer tokens.

## 17. Items to verify before external publication

The Postman collection establishes request paths and example query
parameters, but does not fully define every response schema or a
WebSocket protocol. Verify the following against the deployed PHP
implementation:

-   Actual response JSON for buildings, floors, rooms, steps, falls,
    events, and reset.
-   Pagination metadata and maximum `per_page` / `limit`.
-   Supported filters for each endpoint.
-   Timestamp timezone and date-range boundary behavior.
-   Event cursor ordering and whether the cursor is an event ID.
-   Exact reset status values and idempotency behavior.
-   External-client building authorization behavior.
-   Whether a WebSocket service has been deployed; if so, its URL and
    protocol.

------------------------------------------------------------------------

**Document owner:** Fall Detection Platform\
**API version:** v1\
**Purpose:** External system integration reference
