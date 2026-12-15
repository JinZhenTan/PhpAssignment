# getBookingDetails

Provider: Tan Jin Zhen (Member B), Module 4: Facility Booking

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Retrieves a booking: facility, who booked it, time and status. |
| Source Module | Module 4: Facility Booking |
| Target Module | Module 5: Event Proposal and Approval (Member C); Module 8: Equipment Loan and Return (Member D) |
| URL | `GET http://localhost/CampusHub/public/api/v1/bookings/{bookingId}` |
| Function Name | getBookingDetails |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| bookingId (in URL) | Integer | Mandatory | ID of the booking | Digits only |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| bookingId | Integer | Mandatory (S only) | ID of the booking | Digits only |
| facility | Object | Mandatory (S only) | The facility booked | id, name, type, venue |
| studentId | Integer | Optional | Student who made the booking | Digits only, or null |
| eventId | Integer | Optional | Event the venue is for (club bookings) | Digits only, or null |
| bookingType | String | Mandatory (S only) | Kind of booking | personal or club |
| startDateTime | String | Mandatory (S only) | Start of the booking | YYYY-MM-DD HH:MM:SS |
| endDateTime | String | Mandatory (S only) | End of the booking | YYYY-MM-DD HH:MM:SS |
| bookingStatus | String | Mandatory (S only) | Status of the booking | pending, confirmed, checked_in, cancelled, rejected or no_show |

## When it says no

- F `Booking not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/bookings/15?requestID=dd212c85-7229-4401-af89-ec50f4f98876&timeStamp=2026-12-15+22%3A30%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:29",
  "requestID": "dd212c85-7229-4401-af89-ec50f4f98876",
  "bookingId": 15,
  "facility": {
    "id": 10,
    "name": "Discussion Room 2",
    "type": "room",
    "venue": "Library"
  },
  "studentId": 10,
  "eventId": null,
  "bookingType": "personal",
  "startDateTime": "2026-12-17 16:00:00",
  "endDateTime": "2026-12-17 17:00:00",
  "bookingStatus": "confirmed"
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/BookingServiceController.php → getBookingDetails()`, route in `routes/api.php`.
- **Consumed by Module 5:** `app/Services/EventService.php → venueBooking()`: shows the venue status on the proposal.
- **Consumed by Module 8:** `app/Services/LoanService.php → verifyBooking()`: equipment can be borrowed only for the student's own confirmed booking.
