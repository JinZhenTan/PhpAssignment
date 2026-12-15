# Factory Method: creating accounts

**Member:** Ng Shao Kang (Member A). **Module:** 1. User and Role Management.

## The problem

A student account needs a `students` row (student number, programme, year). A staff or admin account needs a `staff` row (staff number, department, position). The `users` row and the profile row must be created together, in one transaction, by registration, by Student Affairs adding staff, and by the seeders. Without the pattern, each of those places would repeat the same `if student ... else staff ...` code.

## Class diagram

```mermaid
classDiagram
    direction TB
    class UserProfileFactory {
        <<abstract>>
        +createAccount(array data) User
        +for(string type)$ UserProfileFactory
        #createProfile(User user, array data)* UserProfile
        #role()* string
    }
    class StudentProfileFactory {
        #role() string
        #createProfile(User user, array data) UserProfile
    }
    class StaffProfileFactory {
        #role() string
        #createProfile(User user, array data) UserProfile
    }
    class AdminProfileFactory {
        #role() string
    }
    class UserProfile {
        <<interface>>
        +identityLine() string
    }
    class Student {
        +identityLine() string
    }
    class Staff {
        +identityLine() string
    }
    class User
    class RegisterController {
        +register(Request request)
    }
    class UserAdminController {
        +store(Request request)
    }

    UserProfileFactory <|-- StudentProfileFactory
    UserProfileFactory <|-- StaffProfileFactory
    StaffProfileFactory <|-- AdminProfileFactory
    UserProfile <|.. Student
    UserProfile <|.. Staff
    StudentProfileFactory ..> Student : creates
    StaffProfileFactory ..> Staff : creates
    UserProfileFactory ..> User : creates
    User "1" --> "0..1" Student : student
    User "1" --> "0..1" Staff : staff
    RegisterController ..> UserProfileFactory : for("student")
    UserAdminController ..> UserProfileFactory : for(type)
```

## Roles in the pattern

| Pattern role | Class | File |
|---|---|---|
| Creator (abstract) | `UserProfileFactory` | `app/Patterns/FactoryMethod/UserProfileFactory.php` |
| Factory method | `createProfile()`, with `role()` as its helper | same file |
| Template operation that calls it | `createAccount()`: one transaction creates the `users` row, then calls `createProfile()` | same file |
| Concrete creators | `StudentProfileFactory`, `StaffProfileFactory`, `AdminProfileFactory` (an admin is staff with the admin role) | `app/Patterns/FactoryMethod/` |
| Product (interface) | `UserProfile` | `app/Patterns/FactoryMethod/UserProfile.php` |
| Concrete products | `Student`, `Staff` (Eloquent models) | `app/Models/Student.php`, `app/Models/Staff.php` |
| Clients | `RegisterController::register()`, `UserAdminController::store()`, the seeders | `app/Http/Controllers/` |

## How it runs

1. The client asks for a creator: `UserProfileFactory::for('student')`.
2. It calls `createAccount($data)`. This opens a transaction and creates the `users` row with `role()`.
3. `createAccount()` calls the factory method `createProfile()`. The subclass decides which profile to build: `Student::create(...)` or `Staff::create(...)`.
4. If anything fails, the transaction rolls back and no half-made account is left.

A new account type needs one new subclass. `createAccount()` and the controllers stay unchanged.
