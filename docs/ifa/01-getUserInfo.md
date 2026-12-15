# getUserInfo

Provider: Ng Shao Kang (Member A), Module 1: User and Role Management

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Retrieves a user's name, role, status and student or staff details by user ID. |
| Source Module | Module 1: User and Role Management |
| Target Module | Available to every module. No module calls it at present; the other modules read names through their own relationships. |
| URL | `GET http://localhost/CampusHub/public/api/v1/users/{userId}` |
| Function Name | getUserInfo |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| userId (in URL) | Integer | Mandatory | ID of the user | Digits only |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| user | Object | Mandatory (S only) | The user's details | userId, name, email, role (student/staff/admin), status (active/inactive), studentNo, programme, department |

## When it says no

- F `User not found`: no user with that ID.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/users/10?requestID=f205d968-7c80-4275-bcdb-033b18df37ad&timeStamp=2026-12-15+22%3A30%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:28",
  "requestID": "f205d968-7c80-4275-bcdb-033b18df37ad",
  "user": {
    "userId": 10,
    "name": "Aiman Rahman",
    "email": "aiman.rahman@student.tarc.edu.my",
    "role": "student",
    "status": "active",
    "studentNo": "24WMR01234",
    "programme": "RSD",
    "department": null
  }
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/UserServiceController.php → getUserInfo()`, route in `routes/api.php`.
- **Consumed by:** no module at present.
