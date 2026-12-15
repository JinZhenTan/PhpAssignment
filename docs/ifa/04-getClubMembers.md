# getClubMembers

Provider: Ng Shao Kang (Member A), Module 2: Club Management

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Lists a club's members and their committee positions, with the club's status. |
| Source Module | Module 2: Club Management |
| Target Module | Module 5: Event Proposal and Approval (Member C) |
| URL | `GET http://localhost/CampusHub/public/api/v1/clubs/{clubId}/members` |
| Function Name | getClubMembers |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| clubId (in URL) | Integer | Mandatory | ID of the club | Digits only |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| clubId | Integer | Mandatory (S only) | ID of the club | Digits only |
| clubName | String | Mandatory (S only) | Name of the club | Plain text |
| clubStatus | String | Mandatory (S only) | Status of the club | pending, approved, rejected or inactive |
| members | Array | Mandatory (S only) | Approved members | Each: studentId, name, position (president, secretary, treasurer or member) |

## When it says no

- F `Club not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/clubs/1/members?requestID=8287b39a-47ac-42e4-a7f8-376c594cb34c&timeStamp=2026-12-15+22%3A30%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:28",
  "requestID": "8287b39a-47ac-42e4-a7f8-376c594cb34c",
  "clubId": 1,
  "clubName": "Badminton Club",
  "clubStatus": "approved",
  "members": [
    {
      "studentId": 6,
      "name": "Lim Jia Wen",
      "position": "member"
    },
    {
      "studentId": 9,
      "name": "Tan Mei Ling",
      "position": "president"
    },
    "... (7 more)"
  ]
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/UserServiceController.php → getClubMembers()`, route in `routes/api.php`.
- **Consumed by Module 5:** `app/Services/EventService.php → canPropose()`: only a committee member of an approved club may propose an event.
