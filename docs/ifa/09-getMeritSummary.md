# getMeritSummary

Provider: Tang Jun Ping (Member C), Module 6: Event Registration, Attendance and Merit

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Retrieves a student's total merit points and the events they were earned at. |
| Source Module | Module 6: Event Registration, Attendance and Merit |
| Target Module | Module 1: User and Role Management (Member A) |
| URL | `GET http://localhost/CampusHub/public/api/v1/students/{userId}/merit` |
| Function Name | getMeritSummary |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| userId (in URL) | Integer | Mandatory | ID of the student | Digits only |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| totalPoints | Integer | Mandatory (S only) | Sum of all merit points | 0 or more |
| records | Array | Mandatory (S only) | One entry per award, newest first | Each: eventTitle, points, awardedAt (YYYY-MM-DD HH:MM:SS) |

## When it says no

- F `Student not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/students/10/merit?requestID=527eb1a7-52f5-4568-8787-eab291696816&timeStamp=2026-12-15+22%3A30%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:29",
  "requestID": "527eb1a7-52f5-4568-8787-eab291696816",
  "totalPoints": 9,
  "records": [
    {
      "eventTitle": "Badminton Friendly vs USM",
      "points": 3,
      "awardedAt": "2026-11-22 09:15:00"
    },
    {
      "eventTitle": "Campus Tree Planting",
      "points": 3,
      "awardedAt": "2026-11-08 08:11:00"
    },
    "... (1 more)"
  ]
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/EventServiceController.php → getMeritSummary()`, route in `routes/api.php`.
- **Consumed by Module 1:** `app/Http/Controllers/Users/ProfileController.php → edit()`: shows merit points on the student's profile.
- **Consumed by Module 1:** `app/Http/Controllers/HomeController.php → __invoke()`: shows merit points on the student overview.
