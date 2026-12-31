# Booking projections and expected revenue

The Operations admin page now includes projection tables for staff, rooms, sections, services and service categories, plus total expected revenue, diary bookings, treatments and booked hours.

Projection values sum `appointment_items.price_cents` for appointment items starting within the selected date range. Cancelled and no-show appointments are excluded. This is expected service revenue from the diary, not paid/collected revenue; it does not assume future walk-ins that are not entered into the booking diary.

## Files changed
- `app/Services/OperationsService.php`
- `app/Http/Controllers/Admin/OperationsController.php`
- `resources/views/admin/operations/index.blade.php`

## How to view
Open Admin → Operations, select the date range (including future dates for forward projections), then see the Booking projections & expected revenue section beneath existing utilization and revenue reports.
