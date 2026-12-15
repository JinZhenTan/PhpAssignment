# Design patterns

Each member implements a different pattern. The diagrams below are drawn from the code as it is, with the same class, method and file names. They are written in Mermaid, which GitHub and VS Code draw automatically. To get an image for a report, paste the `mermaid` block into https://mermaid.live and export it as PNG or SVG.

| Member | Pattern | Module | Problem it solves | Code |
|---|---|---|---|---|
| Ng Shao Kang (A) | [Factory Method](factory-method.md) | 1. User and Role Management | Every account type needs its own profile row, created together with the user | `app/Patterns/FactoryMethod/` |
| Tan Jin Zhen (B) | [State](state.md) | 4. Facility Booking | What a booking may do next depends on its status | `app/Patterns/State/` |
| Tang Jun Ping (C) | [Observer](observer.md) | 6. Event Registration, Attendance and Merit | One event activity sets off several independent reactions | `app/Patterns/Observer/` |
| Ng Wei Hong (D) | [Strategy](strategy.md) | 8. Equipment Loan and Return | Tracked items and consumables follow different loan rules | `app/Patterns/Strategy/` |

MVC is the architecture of the whole system and is not counted as one of these patterns.
