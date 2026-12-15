# checkUserRestriction

Provider: Ng Shao Kang (Member A), Module 1: User and Role Management

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Checks whether a user currently has a booking ban or a borrowing ban. |
| Source Module | Module 1: User and Role Management |
| Target Module | Module 4: Facility Booking (Member B); Module 8: Equipment Loan and Return (Member D) |
| URL | `GET http://localhost/CampusHub/public/api/v1/users/{userId}/restrictions` |
| Function Name | checkUserRestriction |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| userId (in URL) | Integer | Mandatory | ID of the user | Digits only |
| type | String | Mandatory | Which ban to check | booking_ban or borrowing_ban |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| restricted | Boolean | Mandatory (S only) | true when the ban is active today | true / false |
| reason | String | Optional | Why the ban was given; null when not restricted | Plain text |
| endDate | String | Optional | Last day of the ban; null when not restricted | YYYY-MM-DD |

## When it says no

- E `type must be booking_ban or borrowing_ban` (HTTP 422).
- F `User not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/users/17/restrictions?requestID=8d9337d8-c5bc-4058-a1d4-8acaa243b67e&timeStamp=2026-12-15+22%3A30%3A00&type=booking_ban
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:28",
  "requestID": "8d9337d8-c5bc-4058-a1d4-8acaa243b67e",
  "restricted": true,
  "reason": "Automatic: 3 no-shows within 30 days",
  "endDate": "2026-12-18"
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/UserServiceController.php → checkUserRestriction()`, route in `routes/api.php`.
- **Consumed by Module 4:** `app/Services/BookingService.php → checkPersonal()`: refuses a booking while a booking ban is active.
- **Consumed by Module 4:** `app/Http/Controllers/Facilities/BookingController.php → mine()`: shows the ban notice on My bookings.
- **Consumed by Module 8:** `app/Services/LoanService.php → borrowingBlock()`: refuses a loan request while a borrowing ban is active.
