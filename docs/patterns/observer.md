# Observer: reacting to event activity

**Member:** Tang Jun Ping (Member C). **Module:** 6. Event Registration, Attendance and Merit.

## The problem

When a committee scans a ticket, the student must get merit points, and the activity must be logged. When a registered student cancels, the first student on the waitlist must get the free place, and that must be logged too. These reactions are separate jobs. If the scanner and the cancel code called each one directly, every new reaction would mean editing those methods.

## Class diagram

PHP's built-in `SplSubject` and `SplObserver` interfaces are used, so the subject and observers follow the standard Observer shape.

```mermaid
classDiagram
    direction TB
    class SplSubject {
        <<interface>>
        +attach(SplObserver observer) void
        +detach(SplObserver observer) void
        +notify() void
    }
    class SplObserver {
        <<interface>>
        +update(SplSubject subject) void
    }
    class EventActivity {
        +ATTENDANCE_RECORDED$ string
        +REGISTRATION_CANCELLED$ string
        -SplObjectStorage observers
        +string what
        +mixed subject
        +array outcomes
        +standard()$ EventActivity
        +attach(SplObserver observer) void
        +detach(SplObserver observer) void
        +announce(string what, mixed subject) array
        +notify() void
    }
    class MeritAwardObserver {
        +update(SplSubject activity) void
    }
    class WaitlistPromotionObserver {
        +update(SplSubject activity) void
    }
    class ActivityLogObserver {
        +update(SplSubject activity) void
    }
    class EventService {
        +cancelRegistration(Registration registration) array
        +recordAttendance(Registration registration, User scanner) array
    }
    class Attendance
    class Registration
    class MeritRecord

    SplSubject <|.. EventActivity
    SplObserver <|.. MeritAwardObserver
    SplObserver <|.. WaitlistPromotionObserver
    SplObserver <|.. ActivityLogObserver
    EventActivity o--> "0..*" SplObserver : observers
    EventService ..> EventActivity : announce()
    MeritAwardObserver ..> MeritRecord : creates
    MeritAwardObserver ..> Attendance : reads
    WaitlistPromotionObserver ..> Registration : promotes
```

## Roles in the pattern

| Pattern role | Class | File |
|---|---|---|
| Subject (interface) | `SplSubject` (PHP standard library) | built into PHP |
| Concrete subject | `EventActivity`: keeps the observers in an `SplObjectStorage`; `announce()` sets what happened and calls `notify()` | `app/Patterns/Observer/EventActivity.php` |
| Observer (interface) | `SplObserver` (PHP standard library) | built into PHP |
| Concrete observers | `MeritAwardObserver` (attendance recorded: award points, more for committee members), `WaitlistPromotionObserver` (registration cancelled: move the next waitlisted student in), `ActivityLogObserver` (logs every activity) | `app/Patterns/Observer/` |
| Client | `EventService`: the ticket scanner and the cancel action | `app/Services/EventService.php` |

## How it runs

1. A committee member scans a ticket. `EventService` records the attendance.
2. It calls `EventActivity::standard()->announce(EventActivity::ATTENDANCE_RECORDED, $attendance)`. `standard()` attaches the three observers.
3. `notify()` calls `update()` on each observer. Each one checks `what` and reacts only to the activity it cares about.
4. Observers add a line to `outcomes`, such as the points awarded or who left the waitlist. The scanner page shows these lines.

Adding a reaction, for example an email, means one new observer class and one `attach()` line. The scanner and cancel code stay unchanged.
