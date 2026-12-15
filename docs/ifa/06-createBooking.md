# createBooking

Provider: Tan Jin Zhen (Member B), Module 4: Facility Booking

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Requests a venue for a club event. The booking waits as pending until facility staff approve it. The facility rows are locked while the clash check runs, so two clubs cannot take the same slot. |
| Source Module | Module 4: Facility Booking |
| Target Module | Module 5: Event Proposal and Approval (Member C) |
| URL | `POST http://localhost/CampusHub/public/api/v1/bookings` |
| Function Name | createBooking |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| facilityId | Integer | Mandatory | ID of the facility | Digits only |
| bookingType | String | Mandatory | Kind of booking | club |
| eventId | Integer | Mandatory | ID of the event the venue is for | Must be an existing event |
| studentId | Integer | Optional | Student who submitted the proposal | Must be an existing student |
| startDateTime | String | Mandatory | Start of the booking, in the future | YYYY-MM-DD HH:MM:SS |
| endDateTime | String | Mandatory | End of the booking, same day, within opening hours | YYYY-MM-DD HH:MM:SS |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| bookingId | Integer | Mandatory (S only) | ID of the new booking | Digits only |
| bookingStatus | String | Mandatory (S only) | Status of the new booking | pending |
| studentClashes | Integer | Mandatory (S only) | Number of student bookings in the same slot, for facility staff to weigh | 0 or more |

## When it says no

- E with the validation message (HTTP 422).
- F `Facility not found`.
- F `<facility> cannot be booked by clubs right now`.
- F `<facility> is open HH:MM to HH:MM on one day`.
- F `Another club already requested this venue at that time`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
POST http://localhost/CampusHub/public/api/v1/bookings
X-API-KEY: <API_KEY from .env>
Content-Type: application/json
```

```json
{
  "requestID": "8d0c5e2a-1b3f-4c6d-9e7a-5f4b3c2d1e0f",
  "timeStamp": "2026-12-15 21:40:00",
  "facilityId": 2,
  "bookingType": "club",
  "eventId": 12,
  "studentId": 9,
  "startDateTime": "2026-12-30 10:00:00",
  "endDateTime": "2026-12-30 12:00:00"
}
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 21:40:00",
  "requestID": "8d0c5e2a-1b3f-4c6d-9e7a-5f4b3c2d1e0f",
  "bookingId": 231,
  "bookingStatus": "pending",
  "studentClashes": 0
}
```

A wrong request, and the real reply from the running system:

```json
{
  "requestID": "19de81d8-5505-4bc0-b7bc-4ba1ad1f020d",
  "timeStamp": "2026-12-15 22:30:00",
  "facilityId": 2,
  "bookingType": "club",
  "eventId": 999999,
  "startDateTime": "2026-12-30 10:00:00",
  "endDateTime": "2026-12-30 12:00:00"
}
```

```json
{
  "status": "E",
  "timeStamp": "2026-12-15 22:44:29",
  "requestID": "19de81d8-5505-4bc0-b7bc-4ba1ad1f020d",
  "message": "The selected event id is invalid."
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/BookingServiceController.php → createBooking()`, route in `routes/api.php`.
- **Consumed by Module 5:** `app/Services/EventService.php → submit()`: submitting a proposal requests its venue.
