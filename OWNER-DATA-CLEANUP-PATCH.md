# Owner-only Administrative Data Cleanup

## Included
- Owner-only Back Office page: `/admin/data-cleanup` (also linked in System navigation for the Owner).
- Permanently delete an individual sale/order and its dependent payment, refund, payment event, commission, eTIMS invoice, feedback, treatment-session and order-item records.
- Delete closed till shifts and their cash movement/activity rows. Existing orders, payments and refunds are retained but detached from the removed shift.
- Open shifts are protected from deletion.
- Requires the operator to type `DELETE` and confirm a browser warning.
- Every action writes a detailed `admin.data_cleanup.order_deleted` or `admin.data_cleanup.shift_deleted` audit entry, including owner ID, IP, entity ID and a summary snapshot, inside the same database transaction before deletion. If the audit write fails, the transaction aborts and the records are not deleted.
- Server-side role check prevents non-owner access even if a route or form is manually called.

## Deploy
1. Deploy these source changes.
2. No migration is required.
3. Sign in as the Owner and open Back Office → System → Owner data cleanup.
4. Test only with a known demo/test sale and a closed test shift; verify the resulting event in Audit trail.

## Important
This is permanent cleanup, not a financial correction workflow. Use only for test/demo data or where the Owner has explicitly authorized deletion. Real accounting, tax and payment provider records may have external obligations; deleting a local record does not reverse a payment or erase a third-party provider record.

## Files
- `app/Http/Controllers/Admin/DataCleanupController.php`
- `resources/views/admin/data-cleanup.blade.php`
- `routes/web.php`
- `resources/views/layouts/admin.blade.php`
