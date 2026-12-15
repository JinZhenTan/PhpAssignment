# State: the booking lifecycle

**Member:** Tan Jin Zhen (Member B). **Module:** 4. Facility Booking.

## The problem

A booking moves through pending, confirmed, checked in, no-show, cancelled and rejected. Each action is allowed only in some states, with its own rules: a confirmed booking can be cancelled by the student only up to 60 minutes before the start, check-in is open only around the start time, and a finished booking cannot change at all. Without the pattern, every action would need a growing `if ($status === ...)` chain, repeated in controllers, the scanner, the no-show sweep and the web service.

## Class diagram

```mermaid
classDiagram
    direction TB
    class Booking {
        +string status
        +state() BookingState
        +approve(int staffId) void
        +reject(int staffId) void
        +cancel() void
        +cancelByStaff() void
        +checkIn() void
        +markNoShow() void
    }
    class BookingState {
        <<interface>>
        +name() string
        +label() string
        +allowedActions() array
        +approve(Booking booking, int staffId) void
        +reject(Booking booking, int staffId) void
        +cancel(Booking booking) void
        +cancelByStaff(Booking booking) void
        +checkIn(Booking booking) void
        +markNoShow(Booking booking) void
    }
    class AbstractBookingState {
        <<abstract>>
        +label() string
        +allowedActions() array
        +approve(Booking booking, int staffId) void
        +reject(Booking booking, int staffId) void
        +cancel(Booking booking) void
        +cancelByStaff(Booking booking) void
        +checkIn(Booking booking) void
        +markNoShow(Booking booking) void
        #moveTo(Booking booking, string status, array extra) void
    }
    class PendingState {
        +name() string
        +allowedActions() array
        +approve(Booking booking, int staffId) void
        +reject(Booking booking, int staffId) void
        +cancel(Booking booking) void
        +cancelByStaff(Booking booking) void
    }
    class ConfirmedState {
        +name() string
        +allowedActions() array
        +cancel(Booking booking) void
        +cancelByStaff(Booking booking) void
        +checkIn(Booking booking) void
        +markNoShow(Booking booking) void
    }
    class CheckedInState {
        +name() string
        +label() string
    }
    class NoShowState {
        +name() string
        +label() string
    }
    class CancelledState {
        +name() string
        +label() string
    }
    class RejectedState {
        +name() string
        +label() string
    }
    class InvalidBookingTransition {
        +make(string action, BookingState state)$ InvalidBookingTransition
    }
    class BookingService {
        +createPersonal(User user, Facility facility, Carbon start, Carbon end) Booking
        +sweepNoShows() int
        +closeFacility(Facility facility, string reason) int
    }

    Booking ..> BookingState : delegates to state()
    BookingState <|.. AbstractBookingState
    AbstractBookingState <|-- PendingState
    AbstractBookingState <|-- ConfirmedState
    AbstractBookingState <|-- CheckedInState
    AbstractBookingState <|-- NoShowState
    AbstractBookingState <|-- CancelledState
    AbstractBookingState <|-- RejectedState
    AbstractBookingState ..> InvalidBookingTransition : throws
    BookingService ..> Booking : uses
```

`RuntimeException` is the parent of `InvalidBookingTransition`; it is left out of the drawing.

## Transitions

```mermaid
stateDiagram-v2
    [*] --> pending : club venue request
    [*] --> confirmed : student books a free slot
    pending --> confirmed : approve()
    pending --> rejected : reject()
    pending --> cancelled : cancel() / cancelByStaff()
    confirmed --> checked_in : checkIn() inside the check-in window
    confirmed --> no_show : markNoShow() after the window closes
    confirmed --> cancelled : cancel() up to 60 min before / cancelByStaff()
    checked_in --> [*]
    no_show --> [*]
    cancelled --> [*]
    rejected --> [*]
```

## Roles in the pattern

| Pattern role | Class | File |
|---|---|---|
| Context | `Booking`: `state()` picks the state object from `status`; each action calls the same method on it | `app/Models/Booking.php` |
| State (interface) | `BookingState` | `app/Patterns/State/BookingState.php` |
| Shared default behaviour | `AbstractBookingState`: every action throws `InvalidBookingTransition` unless a state overrides it; `moveTo()` saves the new status | `app/Patterns/State/AbstractBookingState.php` |
| Concrete states | `PendingState`, `ConfirmedState`, `CheckedInState`, `NoShowState`, `CancelledState`, `RejectedState` | `app/Patterns/State/` |
| Clients | `BookingService`, `BookingController`, `FacilityAdminController`, `FaultController`, the no-show sweep | `app/Services/`, `app/Http/Controllers/Facilities/` |

## How it runs

1. A student taps Cancel. The controller calls `$booking->cancel()`.
2. `Booking::cancel()` calls `$this->state()->cancel($this)`. For a confirmed booking that is `ConfirmedState`.
3. `ConfirmedState::cancel()` checks the 60-minute rule, then `moveTo()` saves `cancelled`.
4. If the booking had been checked in already, `CheckedInState` does not override `cancel()`, so the inherited method throws `InvalidBookingTransition` and the page shows the reason.

The pages ask `allowedActions()` to decide which buttons to show, so the buttons and the rules always agree.
