# Web services (IFA)

Campus Hub exposes 11 REST services. Each module calls its teammates' services over real HTTP through Apache, never by calling their classes directly.

## Rules every service follows

- **Protocol:** RESTful, JSON in and out. Base URL `http://localhost/CampusHub/public/api/v1` (set by `SERVICE_BASE_URL` in `.env`).
- **Security:** every call carries the `X-API-KEY` header. A wrong or missing key gets status `E` and HTTP 401.
- **Request:** every call carries `requestID` and `timeStamp`. A call without them gets status `E` and HTTP 422. For GET they go in the query string; for POST in the JSON body.
- **Response:** every reply carries `status` (S, F or E), `timeStamp` and the caller's `requestID`. F and E replies add a `message`.
- **Consumer side:** `app/Support/ServiceClient.php` adds the requestID (a UUID), the timeStamp and the key, waits up to 10 seconds, and turns a network failure into status `E`.
- **Provider side:** `app/Support/ApiResponse.php` builds the reply; `app/Http/Middleware/VerifyApiKey.php` checks the key and the IFA fields.
- **Evidence:** both sides write every call to `storage/logs/services.log`.

## Services

| No. | Function name | Method and URL | Provider | Consumers |
|---|---|---|---|---|
| 01 | [getUserInfo](01-getUserInfo.md) | `GET /api/v1/users/{userId}` | Module 1 (Member A) | none yet |
| 02 | [checkUserRestriction](02-checkUserRestriction.md) | `GET /api/v1/users/{userId}/restrictions` | Module 1 (Member A) | Module 4, Module 8 |
| 03 | [createRestriction](03-createRestriction.md) | `POST /api/v1/restrictions` | Module 1 (Member A) | Module 4, Module 8 |
| 04 | [getClubMembers](04-getClubMembers.md) | `GET /api/v1/clubs/{clubId}/members` | Module 2 (Member A) | Module 5 |
| 05 | [checkAvailability](05-checkAvailability.md) | `GET /api/v1/facilities/{facilityId}/availability` | Module 4 (Member B) | Module 5 |
| 06 | [createBooking](06-createBooking.md) | `POST /api/v1/bookings` | Module 4 (Member B) | Module 5 |
| 07 | [getBookingDetails](07-getBookingDetails.md) | `GET /api/v1/bookings/{bookingId}` | Module 4 (Member B) | Module 5, Module 8 |
| 08 | [getEventDetails](08-getEventDetails.md) | `GET /api/v1/events/{eventId}` | Module 5 (Member C) | Module 4 |
| 09 | [getMeritSummary](09-getMeritSummary.md) | `GET /api/v1/students/{userId}/merit` | Module 6 (Member C) | Module 1 |
| 10 | [getEquipmentAvailability](10-getEquipmentAvailability.md) | `GET /api/v1/equipment/availability` | Module 8 (Member D) | Module 4 |
| 11 | [getActiveLoans](11-getActiveLoans.md) | `GET /api/v1/students/{userId}/loans` | Module 8 (Member D) | Module 1 |

## Who uses whom

Every member exposes at least one service and consumes at least one from a teammate.

| Member | Exposes | Consumes |
|---|---|---|
| Ng Shao Kang (Member A) | getUserInfo, checkUserRestriction, createRestriction, getClubMembers | getMeritSummary (C), getActiveLoans (D) |
| Tan Jin Zhen (Member B) | checkAvailability, createBooking, getBookingDetails | checkUserRestriction, createRestriction (A), getEventDetails (C), getEquipmentAvailability (D) |
| Tang Jun Ping (Member C) | getEventDetails, getMeritSummary | getClubMembers (A), checkAvailability, createBooking, getBookingDetails (B) |
| Ng Wei Hong (Member D) | getEquipmentAvailability, getActiveLoans | checkUserRestriction, createRestriction (A), getBookingDetails (B) |
