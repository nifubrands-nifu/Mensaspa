# Staff Service Assignment

## Setup
Back Office → Staff → Add/Edit staff member → **Services this staff member offers**. Use the multi-select list to choose services they are trained to provide, then save. Existing service-to-staff assignments remain supported; the selected staff/service mapping is stored in the `staff_services` pivot.

## Behavior
- Online booking only offers staff qualified for every selected service.
- POS/appointment creation rejects assigning a service to an unqualified staff member, including manually timed appointments.
- Availability planning filters explicitly selected staff through the same qualification rules.
- Moving an appointment to another staff member checks that the staff member offers the booked service.
- If a staff member is not a therapist/bookable provider, service assignment is cleared on save.

## Deployment
No schema migration is required if the existing `staff_services` pivot table is present (the current application already uses it). Deploy changed files and run `php artisan optimize:clear`.
