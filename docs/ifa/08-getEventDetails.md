# getEventDetails

Provider: Tang Jun Ping (Member C), Module 5: Event Proposal and Approval

## Interface Agreement

| Webservice Mechanism | Description |
|---|---|
| Protocol | RESTFUL |
| Function Description | Retrieves an event: club, time, quota, how many registered, status and its venue booking. |
| Source Module | Module 5: Event Proposal and Approval |
| Target Module | Module 4: Facility Booking (Member B) |
| URL | `GET http://localhost/CampusHub/public/api/v1/events/{eventId}` |
| Function Name | getEventDetails |

## Web Services Request Parameter (provide)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| X-API-KEY (header) | String | Mandatory | Shared team key, checked before anything else | Value of API_KEY in .env |
| requestID | String | Mandatory | Unique ID of this request. The provider sends it back unchanged in the response. | UUID, e.g. 3f2b8c1e-7a4d-4e8b-9c51-2d6f0a9b1c77 |
| timeStamp | String | Mandatory | Time when the request was made | YYYY-MM-DD HH:MM:SS |
| eventId (in URL) | Integer | Mandatory | ID of the event | Digits only |

## Web Services Response Parameter (consume)

| Field Name | Field Type | Mandatory/Optional | Description | Format |
|---|---|---|---|---|
| status | String | Mandatory | Result of the request | S: Success<br>F: Fail (a business rule said no)<br>E: Error (bad request, wrong key, system error) |
| timeStamp | String | Mandatory | Time when the response was generated | YYYY-MM-DD HH:MM:SS |
| requestID | String | Mandatory | The requestID from the request, echoed back | Same as the request |
| message | String | Optional | Why the request failed. Only present when status is F or E | Plain text |
| eventId | Integer | Mandatory (S only) | ID of the event | Digits only |
| title | String | Mandatory (S only) | Event title | Plain text |
| clubId | Integer | Mandatory (S only) | ID of the organising club | Digits only |
| clubName | String | Mandatory (S only) | Name of the organising club | Plain text |
| startDateTime | String | Mandatory (S only) | Start of the event | YYYY-MM-DD HH:MM:SS |
| endDateTime | String | Mandatory (S only) | End of the event | YYYY-MM-DD HH:MM:SS |
| quota | Integer | Mandatory (S only) | Places available | 1 or more |
| registered | Integer | Mandatory (S only) | Students registered (not waitlisted) | 0 or more |
| eventStatus | String | Mandatory (S only) | Status of the event | draft, pending, approved, rejected, cancelled or completed |
| venueBookingId | Integer | Optional | ID of the venue booking | Digits only, or null |

## When it says no

- F `Event not found`.
- E `Invalid or missing API key` (HTTP 401) and E `requestID and timeStamp are required` (HTTP 422) apply to every service.

## Example

Request:

```http
GET http://localhost/CampusHub/public/api/v1/events/4?requestID=a2e26d6b-ac89-48b1-afa7-aa2f7f901e7d&timeStamp=2026-12-15+22%3A30%3A00
X-API-KEY: <API_KEY from .env>
Accept: application/json
```

Response:

```json
{
  "status": "S",
  "timeStamp": "2026-12-15 22:44:29",
  "requestID": "a2e26d6b-ac89-48b1-afa7-aa2f7f901e7d",
  "eventId": 4,
  "title": "Beginner Badminton Clinic",
  "clubId": 1,
  "clubName": "Badminton Club",
  "startDateTime": "2027-01-10 09:00:00",
  "endDateTime": "2027-01-10 13:00:00",
  "quota": 60,
  "registered": 4,
  "eventStatus": "approved",
  "venueBookingId": 22
}
```

## Where it lives

- **Exposed by:** `app/Http/Controllers/Api/EventServiceController.php → getEventDetails()`, route in `routes/api.php`.
- **Consumed by Module 4:** `app/Http/Controllers/Facilities/FacilityAdminController.php → venueRequests()`: facility staff see which event a venue request is for.
