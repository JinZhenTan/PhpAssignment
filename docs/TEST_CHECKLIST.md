# Campus Hub manual test checklist

Prepared by Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D). Each module section names the member who owns it.

Open http://localhost/CampusHub/public/ and sign in with the accounts below.
Every demo account uses the password in `database/seeders/DatabaseSeeder.php`.
Student emails end in `@student.tarc.edu.my`; staff emails end in `@tarc.edu.my`.

Dates in the demo data are relative to the day you seed, so run
`php artisan migrate:fresh --seed` first. Run it again to undo your test changes.

## Accounts to use

| Role | Account | Why this one |
|---|---|---|
| Student Affairs (admin) | rachel.ooi | All admin pages, and also passes facility pages |
| Facilities officer | siti.nurhaliza | Venue requests, faults, check-in scanner, loan counter |
| Facilities assistant | muhammad.faris | A second facility staff account |
| Advisor | lee.chonghao | Advises Badminton Club and Ping Pong Club |
| Advisor (other clubs) | yeoh.siewlan | Not the Badminton Club advisor, so is refused there |
| Club president | tan.meiling | President of Badminton Club |
| Club secretary | arjun.nair | Secretary of Badminton Club |
| Student | aiman.rahman | Bookings, tickets, 2 rackets on loan, merit |
| Student with booking ban | wong.jiahui | 3 no-shows, banned from booking |
| Student with borrowing ban | hafiz.ismail | Overdue basketball, banned from borrowing |
| New-data president | deepa.raman | President of Music Society |
| New-data student | yeoh.shu.qi | Ordinary student with history |

Tick each box when the result matches.

## Module 1: users and roles (admin)

Owner: Ng Shao Kang (Member A)

- [ ] Sign in as aiman.rahman and open `/users` by URL. Expect a 403 page.
- [ ] Enter a wrong password 5 times for any account. Expect "Too many sign-in attempts".
- [ ] Register a new student at `/register`. Expect to land on the student overview.
- [ ] As rachel.ooi, open Users and roles. Search by name, then by student number, and filter by role.
- [ ] Create a staff account. Expect it to appear in the list with a staff profile.
- [ ] Open aiman.rahman and try to deactivate. Expect it to be blocked, because Aiman has equipment on loan.
- [ ] Open tan.meiling and try to deactivate. Expect it to be blocked, because she is a club president.
- [ ] Open Bans. Expect active bans for Wong Jia Hui (booking) and Hafiz Ismail (borrowing).
- [ ] Open the Ended tab. Expect ended and lifted bans.
- [ ] Lift Wong Jia Hui's ban with a reason. Expect her to be able to book again.
- [ ] Use Forgot password on the sign-in page. Expect the reset link in `storage/logs/laravel.log`, because mail goes to the log.
- [ ] Open the reset link and set a new password. Expect to sign in with it.
- [ ] Open System settings, change Committee bonus and save. Expect "Settings saved".
- [ ] Remove `hall` from the facility types and save. Expect a refusal, because facilities still use it.

## Module 2: clubs

Owner: Ng Shao Kang (Member A)

- [ ] As yeoh.shu.qi, open My clubs and request to join a club. Expect the request to show as pending.
- [ ] Ask again for the same club. Expect a refusal.
- [ ] As tan.meiling, open Committee, then Join requests. Expect 3 waiting. Approve one and reject one.
- [ ] As arjun.nair (secretary), approve a request. Expect it to work.
- [ ] As arjun.nair, try to hand over the presidency. Expect a refusal.
- [ ] As tan.meiling, open Positions and appoint a member as treasurer. Expect the previous treasurer to become a member.
- [ ] As tan.meiling, hand the presidency to another member. Expect her to become a member.
- [ ] As any student, apply for a new club with fewer than 5 founders. Expect a refusal.
- [ ] As rachel.ooi, open Club applications. Reject Photography Club without a comment. Expect a refusal.
- [ ] Approve Photography Club. Expect Aiman Rahman to become its president.
- [ ] Open the Dashboard. Expect a note that Ping Pong Club has no active president.
- [ ] Appoint a president for Ping Pong Club. Expect the note to disappear.

## Modules 3 and 4: facilities, faults, bookings

Owner: Tan Jin Zhen (Member B)

