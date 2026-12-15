# createRestriction

Provider: Ng Shao Kang (Member A), Module 1: User and Role Management

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Creates a booking ban or borrowing ban on a student. Other modules create bans only through this service. |
| Source Module | Module 1: User and Role Management |
| Target Module | Module 4: Facility Booking (Member B); Module 8: Equipment Loan and Return (Member D) |
| URL | `POST http://localhost/CampusHub/public/api/v1/restrictions` |
| Function Name | createRestriction |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| userId | Integer | Mandatory | ID of the student to ban | Must be an existing student |
| type | String | Mandatory | Kind of ban | booking_ban or borrowing_ban |
| reason | String | Mandatory | Why the ban is given | Up to 255 characters |
| days | Integer | Optional | Length of the ban. If left out, the length set in System settings is used | 1 to 365 |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| restrictionId | Integer | Mandatory (S only) | ID of the new ban | Digits only |
| endDate | String | Mandatory (S only) | Last day of the ban | YYYY-MM-DD |

## When it says no

- E with the validation message (HTTP 422), e.g. `The selected user id is invalid.` for a staff ID.
- F `User already has an active booking ban` (or borrowing ban).
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
POST http://localhost/CampusHub/public/api/v1/restrictions
X-API-KEY: <API_KEY from .env>
Content-Type: application/json
```

```json
{
  "requestID": "3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77",
  "timeStamp": "2026-12-15 22:05:00",
  "userId": 17,
  "type": "booking_ban",
  "reason": "3 no-shows in 30 days"
}
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:05:00",
  "requestID": "3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77",
  "restrictionId": 9,
  "endDate": "2026-12-22"
}
```

A wrong request, and the real reply from the running system:

```json
{
  "requestID": "2fbcf36c-e041-4718-93aa-ad946c7a3c2e",
  "timeStamp": "2026-12-15 22:30:00",
  "userId": 10,
  "type": "parking_ban",
  "reason": "Late return"
}
```

```json
{
  "status": "E",
  "timeStamp": "2026-12-15 22:44:28",
  "requestID": "2fbcf36c-e041-4718-93aa-ad946c7a3c2e",
  "message": "The selected type is invalid."
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/UserServiceController.php → createRestriction()`, route in `routes/api.php`.
- **Consumed by Module 4:** `app/Services/BookingService.php → sweepNoShows()`: bans a student after repeated no-shows.
- **Consumed by Module 8:** `app/Services/LoanService.php → receive()`: bans a student who returns equipment late too often.
