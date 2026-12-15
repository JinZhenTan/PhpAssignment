# getEquipmentAvailability

Provider: Ng Wei Hong (Member D), Module 8: Equipment Loan and Return

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Lists equipment with how many can be borrowed now. The loan policy (Strategy pattern) decides the count: free tracked items, or stock left for consumables. |
| Source Module | Module 8: Equipment Loan and Return |
| Target Module | Module 4: Facility Booking (Member B) |
| URL | `GET http://localhost/CampusHub/public/api/v1/equipment/availability` |
| Function Name | getEquipmentAvailability |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| category | String | Optional | Only equipment in this category | A category key from System settings, e.g. badminton |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| items | Array | Mandatory (S only) | Equipment, sorted by name | Each: equipmentId, name, isTracked (true/false), availableQty (0 or more) |

## When it says no

- None: an unknown category returns S with an empty list.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/equipment/availability?requestID=d7e159c8-f9bd-4b6f-b9ae-22030af1363e&timeStamp=2026-12-15+22%3A30%3A00&category=badminton
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:29",
  "requestID": "d7e159c8-f9bd-4b6f-b9ae-22030af1363e",
  "items": [
    {
      "equipmentId": 1,
      "name": "Badminton racket",
      "isTracked": true,
      "availableQty": 11
    },
    {
      "equipmentId": 6,
      "name": "Shuttlecock tube",
      "isTracked": false,
      "availableQty": 34
    }
  ]
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/LoanServiceController.php → getEquipmentAvailability()`, route in `routes/api.php`.
- **Consumed by Module 4:** `app/Http/Controllers/Facilities/BookingController.php → slot()`: the booking page shows equipment the student can borrow with the slot.
