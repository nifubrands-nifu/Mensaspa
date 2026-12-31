<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Front;
use App\Http\Controllers\Front\BookingController;
use App\Http\Controllers\Front\ClockController;
use App\Http\Controllers\Pos;
use App\Http\Controllers\Portal;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect(auth()->user()->homePath(request()->attributes->get('device'))) : redirect('/login'));

// ---- Device pairing --------------------------------------------------------------------------------
Route::get('/pair', [Front\PairController::class, 'show'])->name('pair');
Route::post('/pair', [Front\PairController::class, 'pair'])->middleware('throttle:20,1');
Route::post('/pair/bootstrap', [Front\PairController::class, 'bootstrap'])->middleware('throttle:10,1');
Route::post('/pair/forget', [Front\PairController::class, 'forget']);

// ---- Sign in -------------------------------------------------------------------------------------
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::get('/login/branding-image', [LoginController::class, 'brandingImage'])->name('login.branding-image');
Route::post('/login/pin', [LoginController::class, 'pin'])->middleware('throttle:20,1');
Route::post('/login/email', [LoginController::class, 'email'])->middleware('throttle:10,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ---- Wall screens: a paired "display" device shows these with nobody signed in ------------------------
Route::get('/display/leaderboard', [Front\LeaderboardController::class, 'displayPage'])->defaults('what', 'leaderboard');
Route::get('/display/rooms', [Front\LeaderboardController::class, 'displayPage'])->defaults('what', 'rooms');
Route::get('/display/data/leaderboard', [Front\LeaderboardController::class, 'displayData']);
Route::get('/display/data/rooms', [Front\LeaderboardController::class, 'displayRooms']);

// ---- Staff clock in / out kiosk (shared device, PIN only) -----------------------------------------
Route::get('/clock', [ClockController::class, 'show'])->name('clock');
Route::post('/clock', [ClockController::class, 'toggle'])->middleware('throttle:20,1');

// ---- Feedback link: no sign-in, one rating per visit ---------------------------------------------
Route::get('/feedback/{token}', [Front\FeedbackController::class, 'show'])->name('feedback');
Route::post('/feedback/{token}', [Front\FeedbackController::class, 'submit'])->middleware('throttle:10,1');

// ---- Customer loyalty wallet -----------------------------------------------------------------------
Route::get('/wallet/{token}', [Front\CustomerWalletController::class, 'show'])->name('wallet.show')->middleware('throttle:20,1');
Route::post('/wallet/{token}/gift-cards', [Front\CustomerWalletController::class, 'requestGiftCard'])->name('wallet.gift-cards.store')->middleware('throttle:10,1');
Route::get('/gift-card/checkout/{token}', [Pos\GiftCardCheckoutController::class, 'show'])->name('gift-card.checkout.show')->middleware('throttle:30,1');
Route::post('/gift-card/checkout/{token}', [Pos\GiftCardCheckoutController::class, 'authorize'])->name('gift-card.checkout.authorize')->middleware('throttle:10,1');
Route::get('/gift-card/checkout/{token}/status', [Pos\GiftCardCheckoutController::class, 'publicStatus'])->middleware('throttle:60,1');

// ---- Public online booking ------------------------------------------------------------------------
Route::get('/book', [BookingController::class, 'index'])->name('book');
Route::get('/book/{ref}', [BookingController::class, 'show'])->name('book.show');
Route::post('/book/{ref}/cancel', [BookingController::class, 'cancel']);

// ---- Signed in -----------------------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/pos', [Pos\PosController::class, 'home'])->name('pos.home');
    Route::get('/pos/sale', [Pos\PosController::class, 'sale'])->name('pos.sale')->middleware('perm:pos.sell');
    Route::get('/pos/live', [Pos\PosController::class, 'live'])->name('pos.live')->middleware('perm:pos.sell|sessions.run');
    Route::get('/pos/tickets', [Pos\PosController::class, 'tickets'])->name('pos.tickets')->middleware('perm:pos.sell');
    Route::get('/pos/shift', [Pos\PosController::class, 'shift'])->name('pos.shift')->middleware('perm:pos.sell');
    Route::get('/pos/appointments', [Pos\PosController::class, 'appointments'])->name('pos.appointments')->middleware('perm:appointments.view');
    Route::get('/pos/clients', [Pos\PosController::class, 'clients'])->name('pos.clients')->middleware('perm:customers.manage');
    // ---- Staff portal (a therapist's phone) --------------------------------------------------------
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [Portal\PortalController::class, 'home'])->name('home');
        Route::get('schedule', [Portal\PortalController::class, 'schedule'])->name('schedule');
        Route::get('rota', [Portal\PortalController::class, 'rota'])->name('rota');
        Route::get('earnings', [Portal\PortalController::class, 'earnings'])->name('earnings');
        Route::get('clients', [Portal\PortalController::class, 'clients'])->name('clients');
        Route::get('clients/{customer}', [Portal\PortalController::class, 'client'])->name('client');
        Route::post('clients/{customer}/note', [Portal\PortalController::class, 'addNote'])->name('client.note');
        Route::get('messages', [Portal\PortalController::class, 'messages'])->name('messages');
        Route::get('messages/{contact}', [Portal\PortalController::class, 'thread'])->name('thread');
        Route::post('messages/{contact}', [Portal\PortalController::class, 'send'])->name('send');
        Route::get('feedback', [Portal\PortalController::class, 'feedback'])->name('feedback');
        Route::get('leaderboard', [Portal\PortalController::class, 'leaderboard'])->name('leaderboard');
        Route::get('more', [Portal\PortalController::class, 'more'])->name('more');
    });
    Route::post('/api/staff/clock', [Portal\PortalController::class, 'clock']);
    Route::get('/me', [Pos\PosController::class, 'me'])->name('me');
    Route::get('/receipt/{order}', [Pos\PosController::class, 'receipt'])->name('receipt');
