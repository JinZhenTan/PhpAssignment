# checkAvailability

Provider: Tan Jin Zhen (Member B), Module 4: Facility Booking

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Checks whether a facility is open and free for a time range. Linked facilities count: a booking of the whole hall blocks its courts and the other way round. |
| Source Module | Module 4: Facility Booking |
| Target Module | Module 5: Event Proposal and Approval (Member C) |
| URL | `GET http://localhost/PhpAssignment/public/api/v1/facilities/{facilityId}/availability` |
| Function Name | checkAvailability |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| facilityId (in URL) | Integer | Mandatory | ID of the facility | Digits only |
| startDateTime | String | Mandatory | Start of the time range | YYYY-MM-DD HH:MM:SS |
| endDateTime | String | Mandatory | End of the time range, after the start | YYYY-MM-DD HH:MM:SS |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| available | Boolean | Mandatory (S only) | true when the facility (and its hall) is open, nothing clashes and no maintenance is planned | true / false |
| facilityStatus | String | Mandatory (S only) | Status of the facility | available, under_maintenance or inactive |
| clashes | Array | Mandatory (S only) | Bookings that overlap the range | Each: start, end (YYYY-MM-DD HH:MM:SS), facility, bookingType (personal or club) |
| maintenance | Array | Mandatory (S only) | Planned maintenance closures that overlap the range; available is false when there is one | Each: start, end (YYYY-MM-DD HH:MM:SS), reason |

## When it says no

- E with the validation message (HTTP 422), e.g. a missing or wrong date.
- F `Facility not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/PhpAssignment/public/api/v1/facilities/2/availability?requestID=d4eb7418-af4b-4782-858e-c95d2d19d906&timeStamp=2026-12-15+22%3A30%3A00&startDateTime=2026-12-16+18%3A00%3A00&endDateTime=2026-12-16+20%3A00%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:28",
  "requestID": "d4eb7418-af4b-4782-858e-c95d2d19d906",
  "available": true,
  "facilityStatus": "available",
  "clashes": [],
  "maintenance": []
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/BookingServiceController.php → checkAvailability()`, route in `routes/api.php`.
- **Consumed by Module 5:** `app/Services/EventService.php → venueAvailability()`: shows clashes on the proposal form before the committee submits.