- [ ] As aiman.rahman, open Campus map and click venue 6 (Dewan). Expect the 3 courts and the whole hall.
- [ ] Book Badminton Court Right for 2 hours within the next 7 days. Expect a green rule checklist, then a QR booking pass.
- [ ] Try a 3-hour booking. Expect a refusal (2 hours at most).
- [ ] Try a second badminton court on the same day. Expect a refusal (one per facility type per day).
- [ ] Try a date more than 7 days ahead. Expect a refusal.
- [ ] Try Badminton Court Middle. Expect it to show as under maintenance.
- [ ] Try the Whole hall. Expect "Clubs only".
- [ ] As wong.jiahui, try any booking. Expect the booking ban to stop it.
- [ ] As aiman.rahman, cancel a booking more than 60 minutes before it starts. Expect it in the Cancelled tab.
- [ ] As siti.nurhaliza, open the Check-in scanner and enter the reference shown on a pass. Expect check-in to open 15 minutes before the start and close 15 minutes after.
- [ ] Check in the same booking twice. Expect the second attempt to be refused.
- [ ] Leave a confirmed booking without checking in until 15 minutes after its start. Expect it to become a no-show. The third no-show in 30 days creates a 7-day booking ban.
- [ ] As aiman.rahman, report a fault with `<script>alert(1)</script>` in the text. Expect it to show as plain text on the Faults page.
- [ ] As siti.nurhaliza, open Faults. Start repair on the Table Tennis Room fault, then close the facility. Expect its future bookings to be cancelled and not counted as no-shows.
- [ ] Mark the fault fixed. Expect the facility to be available again.
- [ ] As siti.nurhaliza, open Facilities. Add a facility, edit its opening hours and set it inactive.
- [ ] Open Venue requests. Approve the Whole hall request for Inter-varsity Friendly. Expect clashing student court bookings to be cancelled, and the count shown.

## Modules 5 and 6: events, registration, attendance, merit

Owner: Tang Jun Ping (Member C)

- [ ] As tan.meiling, open Proposals, then New proposal. Save as draft, edit it, then submit with a venue. Expect the status Pending and a pending venue request.
- [ ] Submit a proposal at a venue and time that is taken. Expect a refusal with the clash.
- [ ] As yeoh.siewlan, open the review page for a Badminton Club proposal. Expect a 403 page.
- [ ] As lee.chonghao, open Proposals to review. Reject one without a reason; expect a refusal. Reject one with a reason; it works.
- [ ] Approve Inter-varsity Friendly. Students can register only once Facilities has also approved the venue.
- [ ] As yeoh.shu.qi, open Events. Register for Year-end Concert and open the QR ticket.
- [ ] Register for Chess for Beginners (full, quota 10). Expect to be put on the waitlist.
- [ ] As a student registered for Chess for Beginners, cancel. Expect the earliest waitlisted student to be promoted.
- [ ] As tan.meiling, open the Door scanner for an event and scan a ticket more than 30 minutes before the start. Expect a refusal.
- [ ] Scan once the door is open. Expect attendance and merit; a committee member of the club gets the extra bonus.
- [ ] Scan the same ticket again. Expect a refusal.
- [ ] Scan a waitlisted ticket. Expect a refusal.
- [ ] As deepa.pillai, open Merit. Expect the highest total in the demo data, with history per event.
- [ ] Open Profile. Expect the same merit total.

## Modules 7 and 8: equipment and loans

Owner: Ng Wei Hong (Member D)

- [ ] As yeoh.shu.qi, open Borrow equipment and request 2 tracked items. Expect a request for the counter.
- [ ] As aiman.rahman (2 rackets already out), request another tracked item. Expect a refusal (2 at most).
- [ ] As hafiz.ismail, try to borrow. Expect the borrowing ban to stop it.
- [ ] As a student with a request, cancel it before collection. Expect the item to become available again.
- [ ] As siti.nurhaliza, open the Loan counter. Find tan.meiling's request by student number or LN number and hand it over.
- [ ] Return one of Aiman's rackets in good condition. Expect it to be available again.
- [ ] Return an item as damaged without a note. Expect a refusal; with a note it works.
- [ ] Open the Overdue tab. Expect Hafiz Ismail's basketball.
- [ ] Return an item after 22:00 on its due day. Expect a late return, counted as an incident. Three incidents in 30 days create a 7-day borrowing ban.
- [ ] Open Inventory. Add a new equipment type, add tagged items, mark an item retired, and restock a consumable.

## Web services (Postman or curl)