Route::get('/receipt/{order}/whatsapp-pdf/{file}', [Pos\WhatsAppReceiptController::class, 'pdf'])->name('receipt.whatsapp.pdf')->middleware('signed');
    Route::post('/receipt/{order}/print', [Pos\PosController::class, 'printReceipt'])->name('receipt.print');
    Route::post('/receipt/{order}/whatsapp', [Pos\WhatsAppReceiptController::class, 'send'])->name('receipt.whatsapp.send')->middleware('perm:pos.sell');

    // JSON used by the till screens (session + CSRF header)
    Route::prefix('api')->group(function () {
        Route::get('leaderboard', [Front\LeaderboardController::class, 'data']);
        Route::get('catalog', [Pos\CatalogApi::class, 'index']);
        Route::get('staff-list', [Pos\CatalogApi::class, 'staff']);

        Route::prefix('sessions')->group(function () {
            Route::get('live', [Pos\SessionApi::class, 'live']);
            Route::get('rooms', [Pos\SessionApi::class, 'rooms']);
            Route::post('start/{item}', [Pos\SessionApi::class, 'start']);
            Route::post('start-appointment/{appointment}', [Pos\SessionApi::class, 'startAppointment']);
            Route::post('stop-all/{order}', [Pos\SessionApi::class, 'stopAll']);
            Route::post('{session}/stop', [Pos\SessionApi::class, 'stop']);
            Route::post('{session}/extend', [Pos\SessionApi::class, 'extend']);
            Route::post('{session}/request', [Pos\SessionApi::class, 'request']);
            Route::post('{session}/approve', [Pos\SessionApi::class, 'approve']);
            Route::post('{session}/dismiss', [Pos\SessionApi::class, 'dismiss']);
        });
        Route::middleware('perm:pos.sell')->group(function () {
        Route::get('orders', [Pos\OrderApi::class, 'index']);
        Route::post('orders', [Pos\OrderApi::class, 'store']);
        Route::post('orders/from-appointment/{appointment}', [Pos\OrderApi::class, 'fromAppointment']);
        Route::get('orders/{order}', [Pos\OrderApi::class, 'show']);
        Route::post('orders/{order}/items', [Pos\OrderApi::class, 'addItem']);
        Route::patch('orders/{order}/items/{item}', [Pos\OrderApi::class, 'updateItem']);
        Route::delete('orders/{order}/items/{item}', [Pos\OrderApi::class, 'removeItem']);
        Route::put('orders/{order}/items/{item}/usage', [Pos\OrderApi::class, 'usage']);
        Route::post('orders/{order}/customer', [Pos\OrderApi::class, 'customer']);
        Route::post('orders/{order}/assignee', [Pos\OrderApi::class, 'assignee']);
        Route::post('orders/{order}/discount', [Pos\OrderApi::class, 'discount']);
        Route::post('orders/{order}/service-charge', [Pos\OrderApi::class, 'serviceCharge']);
        Route::post('orders/{order}/tip', [Pos\OrderApi::class, 'tip']);
        Route::post('orders/{order}/notes', [Pos\OrderApi::class, 'notes']);
        Route::post('orders/{order}/hold', [Pos\OrderApi::class, 'hold']);
        Route::post('orders/{order}/resume', [Pos\OrderApi::class, 'resume']);
        Route::post('orders/{order}/void', [Pos\OrderApi::class, 'void']);
        Route::post('orders/{order}/close-free', [Pos\OrderApi::class, 'closeFree']);

        Route::get('payment-methods', [Pos\PaymentApi::class, 'methods']);
        Route::post('orders/{order}/payments', [Pos\PaymentApi::class, 'charge']);
        Route::post('gift-cards/lookup', [Pos\GiftCardApi::class, 'lookup']);
        Route::post('orders/{order}/gift-cards/redeem', [Pos\GiftCardApi::class, 'redeem']);
        Route::post('orders/{order}/gift-card-checkouts', [Pos\GiftCardCheckoutController::class, 'create']);
        Route::get('orders/{order}/gift-card-checkouts/{sessionId}', [Pos\GiftCardCheckoutController::class, 'poll']);
        Route::post('orders/{order}/gift-card-checkouts/{sessionId}/consume', [Pos\GiftCardCheckoutController::class, 'consume']);
        Route::get('payments/{payment}', [Pos\PaymentApi::class, 'show']);
        Route::post('payments/{payment}/cancel', [Pos\PaymentApi::class, 'cancel']);
        Route::post('payments/{payment}/refund', [Pos\PaymentApi::class, 'refund']);
        });

        Route::middleware('perm:customers.manage|pos.sell|appointments.view')->group(function () {
        Route::get('customers', [Pos\CustomerApi::class, 'index']);
        Route::post('customers', [Pos\CustomerApi::class, 'store']);
        Route::get('customers/{customer}', [Pos\CustomerApi::class, 'show']);
        Route::put('customers/{customer}', [Pos\CustomerApi::class, 'update']);
        });

        Route::middleware('perm:pos.sell')->group(function () {
        Route::get('shift', [Pos\ShiftApi::class, 'current']);
        Route::post('shift/open', [Pos\ShiftApi::class, 'open']);
        Route::post('shift/close', [Pos\ShiftApi::class, 'close']);
        Route::post('shift/movement', [Pos\ShiftApi::class, 'movement']);
        });
        Route::post('attendance/clock-out', [Pos\ShiftApi::class, 'clockOut']);

        Route::middleware('perm:appointments.view')->group(function () {
        Route::get('appointments', [Pos\AppointmentApi::class, 'day']);
        Route::get('appointments/slots', [Pos\AppointmentApi::class, 'slots']);
        Route::post('appointments', [Pos\AppointmentApi::class, 'store'])->middleware('perm:appointments.manage');
        Route::get('appointments/{appointment}', [Pos\AppointmentApi::class, 'show']);
        Route::post('appointments/{appointment}/move', [Pos\AppointmentApi::class, 'move'])->middleware('perm:appointments.manage');
        Route::post('appointments/{appointment}/status', [Pos\AppointmentApi::class, 'status'])->middleware('perm:appointments.manage');
        Route::post('appointments/{appointment}/deposit', [Pos\AppointmentApi::class, 'deposit'])->middleware('perm:appointments.manage');
        });
    });

    // ---- Back office ------------------------------------------------------------------------------
    Route::prefix('admin')->name('admin.')->middleware('adminnet', 'perm:reports.view|services.manage|staff.manage|attendance.manage|inventory.manage|expenses.manage|customers.manage|settings.manage|payroll.manage')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('home');

        Route::get('bulk-data', [Admin\BulkDataController::class, 'index'])->name('bulk-data')->middleware('perm:services.manage|staff.manage|inventory.manage|customers.manage|payroll.manage');
        Route::get('bulk-data/{type}/template', [Admin\BulkDataController::class, 'template'])->name('bulk-data.template')->middleware('perm:services.manage|staff.manage|inventory.manage|customers.manage|payroll.manage');
        Route::get('bulk-data/{type}/export', [Admin\BulkDataController::class, 'export'])->name('bulk-data.export')->middleware('perm:services.manage|staff.manage|inventory.manage|customers.manage|payroll.manage');
        Route::post('bulk-data/{type}/import', [Admin\BulkDataController::class, 'import'])->name('bulk-data.import')->middleware('perm:services.manage|staff.manage|inventory.manage|customers.manage|payroll.manage');

        Route::middleware('perm:roles.manage')->group(function () {
            Route::get('access', [Admin\AccessController::class, 'index'])->name('access');
            Route::get('access/roles/create', [Admin\AccessController::class, 'create'])->name('access.create');
            Route::post('access/roles', [Admin\AccessController::class, 'store'])->name('access.store');
            Route::get('access/roles/{role}/edit', [Admin\AccessController::class, 'edit'])->name('access.edit');
            Route::put('access/roles/{role}', [Admin\AccessController::class, 'update'])->name('access.update');
            Route::delete('access/roles/{role}', [Admin\AccessController::class, 'destroy'])->name('access.destroy');
            Route::get('access/people/{id}', [Admin\AccessController::class, 'person'])->name('access.person');
            Route::post('access/people/{id}', [Admin\AccessController::class, 'savePerson']);
        });

        // communications hub
        Route::prefix('comms')->name('comms.')->group(function () {
            Route::middleware('perm:comms.view')->group(function () {
                Route::get('/', [Admin\CommsController::class, 'hub'])->name('hub');
                Route::get('inbox', [Admin\CommsController::class, 'inbox'])->name('inbox');
                Route::get('inbox/{contact}', [Admin\CommsController::class, 'thread'])->name('thread');
                Route::get('log', [Admin\CommsController::class, 'log'])->name('log');
            });
            Route::post('inbox/{contact}', [Admin\CommsController::class, 'reply'])->name('reply')->middleware('perm:comms.send');
            Route::post('retry/{id}', [Admin\CommsController::class, 'retry'])->name('retry')->middleware('perm:comms.send');
            Route::middleware('perm:comms.manage')->group(function () {
                Route::get('templates', [Admin\CommsController::class, 'templates'])->name('templates');
                Route::get('templates/{template}', [Admin\CommsController::class, 'editTemplate'])->name('templates.edit');
                Route::post('templates/{template}', [Admin\CommsController::class, 'saveTemplate'])->name('templates.save');
                Route::post('templates/{template}/test', [Admin\CommsController::class, 'testTemplate'])->name('templates.test');
                Route::get('settings', [Admin\CommsController::class, 'settings'])->name('settings');
            });
            Route::middleware('perm:comms.campaigns')->group(function () {
                Route::get('campaigns', [Admin\CommsController::class, 'campaigns'])->name('campaigns');
                Route::get('campaigns/new', [Admin\CommsController::class, 'newCampaign'])->name('campaigns.new');
                Route::get('campaigns/preview', [Admin\CommsController::class, 'previewCampaign'])->name('campaigns.preview');
                Route::post('campaigns', [Admin\CommsController::class, 'saveCampaign'])->name('campaigns.save');
                Route::get('campaigns/{campaign}', [Admin\CommsController::class, 'showCampaign'])->name('campaigns.show');
                Route::post('campaigns/{campaign}/send', [Admin\CommsController::class, 'sendCampaign'])->name('campaigns.send');
                Route::post('campaigns/{campaign}/cancel', [Admin\CommsController::class, 'cancelCampaign'])->name('campaigns.cancel');
            });
        });
        Route::post('integrations/{code}', [Admin\IntegrationController::class, 'save'])->name('integrations.save');
        Route::post('integrations/{code}/test', [Admin\IntegrationController::class, 'test'])->name('integrations.test');

        Route::prefix('etims')->name('etims')->group(function () {
            Route::get('/', [Admin\EtimsController::class, 'index'])->name('')->middleware('perm:etims.view');
            Route::middleware('perm:etims.manage')->group(function () {
                Route::post('init', [Admin\EtimsController::class, 'initialise'])->name('.init');
                Route::post('sync', [Admin\EtimsController::class, 'sync'])->name('.sync');
                Route::post('items', [Admin\EtimsController::class, 'saveItems'])->name('.items');
                Route::post('items/register-all', [Admin\EtimsController::class, 'registerAll'])->name('.register-all');
                Route::post('items/{kind}/{id}', [Admin\EtimsController::class, 'registerItem'])->name('.item');
                Route::post('invoices/{id}/resend', [Admin\EtimsController::class, 'resend'])->name('.resend');
            });
            Route::get('invoices/{id}', [Admin\EtimsController::class, 'invoice'])->name('.invoice')->middleware('perm:etims.view');
            Route::get('codes', [Admin\EtimsController::class, 'codes'])->name('.codes')->middleware('perm:etims.view');
        });

        Route::middleware('perm:mpesa.reconcile')->group(function () {
            Route::get('mpesa', [Admin\MpesaController::class, 'index'])->name('mpesa');
            Route::post('mpesa/{tx}/match', [Admin\MpesaController::class, 'match'])->name('mpesa.match');
            Route::post('mpesa/{tx}/ignore', [Admin\MpesaController::class, 'ignore'])->name('mpesa.ignore');
        });

        Route::middleware('perm:devices.manage')->group(function () {
            Route::get('devices', [Admin\DeviceController::class, 'index'])->name('devices');
            Route::post('devices/code', [Admin\DeviceController::class, 'code'])->name('devices.code');
            Route::post('devices/{device}/revoke', [Admin\DeviceController::class, 'revoke'])->name('devices.revoke');
            Route::post('devices/{device}', [Admin\DeviceController::class, 'update'])->name('devices.update');
        });

        Route::middleware('perm:feedback.view')->group(function () {
            Route::get('feedback', [Admin\FeedbackController::class, 'index'])->name('feedback');
            Route::get('feedback/{feedback}', [Admin\FeedbackController::class, 'show'])->name('feedback.show');
            Route::post('feedback/{feedback}', [Admin\FeedbackController::class, 'respond'])->name('feedback.respond')->middleware('perm:feedback.manage');
        });
        Route::get('operations', [Admin\OperationsController::class, 'index'])->name('operations')->middleware('perm:operations.view');
        Route::get('operations/sections/{section}', [Admin\OperationsController::class, 'section'])->name('operations.section')->middleware('perm:operations.view');
        Route::get('leaderboard', fn () => view('admin.leaderboard'))->name('leaderboard')->middleware('perm:leaderboard.view');

        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::get('reports/{key}', [Admin\ReportController::class, 'show'])->name('reports.show');

        Route::get('customer-experience-branding', [Admin\CustomerExperienceBrandingController::class, 'index'])->name('customer-experience-branding')->middleware('perm:settings.manage');
        Route::post('customer-experience-branding', [Admin\CustomerExperienceBrandingController::class, 'save'])->name('customer-experience-branding.save')->middleware('perm:settings.manage');
        Route::post('customer-experience-branding/upload', [Admin\CustomerExperienceBrandingController::class, 'upload'])->name('customer-experience-branding.upload')->middleware('perm:settings.manage');
        Route::delete('customer-experience-branding', [Admin\CustomerExperienceBrandingController::class, 'remove'])->name('customer-experience-branding.remove')->middleware('perm:settings.manage');
        Route::get('settings', [Admin\SettingsController::class, 'index'])->name('settings')->middleware('perm:settings.manage');
        Route::post('settings', [Admin\SettingsController::class, 'save'])->middleware('perm:settings.manage');
        Route::post('settings/receipt-template', [Admin\SettingsController::class, 'saveReceiptTemplate'])->name('settings.receipt-template')->middleware('perm:settings.manage');
        Route::post('settings/branding', [Admin\SettingsController::class, 'uploadBranding'])->name('settings.branding')->middleware('perm:settings.manage');
        Route::delete('settings/branding', [Admin\SettingsController::class, 'removeBranding'])->name('settings.branding.remove')->middleware('perm:settings.manage');
        Route::get('devices/printers', [Admin\DeviceManagementController::class, 'printers'])->name('devices.printers')->middleware('perm:settings.manage');
        Route::get('printer-setup', [Admin\DeviceManagementController::class, 'printers'])->name('printer-setup')->middleware('perm:settings.manage');
        Route::get('devices/printers/{printer}/edit', [Admin\DeviceManagementController::class, 'editPrinter'])->name('devices.printers.edit')->middleware('perm:settings.manage');
        Route::post('devices/printers', [Admin\DeviceManagementController::class, 'storePrinter'])->name('devices.printers.store')->middleware('perm:settings.manage');
        Route::post('devices/printers/{printer}/test', [Admin\DeviceManagementController::class, 'testPrinter'])->name('devices.printers.test')->middleware('perm:settings.manage');
        Route::post('devices/printers/{printer}/toggle', [Admin\DeviceManagementController::class, 'togglePrinter'])->name('devices.printers.toggle')->middleware('perm:settings.manage');
        Route::post('devices/printers/{printer}/default', [Admin\DeviceManagementController::class, 'defaultPrinter'])->name('devices.printers.default')->middleware('perm:settings.manage');
        Route::delete('devices/printers/{printer}', [Admin\DeviceManagementController::class, 'deletePrinter'])->name('devices.printers.delete')->middleware('perm:settings.manage');
        Route::get('devices/attendance', [Admin\DeviceManagementController::class, 'attendance'])->name('devices.attendance')->middleware('perm:attendance.manage');
        Route::get('devices/attendance/{device}/edit', [Admin\DeviceManagementController::class, 'editAttendance'])->name('devices.attendance.edit')->middleware('perm:attendance.manage');
        Route::post('devices/attendance', [Admin\DeviceManagementController::class, 'storeAttendance'])->name('devices.attendance.store')->middleware('perm:attendance.manage');
        Route::post('devices/attendance/{device}/map', [Admin\DeviceManagementController::class, 'mapUser'])->name('devices.attendance.map')->middleware('perm:attendance.manage');
        Route::post('devices/attendance/{device}/test', [Admin\DeviceManagementController::class, 'testAttendance'])->name('devices.attendance.test')->middleware('perm:attendance.manage');
        Route::delete('devices/attendance/{device}', [Admin\DeviceManagementController::class, 'removeAttendance'])->name('devices.attendance.delete')->middleware('perm:attendance.manage');
        Route::post('attendance-device-punches/{p}/process', [Admin\DeviceManagementController::class, 'processPunch'])->name('devices.attendance.process')->middleware('perm:attendance.manage');
        Route::post('settings/printer-test', [Admin\SettingsController::class, 'testPrinter'])->name('settings.printer-test')->middleware('perm:settings.manage');

        Route::get('payments', [Admin\PaymentSetupController::class, 'index'])->name('payments')->middleware('perm:payments.configure');
        Route::post('payments/{code}', [Admin\PaymentSetupController::class, 'save'])->middleware('perm:payments.configure');
        Route::post('payments/{code}/test', [Admin\PaymentSetupController::class, 'test'])->middleware('perm:payments.configure');
        Route::post('payments/{code}/action/{action}', [Admin\PaymentSetupController::class, 'action'])->middleware('perm:payments.configure');
        Route::get('payment-log', [Admin\PaymentSetupController::class, 'log'])->name('payment-log')->middleware('perm:payments.configure');

        // staff extras
        Route::get('staff/{id}/schedule', [Admin\StaffController::class, 'schedule'])->name('staff.schedule')->middleware('perm:staff.manage');
        Route::post('staff/{id}/schedule', [Admin\StaffController::class, 'saveSchedule'])->middleware('perm:staff.manage');
        Route::post('staff/{id}/time-off', [Admin\StaffController::class, 'addTimeOff'])->middleware('perm:staff.manage');
        Route::delete('staff/time-off/{id}', [Admin\StaffController::class, 'deleteTimeOff'])->middleware('perm:staff.manage');
        Route::get('attendance', [Admin\StaffController::class, 'attendance'])->name('attendance')->middleware('perm:attendance.manage');
        Route::post('attendance', [Admin\StaffController::class, 'saveAttendance'])->middleware('perm:attendance.manage');
        Route::get('rota', [Admin\StaffController::class, 'rota'])->name('rota')->middleware('perm:staff.manage');

        // commission and payroll
        Route::get('commissions', [Admin\PayrollController::class, 'commissions'])->name('commissions')->middleware('perm:commissions.view');
        Route::get('payouts', [Admin\PayrollController::class, 'index'])->name('payouts')->middleware('perm:payroll.manage');
        Route::post('payouts', [Admin\PayrollController::class, 'create'])->middleware('perm:payroll.manage');
        Route::get('payouts/{payout}', [Admin\PayrollController::class, 'show'])->name('payouts.show')->middleware('perm:payroll.manage');
        Route::post('payouts/bulk', [Admin\PayrollController::class, 'bulk'])->middleware('perm:payroll.manage');
        Route::get('payouts-bank-file', [Admin\PayrollController::class, 'bankFile'])->name('payouts.bank')->middleware('perm:wages.settle');
        Route::post('payouts/{payout}/approve', [Admin\PayrollController::class, 'approve'])->middleware('perm:payroll.manage');
        Route::post('payouts/{payout}/settle', [Admin\PayrollController::class, 'settle'])->middleware('perm:wages.settle');
        Route::post('payout-payments/{pp}/confirm-paid', [Admin\PayrollController::class, 'confirmPaid'])->middleware('perm:wages.settle');
        Route::post('payout-payments/{pp}/confirm-not-paid', [Admin\PayrollController::class, 'confirmNotPaid'])->middleware('perm:wages.settle');
        Route::post('payouts/{payout}/pay', [Admin\PayrollController::class, 'pay'])->middleware('perm:wages.settle');
        Route::post('payouts/{payout}/void', [Admin\PayrollController::class, 'void'])->middleware('perm:payroll.manage');
        Route::get('adjustments', [Admin\PayrollController::class, 'adjustments'])->name('adjustments')->middleware('perm:payroll.manage');
        Route::post('adjustments', [Admin\PayrollController::class, 'addAdjustment'])->middleware('perm:payroll.manage');
        Route::delete('adjustments/{id}', [Admin\PayrollController::class, 'deleteAdjustment'])->middleware('perm:payroll.manage');

        // expenses
        Route::post('expenses/{id}/approve', [Admin\ExpenseController::class, 'approve'])->middleware('perm:expenses.approve');
        Route::post('expenses/{id}/reject', [Admin\ExpenseController::class, 'reject'])->middleware('perm:expenses.approve');

        // purchasing and stock counts
        Route::prefix('purchasing')->name('purchasing')->group(function () {
            Route::middleware('perm:purchasing.view')->group(function () {
                Route::get('/', [Admin\PurchasingController::class, 'index'])->name('');
                Route::get('bills', [Admin\PurchasingController::class, 'bills'])->name('.bills');
                Route::get('reorder', [Admin\PurchasingController::class, 'reorder'])->name('.reorder');
            });
            Route::middleware('perm:purchasing.manage')->group(function () {
                Route::get('new', [Admin\PurchasingController::class, 'create'])->name('.create');
                Route::post('/', [Admin\PurchasingController::class, 'store'])->name('.store');
                Route::get('{po}/edit', [Admin\PurchasingController::class, 'edit'])->name('.edit');
                Route::put('{po}', [Admin\PurchasingController::class, 'update'])->name('.update');
                Route::post('{po}/act/{action}', [Admin\PurchasingController::class, 'act'])->name('.act');
            });
            Route::middleware('perm:purchasing.receive')->group(function () {
                Route::get('receive-direct', [Admin\PurchasingController::class, 'direct'])->name('.direct');
                Route::post('receive-direct', [Admin\PurchasingController::class, 'saveDirect']);
                Route::post('{po}/receive', [Admin\PurchasingController::class, 'receive'])->name('.receive');
            });
            Route::middleware('perm:purchasing.pay')->group(function () {
                Route::post('bills', [Admin\PurchasingController::class, 'addBill'])->name('.bills.add');
                Route::post('bills/{bill}/pay', [Admin\PurchasingController::class, 'payBill'])->name('.bills.pay');
            });
            Route::get('{po}/print', [Admin\PurchasingController::class, 'print'])->name('.print')->middleware('perm:purchasing.view');
            Route::get('{po}', [Admin\PurchasingController::class, 'show'])->name('.show')->middleware('perm:purchasing.view');
        });
        Route::prefix('stock-counts')->name('stocktake')->middleware('perm:stock.take')->group(function () {
            Route::get('/', [Admin\StockTakeController::class, 'index'])->name('');
            Route::post('/', [Admin\StockTakeController::class, 'store'])->name('.store');
            Route::get('{take}', [Admin\StockTakeController::class, 'show'])->name('.show');
            Route::post('{take}', [Admin\StockTakeController::class, 'save'])->name('.save');
            Route::post('{take}/post', [Admin\StockTakeController::class, 'post'])->name('.post');
            Route::post('{take}/cancel', [Admin\StockTakeController::class, 'cancel'])->name('.cancel');
        });

        // inventory
        Route::get('inventory', [Admin\InventoryController::class, 'index'])->name('inventory')->middleware('perm:inventory.manage');
        Route::get('inventory/{product}', [Admin\InventoryController::class, 'show'])->name('inventory.show')->middleware('perm:inventory.manage');
        Route::post('inventory/{product}/receive', [Admin\InventoryController::class, 'receive'])->middleware('perm:inventory.adjust');
        Route::post('inventory/{product}/count', [Admin\InventoryController::class, 'count'])->middleware('perm:inventory.adjust');
        Route::post('inventory/{product}/adjust', [Admin\InventoryController::class, 'adjust'])->middleware('perm:inventory.adjust');
        Route::get('services/{id}/recipe', [Admin\InventoryController::class, 'recipe'])->name('services.recipe')->middleware('perm:services.manage');
        Route::post('services/{id}/recipe', [Admin\InventoryController::class, 'saveRecipe'])->middleware('perm:services.manage');
        Route::get('services/{id}/staff', [Admin\InventoryController::class, 'serviceStaff'])->name('services.staff')->middleware('perm:services.manage');
        Route::post('services/{id}/staff', [Admin\InventoryController::class, 'saveServiceStaff'])->middleware('perm:services.manage');
        Route::get('services/{id}/variants', [Admin\InventoryController::class, 'variants'])->name('services.variants')->middleware('perm:services.manage');
        Route::post('services/{id}/variants', [Admin\InventoryController::class, 'saveVariants'])->middleware('perm:services.manage');

        Route::middleware('perm:customers.manage')->group(function () {
            Route::get('gift-cards', [Admin\GiftCardController::class, 'index'])->name('gift-cards');
            Route::post('gift-cards/{giftCard}/confirm-payment', [Admin\GiftCardController::class, 'confirmPayment'])->name('gift-cards.confirm-payment');
        });

        // loyalty
        Route::get('loyalty', [Admin\LoyaltyController::class, 'index'])->name('loyalty')->middleware('perm:loyalty.manage');
        Route::post('loyalty/settings', [Admin\LoyaltyController::class, 'saveSettings'])->middleware('perm:loyalty.manage');
        Route::post('loyalty/adjust', [Admin\LoyaltyController::class, 'adjust'])->middleware('perm:loyalty.manage');

        // sales, shifts, audit
        Route::get('sales', [Admin\SalesController::class, 'index'])->name('sales')->middleware('perm:reports.view');
        Route::get('sales/{order}', [Admin\SalesController::class, 'show'])->name('sales.show')->middleware('perm:reports.view');
        Route::get('shifts', [Admin\SalesController::class, 'shifts'])->name('shifts')->middleware('perm:shifts.view_all');
        Route::get('shifts/{shift}', [Admin\SalesController::class, 'shift'])->name('shifts.show')->middleware('perm:shifts.view_all');
        Route::get('audit', [Admin\SalesController::class, 'audit'])->name('audit')->middleware('perm:audit.view');
        // Owner-only destructive cleanup of test/demo transactional records.
        Route::get('data-cleanup', [Admin\DataCleanupController::class, 'index'])->name('data-cleanup');
        Route::post('data-cleanup/orders/{order}', [Admin\DataCleanupController::class, 'deleteOrder'])->name('data-cleanup.order');
        Route::post('data-cleanup/shifts/{shift}', [Admin\DataCleanupController::class, 'deleteShift'])->name('data-cleanup.shift');
        Route::get('help', fn () => view('admin.help'))->name('help');

        // everything else is a plain list + form
        Route::get('{resource}', [Admin\ResourceController::class, 'index'])->name('resource.index');
        Route::get('{resource}/create', [Admin\ResourceController::class, 'create'])->name('resource.create');
        Route::post('{resource}', [Admin\ResourceController::class, 'store'])->name('resource.store');
        Route::get('{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resource.edit');
        Route::put('{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resource.update');
        Route::delete('{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resource.destroy');
    });
});
