MensaSpa Receipt Template Navigation Fix

The receipt template editor was present in admin/settings.blade.php but was not linked from the admin navigation. This patch adds a dedicated Tools > Receipt Template Editor link which opens Admin > Settings and jumps directly to #receipt-template-editor. The existing settings.manage permission is retained.

After replacing files, run: php artisan optimize:clear
Then sign out and back in, or hard-refresh the admin page.
