# Optional eTIMS fiscal checkout + filtered Owner cleanup

## Owner data cleanup
The Owner Data Cleanup page now accepts From date, To date, and a specific till shift filter. Apply the filters to narrow the visible sales and shifts before using the existing individual DELETE-confirmed actions. Choosing a shift filters sales to that shift and the shift record itself. Date filters use the record's opened_at date. Existing Owner role checks and audit log behavior remain mandatory.

## eTIMS voluntary mode
- Orders default to `non_fiscal`, so enabling eTIMS does not automatically fiscalize every paid sale.
- POS payment API accepts `etims_mode=fiscal` or `etims_mode=non_fiscal` on the charge request while the order is editable. The cashier-facing payment UI should expose an explicit radio/toggle at checkout (“Fiscal invoice to KRA” / “Non-fiscal receipt”), and send this field with each payment request. If omitted, the order remains non-fiscal.
- On completion, the existing eTIMS queue runs only when the order was explicitly marked fiscal and integration auto-submit is enabled.
- Back Office → Integrations → eTIMS → Items now has an Include checkbox for each service/product. Uncheck it for items that must not be sent/registered to KRA. The invoice payload omits disabled items.
- Item inclusion is separate from item tax classification. Fiscal orders with excluded items should be reviewed by the accountant to ensure the intended legal invoice totals/tax treatment are correct.

## Apply
Run `php artisan migrate` after deploying. Verify with a staging KRA eTIMS sandbox, not live fiscalization. Test non-fiscal checkout (no invoice), fiscal checkout (invoice queued), mixed eligible/ineligible lines, and item configuration persistence.