Send the header `X-API-KEY` with the value of `API_KEY` from `.env`.
Add `requestID` and `timeStamp` to every request.
Base URL: `http://localhost/CampusHub/public/api/v1`

- [ ] `GET users/{id}` and `GET users/{id}/restrictions?type=booking_ban`
- [ ] `POST restrictions`
- [ ] `GET clubs/{id}/members`
- [ ] `GET facilities/{id}/availability?startDateTime=...&endDateTime=...`
- [ ] `POST bookings`
- [ ] `GET bookings/{id}`
- [ ] `GET events/{id}`
- [ ] `GET students/{id}/merit`
- [ ] `GET equipment/availability?category=badminton`
- [ ] `GET students/{id}/loans`
- [ ] A wrong API key, or a missing requestID. Expect status `E`.
- [ ] An unknown ID. Expect status `F`.
- [ ] Every call writes a line to `storage/logs/services-<date>.log`.

## Per-role menus

- [ ] Sign in once with each role and check that the menu shows only that role's pages, and that each dashboard's figures match the pages they link to.

## Calendar (every role)

- [ ] As aiman.rahman, open Calendar. Expect your bookings, registered events, other campus events and equipment due back, each in its own colour.
- [ ] Untick Campus events. Expect only your own items to stay.
- [ ] Switch to Week, then Next 30 days. Expect the same items as a week grid and as a day-by-day list.
- [ ] Pick a facility in the drop-down. Expect its busy times, with other students' bookings shown only as "Booked".
- [ ] On a facility's booking page, press "When is it free?". Expect that facility's week.
- [ ] As wong.jiahui, open Calendar. Expect "Booking ban ends" on the last day of the ban.
- [ ] As tan.meiling, expect Badminton Club proposals that are draft, pending or rejected under Club proposals.
- [ ] As lee.chonghao, expect pending proposals from Badminton and Ping Pong Club. Click one to open the review.
- [ ] As siti.nurhaliza, expect every facility booking, equipment due back and open fault reports.
- [ ] As rachel.ooi, expect pending proposals from every club and ban end dates as well.
- [ ] On every dashboard, expect a "Your next 7 days" strip that links into the calendar.

## Notifications (every role)

- [ ] As tan.meiling, cancel Beginner Badminton Clinic from Event proposals with a reason. Sign in as a student who registered. Expect a red "is cancelled" notice with the reason, and the event page showing it is cancelled.
- [ ] Register for a full event (waitlist), then cancel a registered place as another student. Expect the waitlisted student to get "You have a place".
- [ ] Scan a ticket at the door. Expect the student to get "Attendance recorded" with the merit points.
- [ ] As rachel.ooi, add a ban, then lift it. Expect the student to get both notices.
- [ ] As siti.nurhaliza, mark a fault fixed. Expect the student who reported it to be told.
- [ ] Open a notice. Expect it to go to the page it is about and to stop counting on the bell. Press Mark all as read.

## Clubs and events (new functions)

- [ ] As aiman.rahman, open My clubs and click a club name. Expect its page with committee, advisor, members and events, and Ask to join.
- [ ] On Events, search "badminton" and pick a category. Expect only matching events. Press Clear.
- [ ] As tan.meiling (president), remove an ordinary member with a reason. Expect the student to be told. Committee members have no Remove button.
- [ ] As tan.meiling, open Attendees for an approved or held event and download the CSV.

## Club announcements and pictures
- [ ] As tan.meiling, open Committee, then Announcements. Write a title and message, add a picture, and press Send to members. Expect "Sent to 8 members".
- [ ] As aiman.rahman (a Badminton Club member), open Notifications. Expect the announcement. Open the club page. Expect it under Announcements with the picture; click the picture to see it large.
- [ ] As aiman.rahman, open My clubs. Expect "Latest from your clubs" with the newest announcements.
- [ ] As kavin.raj (not in Badminton Club), open the Badminton Club page. Expect "For members only" instead of the announcements.
- [ ] As tan.meiling, delete an announcement from the "..." menu. Expect it gone from the club page.
- [ ] As tan.meiling, change the club logo on the Announcements page. As chong.kaixuan (treasurer), expect no upload, only a note.
- [ ] As siti.nurhaliza, open Inventory, press Update on an item, set it to Damaged and add a condition photo. Expect the photo beside its condition.

