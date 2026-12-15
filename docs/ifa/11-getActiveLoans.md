# getActiveLoans

Provider: Ng Wei Hong (Member D), Module 8: Equipment Loan and Return

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Lists a student's loans that are not finished: requested, collected or overdue. |
| Source Module | Module 8: Equipment Loan and Return |
| Target Module | Module 1: User and Role Management (Member A) |
| URL | `GET http://localhost/CampusHub/public/api/v1/students/{userId}/loans` |
| Function Name | getActiveLoans |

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
| loans | Array | Mandatory (S only) | Unfinished loans | Each: loanId, loanStatus (requested, collected or overdue), dueAt (YYYY-MM-DD HH:MM:SS), items (name, itemCode, quantity) |

## When it says no

- F `Student not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/students/10/loans?requestID=5f2a3351-4e9d-4a62-865b-965044da445f&timeStamp=2026-12-15+22%3A30%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:29",
  "requestID": "5f2a3351-4e9d-4a62-865b-965044da445f",
  "loans": [
    {
      "loanId": 8,
      "loanStatus": "overdue",
      "dueAt": "2026-12-14 22:00:00",
      "items": [
        {
          "name": "Badminton racket",
          "itemCode": "BR-014",
          "quantity": 1
        },
        {
          "name": "Badminton racket",
          "itemCode": "BR-015",
          "quantity": 1
        },
        "... (1 more)"
      ]
    }
  ]
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/LoanServiceController.php → getActiveLoans()`, route in `routes/api.php`.
- **Consumed by Module 1:** `app/Http/Controllers/Users/UserAdminController.php → activeLoans()`: a student with equipment out cannot be deactivated.