## Side menu, maintenance closures, waiting for a slot, fault Me too, camera scanning
- [ ] As aiman.rahman, look at the side menu. Expect a "Your clubs" group with each club. Click a group heading to fold it; reload and expect it to stay folded. A group holding the open page always stays open.
- [ ] As siti.nurhaliza, open Facilities, edit Badminton Court Left, and under Planned closures press Plan a closure for tomorrow 08:00 to 12:00 with a reason. Expect the closure listed and a count of bookings cancelled.
- [ ] As a student, book Badminton Court Left tomorrow. Expect 08:00 to 11:00 shown as Maintenance with the reason above the grid, and booking inside it refused with "Closed for maintenance".
- [ ] As a student who had a booking inside the closure, open Notifications. Expect "Booking cancelled" saying it does not count as a no-show.
- [ ] As tan.meiling, propose an event in a hall during a planned closure and press Check availability. Expect "closed for maintenance" with the dates.
- [ ] As student 1, book a free hour. As student 2, open the same day and press Notify me on that hour. Expect "Waiting" on the hour and a "Waiting for a slot" box on My bookings.
- [ ] As student 1, cancel the booking. As student 2, open Notifications. Expect "A slot you wanted is free" with a link to book it.
- [ ] As student 1, report a fault on a court. As student 2, open Report a fault and choose the same court. Expect "Already reported here" with that fault; press Me too. Expect "+1 me too" on the staff Fault reports page.
- [ ] As siti.nurhaliza, press Mark fixed on that fault, write what was done and add an after photo. As students 1 and 2, expect "Fault fixed" with the note, and under Your reports the note and the after photo.
- [ ] As siti.nurhaliza, open Check-in scanner on a phone at https://(laptop IP)/PhpAssignment/public and press Use camera. Allow the camera and hold a booking QR pass in the frame. Expect the booking to open for check-in.

## Reports and web services

- [ ] As siti.nurhaliza, open Reports. Expect facilities, equipment and faults for the last 30 days. Change the dates and download each CSV.
- [ ] As rachel.ooi, open Reports. Expect events and clubs as well.
- [ ] As rachel.ooi, open Web services. Expect calls per service with S, F and E counts. Press Check services now. Expect the 9 read services to answer S.
- [ ] As rachel.ooi, export Users and roles to CSV. Expect no passwords in the file.

## Fixes from the full system test

- [ ] As tan.meiling, open Positions and press Vacate next to the secretary. Expect the post to show Vacant and the student to stay a member.
- [ ] As tan.meiling, appoint a member who already sits on another club's committee. Expect the reason shown under the table.
- [ ] As tan.meiling, propose an event in DK A with a quota of 500. Expect "DK A holds 150 people" at the top of the form.
- [ ] As siti.nurhaliza, close a facility for one fault while it has a second open fault. Mark the second fixed. Expect the facility to stay closed until the first is fixed.
- [ ] As aiman.rahman, open Borrow equipment. Expect only today's bookings in the booking list.
- [ ] As rachel.ooi, try to deactivate lee.chonghao. Expect "advises Badminton Club and Ping Pong Club". Deactivate arjun.nair. Expect the secretary post to become vacant and the committee to be told.

## Fixes from the final test

- [ ] As aiman.rahman, type "badminton" in the top search box and press Enter. Expect the courts, Badminton Club and its events, each opening the right page.
- [ ] As siti.nurhaliza, search "BR-0". Expect racket tags. As rachel.ooi, search a student's name. Expect their user record.
- [ ] Search "%%". Expect "Nothing matches", not every record.
- [ ] As rachel.ooi, open your own user record and set the role to Staff. Expect "You cannot remove your own admin access".
- [ ] As aiman.rahman, register for an event, then for another event at an overlapping time. Expect "You already have a place at ..." naming the first event.
- [ ] As tan.meiling, propose an event for today at a start time that has passed. Expect the error under Starts.
- [ ] Open any page that does not exist. Expect "Page not found" with Go to overview and Go back.
- [ ] On a phone (or a narrow window), expect a Menu button in the top bar instead of the menu filling the screen. At 1024 pixels wide, expect the action buttons on wide tables to stay visible.
- [ ] Messages read "1 booking", "2 bookings" (never "booking(s)"). Reports show "Table tennis", not "ping_pong".

## Security of accounts

- [ ] Sign in as the same user in two browsers. Change the password in one. Expect the other to be signed out.
