<?php

use App\Enums\ScreenshotSlot;
use App\Http\Controllers\AccountRecoveryController;
use App\Http\Controllers\AppointmentsController;
use App\Http\Controllers\BillDraftsController;
use App\Http\Controllers\BillGstCorrectionsController;
use App\Http\Controllers\BillsController;
use App\Http\Controllers\BranchesController;
use App\Http\Controllers\BranchSwitcherController;
use App\Http\Controllers\BridalEngagementBillsController;
use App\Http\Controllers\BridalEngagementsController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\DesignationsController;
use App\Http\Controllers\EmailConfirmationController;
use App\Http\Controllers\ExpenseCategoriesController;
use App\Http\Controllers\ExpensesController;
use App\Http\Controllers\IncentiveProgressController;
use App\Http\Controllers\IncentiveSettingsController;
use App\Http\Controllers\InventoryCategoriesController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LowStockReportController;
use App\Http\Controllers\MembershipPlansController;
use App\Http\Controllers\MembershipsController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentWebhooksController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileEmailController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\SalonLoginController;
use App\Http\Controllers\ScreenshotImagesController;
use App\Http\Controllers\SearchFilesController;
use App\Http\Controllers\ServiceCategoriesController;
use App\Http\Controllers\ServiceProductsController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\ServiceTaxRatesController;
use App\Http\Controllers\StaffBonusesController;
use App\Http\Controllers\StaffLeaveRequestsController;
use App\Http\Controllers\StaffLoginController;
use App\Http\Controllers\StaffsController;
use App\Http\Controllers\StaffTargetsController;
use App\Http\Controllers\StockAdjustmentsController;
use App\Http\Controllers\StockCountsController;
use App\Http\Controllers\StockPurchasesController;
use App\Http\Controllers\StopImpersonationController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SubscriptionPaymentsController;
use App\Http\Controllers\SubscriptionPlansController;
use App\Http\Controllers\SubscriptionTransactionsController;
use App\Http\Controllers\SuperAdmin\EmailSenderSettingsController;
use App\Http\Controllers\SuperAdmin\EmailSettingsController;
use App\Http\Controllers\SuperAdmin\GraphSettingsController;
use App\Http\Controllers\SuperAdmin\MarketingPostsController;
use App\Http\Controllers\SuperAdmin\MarketingSettingsController;
use App\Http\Controllers\SuperAdmin\NotificationEmailsController;
use App\Http\Controllers\SuperAdmin\OwnerEmailController;
use App\Http\Controllers\SuperAdmin\PaymentGatewaysController;
use App\Http\Controllers\SuperAdmin\PaymentTransactionsController;
use App\Http\Controllers\SuperAdmin\PlansController;
use App\Http\Controllers\SuperAdmin\PlatformAdminsController;
use App\Http\Controllers\SuperAdmin\RecoverySettingsController;
use App\Http\Controllers\SuperAdmin\RevenueController;
use App\Http\Controllers\SuperAdmin\RolesController as SuperAdminRolesController;
use App\Http\Controllers\SuperAdmin\ScreenshotsController;
use App\Http\Controllers\SuperAdmin\SmtpSettingsController;
use App\Http\Controllers\SuperAdmin\SubscriptionSettingsController;
use App\Http\Controllers\SuperAdmin\SuperAdminActivityLogsController;
use App\Http\Controllers\SuperAdmin\SuperAdminProfileController;
use App\Http\Controllers\SuperAdmin\TenantsController;
use App\Http\Controllers\SuperAdmin\TenantSubscriptionController;
use App\Http\Controllers\SuperAdmin\TenantUserImpersonationController;
use App\Http\Controllers\SuperAdmin\TenantUsersController;
use App\Http\Controllers\SuperAdmin\TrialExtensionsController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdminLoginController;
use App\Http\Controllers\TenantDashboardController;
use App\Http\Controllers\TenantSettingsController;
use App\Http\Controllers\TimeSlotsController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\WalkInsController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

$mainDomain = config('tenancy.main_domain');

/**
 * Registers the full tenant admin panel's routes. Called twice: once under
 * the {subdomain}.mainDomain domain (bare names, e.g. "services.index"),
 * and once under mainDomain/{slug} (each name suffixed ".bySlug", e.g.
 * "services.index.bySlug") so TenantUrl::route() can resolve either style
 * from a single call site without callers needing to know which one is
 * active for the current request.
 */
$registerTenantRoutes = function (string $nameSuffix = ''): void {
    Route::get('/login', [LoginController::class, 'create'])->name("login{$nameSuffix}");
    Route::post('/login', [LoginController::class, 'store'])->name("login.store{$nameSuffix}");
    Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name("logout{$nameSuffix}");

    Route::post('/subscription/payment/{gateway}/callback', [SubscriptionController::class, 'callback'])
        ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, AddQueuedCookiesToResponse::class, PreventRequestForgery::class])
        ->name("subscription.callback{$nameSuffix}");

    Route::middleware('auth')->group(function () use ($nameSuffix): void {
        Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name("tenant.dashboard{$nameSuffix}");

        Route::get('/profile', [ProfileController::class, 'show'])->name("profile.show{$nameSuffix}");
        Route::get('/change-password', [PasswordController::class, 'edit'])->name("password.edit{$nameSuffix}");
        Route::put('/change-password', [PasswordController::class, 'update'])->name("password.update{$nameSuffix}");
        Route::get('/profile/email', [ProfileEmailController::class, 'edit'])->name("profileEmail.edit{$nameSuffix}");
        Route::put('/profile/email', [ProfileEmailController::class, 'update'])->middleware('throttle:6,1')->name("profileEmail.update{$nameSuffix}");
        Route::post('/profile/email/resend', [ProfileEmailController::class, 'resend'])->middleware('throttle:3,1')->name("profileEmail.resend{$nameSuffix}");

        Route::delete('/impersonation', [StopImpersonationController::class, 'destroy'])->name("impersonation.stop{$nameSuffix}");

        Route::middleware('permission:subscription.view')->group(function () use ($nameSuffix): void {
            Route::get('/subscription', [SubscriptionController::class, 'show'])->name("subscription.show{$nameSuffix}");
            Route::get('/subscription/plans', [SubscriptionPlansController::class, 'index'])->name("subscription.plans{$nameSuffix}");
            Route::get('/subscription/transactions', [SubscriptionTransactionsController::class, 'index'])->name("subscription.transactions.index{$nameSuffix}");
            Route::get('/subscription/payments', [SubscriptionPaymentsController::class, 'index'])->name("subscription.payments.index{$nameSuffix}");
        });

        Route::middleware('permission:subscription.manage')->group(function () use ($nameSuffix): void {
            Route::post('/subscription/checkout', [SubscriptionController::class, 'checkout'])->middleware('throttle:10,1')->name("subscription.checkout{$nameSuffix}");
            Route::post('/subscription/transactions/{transactionId}/refresh', [SubscriptionTransactionsController::class, 'refresh'])->whereNumber('transactionId')->middleware('throttle:20,1')->name("subscription.transactions.refresh{$nameSuffix}");
        });

        Route::middleware('permission:staff.view')->group(function () use ($nameSuffix): void {
            Route::get('/staff', [StaffsController::class, 'index'])->name("staff.index{$nameSuffix}");
            Route::get('/staff/leave-requests', [StaffLeaveRequestsController::class, 'index'])->name("staff.leaveRequests.index{$nameSuffix}");
            Route::get('/staff/designations', [DesignationsController::class, 'index'])->name("designations.index{$nameSuffix}");
        });

        Route::middleware('permission:staff.create')->group(function () use ($nameSuffix): void {
            Route::get('/staff/create', [StaffsController::class, 'create'])->name("staff.create{$nameSuffix}");
            Route::post('/staff', [StaffsController::class, 'store'])->name("staff.store{$nameSuffix}");
            Route::get('/staff/designations/create', [DesignationsController::class, 'create'])->name("designations.create{$nameSuffix}");
            Route::post('/staff/designations', [DesignationsController::class, 'store'])->name("designations.store{$nameSuffix}");
        });

        Route::middleware('permission:staff.edit')->group(function () use ($nameSuffix): void {
            Route::get('/staff/{staff}/edit', [StaffsController::class, 'edit'])->name("staff.edit{$nameSuffix}");
            Route::put('/staff/{staff}', [StaffsController::class, 'update'])->name("staff.update{$nameSuffix}");
            Route::post('/staff/leave-requests', [StaffLeaveRequestsController::class, 'store'])->name("staff.leaveRequests.store{$nameSuffix}");
            Route::put('/staff/leave-requests/{leaveRequest}', [StaffLeaveRequestsController::class, 'update'])->name("staff.leaveRequests.update{$nameSuffix}");
            Route::get('/staff/designations/{designation}/edit', [DesignationsController::class, 'edit'])->name("designations.edit{$nameSuffix}");
            Route::put('/staff/designations/{designation}', [DesignationsController::class, 'update'])->name("designations.update{$nameSuffix}");
            Route::put('/staff/{staff}/login/disable', [StaffLoginController::class, 'disable'])->name("staff.login.disable{$nameSuffix}");
            Route::put('/staff/{staff}/login/enable', [StaffLoginController::class, 'enable'])->name("staff.login.enable{$nameSuffix}");
        });

        Route::middleware('permission:staff.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/staff/{staff}', [StaffsController::class, 'destroy'])->name("staff.destroy{$nameSuffix}");
            Route::delete('/staff/designations/{designation}', [DesignationsController::class, 'destroy'])->name("designations.destroy{$nameSuffix}");
        });

        Route::middleware('permission:staff.view')->group(function () use ($nameSuffix): void {
            Route::get('/staff/{staff}', [StaffsController::class, 'show'])->name("staff.show{$nameSuffix}");
        });

        Route::middleware('permission:services.view')->group(function () use ($nameSuffix): void {
            Route::get('/services', [ServicesController::class, 'index'])->name("services.index{$nameSuffix}");
            Route::get('/services/categories', [ServiceCategoriesController::class, 'index'])->name("serviceCategories.index{$nameSuffix}");
        });

        Route::middleware('permission:services.create')->group(function () use ($nameSuffix): void {
            Route::get('/services/create', [ServicesController::class, 'create'])->name("services.create{$nameSuffix}");
            Route::post('/services', [ServicesController::class, 'store'])->name("services.store{$nameSuffix}");
            Route::get('/services/categories/create', [ServiceCategoriesController::class, 'create'])->name("serviceCategories.create{$nameSuffix}");
            Route::post('/services/categories', [ServiceCategoriesController::class, 'store'])->name("serviceCategories.store{$nameSuffix}");
        });

        Route::middleware('permission:services.edit')->group(function () use ($nameSuffix): void {
            Route::get('/services/{service}/edit', [ServicesController::class, 'edit'])->name("services.edit{$nameSuffix}");
            Route::put('/services/{service}', [ServicesController::class, 'update'])->name("services.update{$nameSuffix}");
            Route::get('/services/{service}/tax-rates/create', [ServiceTaxRatesController::class, 'create'])->name("services.taxRates.create{$nameSuffix}");
            Route::post('/services/{service}/tax-rates', [ServiceTaxRatesController::class, 'store'])->name("services.taxRates.store{$nameSuffix}");
            Route::delete('/services/{service}/tax-rates/{taxRate}', [ServiceTaxRatesController::class, 'destroy'])->name("services.taxRates.destroy{$nameSuffix}");
            Route::post('/services/{service}/products', [ServiceProductsController::class, 'store'])->name("services.products.store{$nameSuffix}");
            Route::put('/services/{service}/products/{usage}', [ServiceProductsController::class, 'update'])->name("services.products.update{$nameSuffix}");
            Route::delete('/services/{service}/products/{usage}', [ServiceProductsController::class, 'destroy'])->name("services.products.destroy{$nameSuffix}");
            Route::get('/services/categories/{category}/edit', [ServiceCategoriesController::class, 'edit'])->name("serviceCategories.edit{$nameSuffix}");
            Route::put('/services/categories/{category}', [ServiceCategoriesController::class, 'update'])->name("serviceCategories.update{$nameSuffix}");
        });

        Route::middleware('permission:services.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/services/{service}', [ServicesController::class, 'destroy'])->name("services.destroy{$nameSuffix}");
            Route::delete('/services/categories/{category}', [ServiceCategoriesController::class, 'destroy'])->name("serviceCategories.destroy{$nameSuffix}");
        });

        Route::middleware('permission:billing.create')->group(function () use ($nameSuffix): void {
            Route::get('/services/search', [ServicesController::class, 'search'])->name("services.search{$nameSuffix}");
        });

        Route::middleware('permission:services.view')->group(function () use ($nameSuffix): void {
            Route::get('/services/{service}', [ServicesController::class, 'show'])->name("services.show{$nameSuffix}");
        });

        Route::middleware('permission:inventory.view')->group(function () use ($nameSuffix): void {
            Route::get('/products', [ProductsController::class, 'index'])->name("products.index{$nameSuffix}");
            Route::get('/products/categories', [InventoryCategoriesController::class, 'index'])->name("productCategories.index{$nameSuffix}");
            Route::get('/inventory/low-stock', [LowStockReportController::class, 'index'])->name("lowStockReport.index{$nameSuffix}");
            Route::get('/stock-purchases', [StockPurchasesController::class, 'index'])->name("stockPurchases.index{$nameSuffix}");
        });

        Route::middleware('permission:inventory.create')->group(function () use ($nameSuffix): void {
            Route::get('/products/create', [ProductsController::class, 'create'])->name("products.create{$nameSuffix}");
            Route::post('/products', [ProductsController::class, 'store'])->name("products.store{$nameSuffix}");
            Route::get('/stock-purchases/create', [StockPurchasesController::class, 'create'])->name("stockPurchases.create{$nameSuffix}");
            Route::post('/stock-purchases', [StockPurchasesController::class, 'store'])->name("stockPurchases.store{$nameSuffix}");
            Route::get('/products/categories/create', [InventoryCategoriesController::class, 'create'])->name("productCategories.create{$nameSuffix}");
            Route::post('/products/categories', [InventoryCategoriesController::class, 'store'])->name("productCategories.store{$nameSuffix}");
        });

        Route::middleware('permission:inventory.edit')->group(function () use ($nameSuffix): void {
            Route::get('/products/{product}/edit', [ProductsController::class, 'edit'])->name("products.edit{$nameSuffix}");
            Route::put('/products/{product}', [ProductsController::class, 'update'])->name("products.update{$nameSuffix}");
            Route::post('/products/{product}/stock-adjustments', [StockAdjustmentsController::class, 'store'])->name("products.stockAdjustments.store{$nameSuffix}");
            Route::post('/products/{product}/stock-counts', [StockCountsController::class, 'store'])->name("products.stockCounts.store{$nameSuffix}");
            Route::get('/products/categories/{category}/edit', [InventoryCategoriesController::class, 'edit'])->name("productCategories.edit{$nameSuffix}");
            Route::put('/products/categories/{category}', [InventoryCategoriesController::class, 'update'])->name("productCategories.update{$nameSuffix}");
        });

        Route::middleware('permission:inventory.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/products/{product}', [ProductsController::class, 'destroy'])->name("products.destroy{$nameSuffix}");
            Route::delete('/products/categories/{category}', [InventoryCategoriesController::class, 'destroy'])->name("productCategories.destroy{$nameSuffix}");
        });

        Route::middleware('permission:inventory.view')->group(function () use ($nameSuffix): void {
            Route::get('/products/{product}', [ProductsController::class, 'show'])->name("products.show{$nameSuffix}");
        });

        Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
            Route::get('/appointments', [AppointmentsController::class, 'index'])->name("appointments.index{$nameSuffix}");
            Route::get('/walk-ins', [WalkInsController::class, 'index'])->name("walkIns.index{$nameSuffix}");
            Route::get('/appointments/time-slots', [TimeSlotsController::class, 'index'])->name("timeSlots.index{$nameSuffix}");
        });

        Route::middleware('permission:appointments.create')->group(function () use ($nameSuffix): void {
            Route::get('/appointments/create', [AppointmentsController::class, 'create'])->name("appointments.create{$nameSuffix}");
            Route::post('/appointments', [AppointmentsController::class, 'store'])->name("appointments.store{$nameSuffix}");
            Route::post('/walk-ins', [WalkInsController::class, 'store'])->name("walkIns.store{$nameSuffix}");
            Route::get('/appointments/clients/search', [AppointmentsController::class, 'searchClients'])->name("appointments.searchClients{$nameSuffix}");
            Route::post('/appointments/clients/quick-create', [AppointmentsController::class, 'quickCreateClient'])->name("appointments.quickCreateClient{$nameSuffix}");
            Route::get('/appointments/services/search', [AppointmentsController::class, 'searchServices'])->name("appointments.searchServices{$nameSuffix}");
            Route::get('/appointments/staff', [AppointmentsController::class, 'searchStaff'])->name("appointments.staff{$nameSuffix}");
            Route::get('/appointments/time-slots/create', [TimeSlotsController::class, 'create'])->name("timeSlots.create{$nameSuffix}");
            Route::post('/appointments/time-slots', [TimeSlotsController::class, 'store'])->name("timeSlots.store{$nameSuffix}");
        });

        Route::middleware('permission:appointments.edit')->group(function () use ($nameSuffix): void {
            Route::put('/appointments/{appointment}/reschedule', [AppointmentsController::class, 'reschedule'])->name("appointments.reschedule{$nameSuffix}");
            Route::put('/appointments/{appointment}/cancel', [AppointmentsController::class, 'cancel'])->name("appointments.cancel{$nameSuffix}");
            Route::put('/appointments/{appointment}/no-show', [AppointmentsController::class, 'noShow'])->name("appointments.noShow{$nameSuffix}");
            Route::put('/walk-ins/{walkIn}/assign', [WalkInsController::class, 'assign'])->name("walkIns.assign{$nameSuffix}");
            Route::get('/appointments/time-slots/{timeSlot}/edit', [TimeSlotsController::class, 'edit'])->name("timeSlots.edit{$nameSuffix}");
            Route::put('/appointments/time-slots/{timeSlot}', [TimeSlotsController::class, 'update'])->name("timeSlots.update{$nameSuffix}");
        });

        Route::middleware('permission:appointments.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/appointments/time-slots/{timeSlot}', [TimeSlotsController::class, 'destroy'])->name("timeSlots.destroy{$nameSuffix}");
        });

        Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
            Route::get('/appointments/{appointment}', [AppointmentsController::class, 'show'])->name("appointments.show{$nameSuffix}");
        });

        Route::middleware('permission:memberships.view')->group(function () use ($nameSuffix): void {
            Route::get('/memberships', [MembershipsController::class, 'index'])->name("memberships.index{$nameSuffix}");
            Route::get('/memberships/plans', [MembershipPlansController::class, 'index'])->name("membershipPlans.index{$nameSuffix}");
        });

        Route::middleware('permission:memberships.create')->group(function () use ($nameSuffix): void {
            Route::get('/memberships/assign', [MembershipsController::class, 'create'])->name("memberships.create{$nameSuffix}");
            Route::post('/memberships', [MembershipsController::class, 'store'])->name("memberships.store{$nameSuffix}");
            Route::get('/memberships/plans/create', [MembershipPlansController::class, 'create'])->name("membershipPlans.create{$nameSuffix}");
            Route::post('/memberships/plans', [MembershipPlansController::class, 'store'])->name("membershipPlans.store{$nameSuffix}");
        });

        Route::middleware('permission:memberships.edit')->group(function () use ($nameSuffix): void {
            Route::put('/memberships/settings', [MembershipsController::class, 'updateSettings'])->name("memberships.updateSettings{$nameSuffix}");
            Route::get('/memberships/plans/{membershipPlan}/edit', [MembershipPlansController::class, 'edit'])->name("membershipPlans.edit{$nameSuffix}");
            Route::put('/memberships/plans/{membershipPlan}', [MembershipPlansController::class, 'update'])->name("membershipPlans.update{$nameSuffix}");
        });

        Route::middleware('permission:memberships.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/memberships/plans/{membershipPlan}', [MembershipPlansController::class, 'destroy'])->name("membershipPlans.destroy{$nameSuffix}");
        });

        Route::middleware('permission:clients.view')->group(function () use ($nameSuffix): void {
            Route::get('/clients', [ClientsController::class, 'index'])->name("clients.index{$nameSuffix}");
            Route::get('/clients/export', [ClientsController::class, 'export'])->name("clients.export{$nameSuffix}");
        });

        Route::middleware('permission:billing.create')->group(function () use ($nameSuffix): void {
            Route::get('/clients/search', [ClientsController::class, 'search'])->name("clients.search{$nameSuffix}");
        });

        Route::middleware('permission:clients.create')->group(function () use ($nameSuffix): void {
            Route::get('/clients/create', [ClientsController::class, 'create'])->name("clients.create{$nameSuffix}");
            Route::post('/clients', [ClientsController::class, 'store'])->name("clients.store{$nameSuffix}");
        });

        Route::middleware('permission:clients.edit')->group(function () use ($nameSuffix): void {
            Route::get('/clients/{client}/edit', [ClientsController::class, 'edit'])->name("clients.edit{$nameSuffix}");
            Route::put('/clients/{client}', [ClientsController::class, 'update'])->name("clients.update{$nameSuffix}");
        });

        Route::middleware('permission:clients.view')->group(function () use ($nameSuffix): void {
            Route::get('/clients/{client}', [ClientsController::class, 'show'])->name("clients.show{$nameSuffix}");
        });

        Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
            Route::get('/bridal-engagements', [BridalEngagementsController::class, 'index'])->name("bridalEngagements.index{$nameSuffix}");
        });

        Route::middleware('permission:appointments.create')->group(function () use ($nameSuffix): void {
            Route::get('/bridal-engagements/create', [BridalEngagementsController::class, 'create'])->name("bridalEngagements.create{$nameSuffix}");
            Route::post('/bridal-engagements', [BridalEngagementsController::class, 'store'])->name("bridalEngagements.store{$nameSuffix}");
        });

        Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
            Route::get('/bridal-engagements/{bridalEngagement}', [BridalEngagementsController::class, 'show'])->name("bridalEngagements.show{$nameSuffix}");
        });

        Route::middleware('permission:appointments.edit')->group(function () use ($nameSuffix): void {
            Route::get('/bridal-engagements/{bridalEngagement}/edit', [BridalEngagementsController::class, 'edit'])->name("bridalEngagements.edit{$nameSuffix}");
            Route::put('/bridal-engagements/{bridalEngagement}', [BridalEngagementsController::class, 'update'])->name("bridalEngagements.update{$nameSuffix}");
        });

        Route::middleware('permission:appointments.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/bridal-engagements/{bridalEngagement}', [BridalEngagementsController::class, 'destroy'])->name("bridalEngagements.destroy{$nameSuffix}");
        });

        Route::middleware('permission:billing.create')->group(function () use ($nameSuffix): void {
            Route::get('/bridal-engagements/{bridalEngagement}/bills/lookup', [BridalEngagementBillsController::class, 'lookup'])->name("bridalEngagements.bills.lookup{$nameSuffix}");
            Route::post('/bridal-engagements/{bridalEngagement}/bills', [BridalEngagementBillsController::class, 'store'])->name("bridalEngagements.bills.store{$nameSuffix}");
            Route::post('/bridal-engagements/{bridalEngagement}/bills/attach', [BridalEngagementBillsController::class, 'attach'])->name("bridalEngagements.bills.attach{$nameSuffix}");
            Route::delete('/bridal-engagements/{bridalEngagement}/bills/{bill}', [BridalEngagementBillsController::class, 'detach'])->name("bridalEngagements.bills.detach{$nameSuffix}");
        });

        Route::middleware('permission:billing.view')->group(function () use ($nameSuffix): void {
            Route::get('/bills', [BillsController::class, 'index'])->name("bills.index{$nameSuffix}");
            Route::get('/bills/export', [BillsController::class, 'export'])->name("bills.export{$nameSuffix}");
        });

        Route::middleware('permission:billing.create|billing.backfill')->group(function () use ($nameSuffix): void {
            Route::post('/bills/preview', [BillsController::class, 'preview'])->name("bills.preview{$nameSuffix}");
        });

        Route::middleware('permission:billing.create')->group(function () use ($nameSuffix): void {
            Route::get('/bills/create', [BillsController::class, 'create'])->name("bills.create{$nameSuffix}");
            Route::get('/services/{service}/eligible-staff', [ServicesController::class, 'eligibleStaff'])->name("services.eligibleStaff{$nameSuffix}");
            Route::post('/appointments/{appointment}/bill', [BillsController::class, 'generateFromAppointment'])->name("bills.generateFromAppointment{$nameSuffix}");
            Route::post('/bills/settle', [BillsController::class, 'settle'])->name("bills.settle{$nameSuffix}");
            Route::post('/bill-drafts', [BillDraftsController::class, 'store'])->name("billDrafts.store{$nameSuffix}");
            Route::put('/bill-drafts/{billDraft}', [BillDraftsController::class, 'update'])->name("billDrafts.update{$nameSuffix}");
            Route::delete('/bill-drafts/{billDraft}', [BillDraftsController::class, 'destroy'])->name("billDrafts.destroy{$nameSuffix}");
            Route::put('/bills/{bill}/payments', [BillsController::class, 'recordPayment'])->name("bills.recordPayment{$nameSuffix}");
        });

        Route::middleware('permission:billing.backfill')->group(function () use ($nameSuffix): void {
            Route::get('/bills/backfill', [BillsController::class, 'backfillCreate'])->name("bills.backfillCreate{$nameSuffix}");
            Route::post('/bills/backfill', [BillsController::class, 'backfillStore'])->name("bills.backfillStore{$nameSuffix}");
        });

        Route::middleware('permission:billing.edit')->group(function () use ($nameSuffix): void {
            Route::put('/bills/{bill}/refund', [BillsController::class, 'refund'])->name("bills.refund{$nameSuffix}");
            Route::put('/bills/{bill}/notes', [BillsController::class, 'updateNotes'])->name("bills.updateNotes{$nameSuffix}");
        });

        Route::middleware('permission:billing.editBill')->group(function () use ($nameSuffix): void {
            Route::get('/bills/{bill}/edit', [BillsController::class, 'edit'])->name("bills.edit{$nameSuffix}");
            Route::put('/bills/{bill}', [BillsController::class, 'update'])->name("bills.update{$nameSuffix}");
        });

        Route::middleware('permission:billing.correctGst')->group(function () use ($nameSuffix): void {
            Route::get('/bills/gst-correction', [BillGstCorrectionsController::class, 'create'])->name("billGstCorrections.create{$nameSuffix}");
            Route::post('/bills/gst-correction', [BillGstCorrectionsController::class, 'store'])->name("billGstCorrections.store{$nameSuffix}");
        });

        Route::middleware('permission:billing.cancel')->group(function () use ($nameSuffix): void {
            Route::put('/bills/{bill}/cancel', [BillsController::class, 'cancel'])->name("bills.cancel{$nameSuffix}");
        });

        Route::middleware('permission:billing.view')->group(function () use ($nameSuffix): void {
            Route::get('/bills/{bill}', [BillsController::class, 'show'])->name("bills.show{$nameSuffix}");
            Route::get('/bills/{bill}/print', [BillsController::class, 'print'])->name("bills.print{$nameSuffix}");
        });

        Route::middleware('permission:expenses.view')->group(function () use ($nameSuffix): void {
            Route::get('/expenses', [ExpensesController::class, 'index'])->name("expenses.index{$nameSuffix}");
            Route::get('/expenses/export', [ExpensesController::class, 'export'])->name("expenses.export{$nameSuffix}");
            Route::get('/expenses/categories', [ExpenseCategoriesController::class, 'index'])->name("expenseCategories.index{$nameSuffix}");
        });

        Route::middleware('permission:expenses.create')->group(function () use ($nameSuffix): void {
            Route::get('/expenses/create', [ExpensesController::class, 'create'])->name("expenses.create{$nameSuffix}");
            Route::post('/expenses', [ExpensesController::class, 'store'])->name("expenses.store{$nameSuffix}");
            Route::get('/expenses/categories/create', [ExpenseCategoriesController::class, 'create'])->name("expenseCategories.create{$nameSuffix}");
            Route::post('/expenses/categories', [ExpenseCategoriesController::class, 'store'])->name("expenseCategories.store{$nameSuffix}");
        });

        Route::middleware('permission:expenses.edit')->group(function () use ($nameSuffix): void {
            Route::get('/expenses/{expense}/edit', [ExpensesController::class, 'edit'])->name("expenses.edit{$nameSuffix}");
            Route::put('/expenses/{expense}', [ExpensesController::class, 'update'])->name("expenses.update{$nameSuffix}");
            Route::get('/expenses/categories/{category}/edit', [ExpenseCategoriesController::class, 'edit'])->name("expenseCategories.edit{$nameSuffix}");
            Route::put('/expenses/categories/{category}', [ExpenseCategoriesController::class, 'update'])->name("expenseCategories.update{$nameSuffix}");
        });

        Route::middleware('permission:expenses.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/expenses/{expense}', [ExpensesController::class, 'destroy'])->name("expenses.destroy{$nameSuffix}");
            Route::delete('/expenses/categories/{category}', [ExpenseCategoriesController::class, 'destroy'])->name("expenseCategories.destroy{$nameSuffix}");
        });

        Route::middleware('permission:expenses.view')->group(function () use ($nameSuffix): void {
            Route::get('/expenses/{expense}', [ExpensesController::class, 'show'])->name("expenses.show{$nameSuffix}");
        });

        Route::middleware('permission:incentives.view')->group(function () use ($nameSuffix): void {
            Route::get('/incentive-progress', [IncentiveProgressController::class, 'index'])->name("incentiveProgress.index{$nameSuffix}");
            Route::get('/incentive-progress/{staffProfile}', [IncentiveProgressController::class, 'show'])->name("incentiveProgress.show{$nameSuffix}");
            Route::get('/staff-bonuses', [StaffBonusesController::class, 'index'])->name("staffBonuses.index{$nameSuffix}");
        });

        Route::middleware('permission:incentives.create')->group(function () use ($nameSuffix): void {
            Route::post('/incentive-slabs', [IncentiveSettingsController::class, 'storeSlab'])->name("incentiveSlabs.store{$nameSuffix}");
            Route::get('/staff-bonuses/create', [StaffBonusesController::class, 'create'])->name("staffBonuses.create{$nameSuffix}");
            Route::post('/staff-bonuses', [StaffBonusesController::class, 'store'])->name("staffBonuses.store{$nameSuffix}");
        });

        Route::middleware('permission:incentives.edit')->group(function () use ($nameSuffix): void {
            Route::get('/incentive-settings', [IncentiveSettingsController::class, 'edit'])->name("incentiveSettings.edit{$nameSuffix}");
            Route::put('/incentive-settings', [IncentiveSettingsController::class, 'update'])->name("incentiveSettings.update{$nameSuffix}");
            Route::put('/incentive-slabs/{incentiveSlab}', [IncentiveSettingsController::class, 'updateSlab'])->name("incentiveSlabs.update{$nameSuffix}");
            Route::get('/incentive-targets', [StaffTargetsController::class, 'index'])->name("staffTargets.index{$nameSuffix}");
            Route::post('/incentive-targets', [StaffTargetsController::class, 'store'])->name("staffTargets.store{$nameSuffix}");
            Route::post('/incentive-targets/copy', [StaffTargetsController::class, 'copy'])->name("staffTargets.copy{$nameSuffix}");
            Route::get('/staff-bonuses/{staffBonus}/edit', [StaffBonusesController::class, 'edit'])->name("staffBonuses.edit{$nameSuffix}");
            Route::put('/staff-bonuses/{staffBonus}', [StaffBonusesController::class, 'update'])->name("staffBonuses.update{$nameSuffix}");
        });

        Route::middleware('permission:incentives.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/incentive-slabs/{incentiveSlab}', [IncentiveSettingsController::class, 'destroySlab'])->name("incentiveSlabs.destroy{$nameSuffix}");
            Route::delete('/staff-bonuses/{staffBonus}', [StaffBonusesController::class, 'destroy'])->name("staffBonuses.destroy{$nameSuffix}");
        });

        Route::middleware('permission:dashboard.view')->group(function () use ($nameSuffix): void {
            Route::get('/reports', [ReportsController::class, 'index'])->name("reports.index{$nameSuffix}");
            Route::get('/reports/day-book', [ReportsController::class, 'dayBook'])->name("reports.dayBook{$nameSuffix}");
            Route::get('/reports/expense-summary', [ReportsController::class, 'expenseSummary'])->name("reports.expenseSummary{$nameSuffix}");
            Route::get('/reports/gst', [ReportsController::class, 'gst'])->name("reports.gst{$nameSuffix}");
            Route::get('/reports/gst/export', [ReportsController::class, 'gstExport'])->name("reports.gstExport{$nameSuffix}");
            Route::get('/reports/target-tracker', [ReportsController::class, 'targetTracker'])->name("reports.targetTracker{$nameSuffix}");
            Route::get('/reports/target-tracker/export', [ReportsController::class, 'targetTrackerExport'])->name("reports.targetTrackerExport{$nameSuffix}");
        });

        Route::middleware('permission:reports.consolidated.view')->group(function () use ($nameSuffix): void {
            Route::get('/reports/consolidated', [ReportsController::class, 'consolidated'])->name("reports.consolidated{$nameSuffix}");
        });

        Route::middleware('permission:settings.view')->group(function () use ($nameSuffix): void {
            Route::get('/settings', [TenantSettingsController::class, 'edit'])->name("settings.edit{$nameSuffix}");
        });

        Route::middleware('permission:settings.edit')->group(function () use ($nameSuffix): void {
            Route::put('/settings', [TenantSettingsController::class, 'update'])->name("settings.update{$nameSuffix}");
        });

        Route::middleware('permission:branches.view')->group(function () use ($nameSuffix): void {
            Route::get('/branches', [BranchesController::class, 'index'])->name("branches.index{$nameSuffix}");
        });

        Route::middleware('permission:branches.create')->group(function () use ($nameSuffix): void {
            Route::get('/branches/create', [BranchesController::class, 'create'])->name("branches.create{$nameSuffix}");
            Route::post('/branches', [BranchesController::class, 'store'])->name("branches.store{$nameSuffix}");
        });

        Route::middleware('permission:branches.edit')->group(function () use ($nameSuffix): void {
            Route::get('/branches/{branch}/edit', [BranchesController::class, 'edit'])->name("branches.edit{$nameSuffix}");
            Route::put('/branches/{branch}', [BranchesController::class, 'update'])->name("branches.update{$nameSuffix}");
        });

        Route::middleware('permission:branches.view')->group(function () use ($nameSuffix): void {
            Route::get('/branches/{branch}', [BranchesController::class, 'show'])->name("branches.show{$nameSuffix}");
        });

        Route::middleware('permission:branches.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/branches/{branch}', [BranchesController::class, 'destroy'])->name("branches.destroy{$nameSuffix}");
        });

        Route::middleware('permission:roles.create')->group(function () use ($nameSuffix): void {
            Route::get('/roles/create', [RolesController::class, 'create'])->name("roles.create{$nameSuffix}");
            Route::post('/roles', [RolesController::class, 'store'])->name("roles.store{$nameSuffix}");
        });

        Route::middleware('permission:roles.view')->group(function () use ($nameSuffix): void {
            Route::get('/roles', [RolesController::class, 'index'])->name("roles.index{$nameSuffix}");
            Route::get('/roles/{role}', [RolesController::class, 'show'])->name("roles.show{$nameSuffix}");
        });

        Route::middleware('permission:roles.edit')->group(function () use ($nameSuffix): void {
            Route::get('/roles/{role}/edit', [RolesController::class, 'edit'])->name("roles.edit{$nameSuffix}");
            Route::put('/roles/{role}', [RolesController::class, 'update'])->name("roles.update{$nameSuffix}");
        });

        Route::middleware('permission:roles.delete')->group(function () use ($nameSuffix): void {
            Route::delete('/roles/{role}', [RolesController::class, 'destroy'])->name("roles.destroy{$nameSuffix}");
        });

        Route::middleware('permission:users.create')->group(function () use ($nameSuffix): void {
            Route::get('/users/create', [UsersController::class, 'create'])->name("users.create{$nameSuffix}");
            Route::post('/users', [UsersController::class, 'store'])->name("users.store{$nameSuffix}");
        });

        Route::middleware('permission:users.view')->group(function () use ($nameSuffix): void {
            Route::get('/users', [UsersController::class, 'index'])->name("users.index{$nameSuffix}");
        });

        Route::middleware('permission:users.edit')->group(function () use ($nameSuffix): void {
            Route::get('/users/{managedUser}/edit', [UsersController::class, 'edit'])->name("users.edit{$nameSuffix}");
            Route::put('/users/{managedUser}', [UsersController::class, 'update'])->name("users.update{$nameSuffix}");
            Route::put('/users/{managedUser}/toggle-login', [UsersController::class, 'toggleLogin'])->name("users.toggleLogin{$nameSuffix}");
        });

        Route::put('/branch-switch', [BranchSwitcherController::class, 'update'])->name("branchSwitcher.update{$nameSuffix}");
    });
};

/**
 * Registers the super-admin panel's routes. Called under the
 * admin.{mainDomain} domain (bare names, e.g. "superAdmin.dashboard") and
 * under mainDomain/admin (suffixed ".byPath", e.g. "superAdmin.dashboard.byPath"),
 * mirroring the tenant route registration pattern above.
 */
$registerSuperAdminRoutes = function (string $nameSuffix = ''): void {
    Route::get('/login', [SuperAdminLoginController::class, 'create'])->name("superAdmin.login{$nameSuffix}");
    Route::post('/login', [SuperAdminLoginController::class, 'store'])->name("superAdmin.login.store{$nameSuffix}");
    Route::post('/logout', [SuperAdminLoginController::class, 'destroy'])->middleware('auth:super_admin')->name("superAdmin.logout{$nameSuffix}");

    Route::middleware('auth:super_admin')->group(function () use ($nameSuffix): void {
        Route::get('/profile', [SuperAdminProfileController::class, 'show'])->name("superAdmin.profile.show{$nameSuffix}");
        Route::get('/profile/edit', [SuperAdminProfileController::class, 'edit'])->name("superAdmin.profile.edit{$nameSuffix}");
        Route::get('/profile/password', [SuperAdminProfileController::class, 'password'])->name("superAdmin.profile.password{$nameSuffix}");
        Route::put('/profile/password', [SuperAdminProfileController::class, 'updatePassword'])->name("superAdmin.profile.password.update{$nameSuffix}");
        Route::put('/profile', [SuperAdminProfileController::class, 'update'])->name("superAdmin.profile.update{$nameSuffix}");

        $groups = 'website|ga4|clarity|search_console|consent|sheet|test_salons|visit_count';

        Route::post('/marketing/sync', [MarketingSettingsController::class, 'sync'])->middleware('throttle:5,1')->name("superAdmin.marketing.sync{$nameSuffix}");
        Route::post('/marketing/test/{target}', [MarketingSettingsController::class, 'test'])->where('target', 'ga4|search_console|clarity|sheet')->middleware('throttle:10,1')->name("superAdmin.marketing.test{$nameSuffix}");
        Route::get('/marketing', [MarketingSettingsController::class, 'show'])->name("superAdmin.marketing.show{$nameSuffix}");
        Route::get('/marketing/posts', [MarketingPostsController::class, 'index'])->name("superAdmin.marketing.posts{$nameSuffix}");
        Route::get('/marketing/{group}/edit', [MarketingSettingsController::class, 'edit'])->where('group', $groups)->name("superAdmin.marketing.edit{$nameSuffix}");
        Route::put('/marketing/{group}', [MarketingSettingsController::class, 'update'])->where('group', $groups)->name("superAdmin.marketing.update{$nameSuffix}");
        Route::delete('/marketing/{group}/{field}', [MarketingSettingsController::class, 'destroy'])->where('group', $groups)->name("superAdmin.marketing.destroy{$nameSuffix}");

        $slots = implode('|', array_column(ScreenshotSlot::cases(), 'value'));

        Route::get('/marketing/screenshots/section/edit', [ScreenshotsController::class, 'editSection'])->name("superAdmin.screenshots.section.edit{$nameSuffix}");
        Route::put('/marketing/screenshots/section', [ScreenshotsController::class, 'updateSection'])->name("superAdmin.screenshots.section.update{$nameSuffix}");
        Route::get('/marketing/screenshots/{slot}/edit', [ScreenshotsController::class, 'edit'])->where('slot', $slots)->name("superAdmin.screenshots.edit{$nameSuffix}");
        Route::put('/marketing/screenshots/{slot}', [ScreenshotsController::class, 'update'])->where('slot', $slots)->name("superAdmin.screenshots.update{$nameSuffix}");

        Route::get('/subscription-settings', [SubscriptionSettingsController::class, 'show'])->name("superAdmin.subscriptionSettings.show{$nameSuffix}");
        Route::get('/subscription-settings/edit', [SubscriptionSettingsController::class, 'edit'])->name("superAdmin.subscriptionSettings.edit{$nameSuffix}");
        Route::put('/subscription-settings', [SubscriptionSettingsController::class, 'update'])->name("superAdmin.subscriptionSettings.update{$nameSuffix}");

        Route::get('/trials', [TrialExtensionsController::class, 'index'])->name("superAdmin.trials.index{$nameSuffix}");
        Route::get('/trials/{tenant}', [TrialExtensionsController::class, 'show'])->name("superAdmin.trials.show{$nameSuffix}");
        Route::get('/trials/{tenant}/extend', [TrialExtensionsController::class, 'create'])->name("superAdmin.trials.extend.create{$nameSuffix}");
        Route::post('/trials/{tenant}/extend', [TrialExtensionsController::class, 'store'])->name("superAdmin.trials.extend.store{$nameSuffix}");

        Route::middleware('super_admin.full')->group(function () use ($nameSuffix): void {
            Route::get('/', [SuperAdminDashboardController::class, 'index'])->name("superAdmin.dashboard{$nameSuffix}");

            Route::get('/revenue', [RevenueController::class, 'index'])->name("superAdmin.revenue.index{$nameSuffix}");

            Route::get('/tenants', [TenantsController::class, 'index'])->name("superAdmin.tenants.index{$nameSuffix}");
            Route::get('/tenants/create', [TenantsController::class, 'create'])->name("superAdmin.tenants.create{$nameSuffix}");
            Route::post('/tenants', [TenantsController::class, 'store'])->name("superAdmin.tenants.store{$nameSuffix}");
            Route::get('/tenants/{tenant}', [TenantsController::class, 'show'])->name("superAdmin.tenants.show{$nameSuffix}");
            Route::get('/tenants/{tenant}/edit', [TenantsController::class, 'edit'])->name("superAdmin.tenants.edit{$nameSuffix}");
            Route::put('/tenants/{tenant}', [TenantsController::class, 'update'])->name("superAdmin.tenants.update{$nameSuffix}");
            Route::delete('/tenants/{tenant}', [TenantsController::class, 'destroy'])->name("superAdmin.tenants.destroy{$nameSuffix}");

            Route::get('/account-recovery', [RecoverySettingsController::class, 'show'])->name("superAdmin.accountRecovery.show{$nameSuffix}");
            Route::get('/account-recovery/edit', [RecoverySettingsController::class, 'edit'])->name("superAdmin.accountRecovery.edit{$nameSuffix}");
            Route::put('/account-recovery', [RecoverySettingsController::class, 'update'])->name("superAdmin.accountRecovery.update{$nameSuffix}");

            Route::get('/tenants/{tenant}/users/{tenantUser}/owner-email', [OwnerEmailController::class, 'edit'])->name("superAdmin.tenants.users.ownerEmail.edit{$nameSuffix}");
            Route::put('/tenants/{tenant}/users/{tenantUser}/owner-email', [OwnerEmailController::class, 'update'])->name("superAdmin.tenants.users.ownerEmail.update{$nameSuffix}");

            Route::get('/tenants/{tenant}/users', [TenantUsersController::class, 'index'])->name("superAdmin.tenants.users.index{$nameSuffix}");
            Route::get('/tenants/{tenant}/users/create', [TenantUsersController::class, 'create'])->name("superAdmin.tenants.users.create{$nameSuffix}");
            Route::post('/tenants/{tenant}/users', [TenantUsersController::class, 'store'])->name("superAdmin.tenants.users.store{$nameSuffix}");
            Route::get('/tenants/{tenant}/users/{tenantUser}/edit', [TenantUsersController::class, 'edit'])->name("superAdmin.tenants.users.edit{$nameSuffix}");
            Route::put('/tenants/{tenant}/users/{tenantUser}', [TenantUsersController::class, 'update'])->name("superAdmin.tenants.users.update{$nameSuffix}");
            Route::put('/tenants/{tenant}/users/{tenantUser}/toggle-login', [TenantUsersController::class, 'destroy'])->name("superAdmin.tenants.users.toggleLogin{$nameSuffix}");

            Route::post('/tenants/{tenant}/subscription/extend', [TenantSubscriptionController::class, 'extend'])->name("superAdmin.tenants.subscription.extend{$nameSuffix}");
            Route::post('/tenants/{tenant}/subscription/valid-until', [TenantSubscriptionController::class, 'setValidUntil'])->name("superAdmin.tenants.subscription.validUntil{$nameSuffix}");
            Route::post('/tenants/{tenant}/subscription/plan', [TenantSubscriptionController::class, 'changePlan'])->name("superAdmin.tenants.subscription.plan{$nameSuffix}");
            Route::post('/tenants/{tenant}/subscription/lock', [TenantSubscriptionController::class, 'lock'])->name("superAdmin.tenants.subscription.lock{$nameSuffix}");
            Route::post('/tenants/{tenant}/subscription/unlock', [TenantSubscriptionController::class, 'unlock'])->name("superAdmin.tenants.subscription.unlock{$nameSuffix}");
            Route::post('/tenants/{tenant}/subscription/payment', [TenantSubscriptionController::class, 'recordPayment'])->name("superAdmin.tenants.subscription.payment{$nameSuffix}");

            Route::get('/plans', [PlansController::class, 'index'])->name("superAdmin.plans.index{$nameSuffix}");
            Route::get('/plans/create', [PlansController::class, 'create'])->name("superAdmin.plans.create{$nameSuffix}");
            Route::post('/plans', [PlansController::class, 'store'])->name("superAdmin.plans.store{$nameSuffix}");
            Route::get('/plans/{plan}/edit', [PlansController::class, 'edit'])->name("superAdmin.plans.edit{$nameSuffix}");
            Route::put('/plans/{plan}', [PlansController::class, 'update'])->name("superAdmin.plans.update{$nameSuffix}");
            Route::put('/plans/{plan}/toggle', [PlansController::class, 'toggle'])->name("superAdmin.plans.toggle{$nameSuffix}");
            Route::delete('/plans/{plan}', [PlansController::class, 'destroy'])->name("superAdmin.plans.destroy{$nameSuffix}");

            Route::get('/payment-gateways', [PaymentGatewaysController::class, 'index'])->name("superAdmin.paymentGateways.index{$nameSuffix}");
            Route::get('/payment-gateways/{gateway}/edit', [PaymentGatewaysController::class, 'edit'])->name("superAdmin.paymentGateways.edit{$nameSuffix}");
            Route::put('/payment-gateways/{gateway}', [PaymentGatewaysController::class, 'update'])->name("superAdmin.paymentGateways.update{$nameSuffix}");
            Route::put('/payment-gateways/{gateway}/toggle', [PaymentGatewaysController::class, 'toggle'])->name("superAdmin.paymentGateways.toggle{$nameSuffix}");

            Route::get('/payment-transactions', [PaymentTransactionsController::class, 'index'])->name("superAdmin.paymentTransactions.index{$nameSuffix}");
            Route::get('/payment-transactions/{transaction}', [PaymentTransactionsController::class, 'show'])->name("superAdmin.paymentTransactions.show{$nameSuffix}");
            Route::post('/payment-transactions/{transaction}/refresh', [PaymentTransactionsController::class, 'refresh'])->middleware('throttle:30,1')->name("superAdmin.paymentTransactions.refresh{$nameSuffix}");
            Route::post('/payment-transactions/{transaction}/refund', [PaymentTransactionsController::class, 'refund'])->middleware('throttle:10,1')->name("superAdmin.paymentTransactions.refund{$nameSuffix}");

            Route::get('/email-settings', [EmailSettingsController::class, 'index'])->name("superAdmin.emailSettings.index{$nameSuffix}");
            Route::post('/email-settings/test', [EmailSettingsController::class, 'test'])->middleware('throttle:10,1')->name("superAdmin.emailSettings.test{$nameSuffix}");

            Route::get('/email-settings/sender/edit', [EmailSenderSettingsController::class, 'edit'])->name("superAdmin.emailSettings.sender.edit{$nameSuffix}");
            Route::put('/email-settings/sender', [EmailSenderSettingsController::class, 'update'])->name("superAdmin.emailSettings.sender.update{$nameSuffix}");

            Route::get('/email-settings/smtp/edit', [SmtpSettingsController::class, 'edit'])->name("superAdmin.emailSettings.smtp.edit{$nameSuffix}");
            Route::put('/email-settings/smtp', [SmtpSettingsController::class, 'update'])->name("superAdmin.emailSettings.smtp.update{$nameSuffix}");

            Route::get('/email-settings/notifications/edit', [NotificationEmailsController::class, 'edit'])->name("superAdmin.emailSettings.notifications.edit{$nameSuffix}");
            Route::put('/email-settings/notifications', [NotificationEmailsController::class, 'update'])->name("superAdmin.emailSettings.notifications.update{$nameSuffix}");

            Route::get('/email-settings/graph/edit', [GraphSettingsController::class, 'edit'])->name("superAdmin.emailSettings.graph.edit{$nameSuffix}");
            Route::put('/email-settings/graph', [GraphSettingsController::class, 'update'])->name("superAdmin.emailSettings.graph.update{$nameSuffix}");

            Route::get('/roles', [SuperAdminRolesController::class, 'index'])->name("superAdmin.roles.index{$nameSuffix}");
            Route::get('/roles/create', [SuperAdminRolesController::class, 'create'])->name("superAdmin.roles.create{$nameSuffix}");
            Route::post('/roles', [SuperAdminRolesController::class, 'store'])->name("superAdmin.roles.store{$nameSuffix}");
            Route::get('/roles/{role}/edit', [SuperAdminRolesController::class, 'edit'])->name("superAdmin.roles.edit{$nameSuffix}");
            Route::put('/roles/{role}', [SuperAdminRolesController::class, 'update'])->name("superAdmin.roles.update{$nameSuffix}");
            Route::delete('/roles/{role}', [SuperAdminRolesController::class, 'destroy'])->name("superAdmin.roles.destroy{$nameSuffix}");

            Route::get('/admins', [PlatformAdminsController::class, 'index'])->name("superAdmin.platformAdmins.index{$nameSuffix}");
            Route::get('/admins/create', [PlatformAdminsController::class, 'create'])->name("superAdmin.platformAdmins.create{$nameSuffix}");
            Route::post('/admins', [PlatformAdminsController::class, 'store'])->name("superAdmin.platformAdmins.store{$nameSuffix}");
            Route::get('/admins/{platformAdmin}/edit', [PlatformAdminsController::class, 'edit'])->name("superAdmin.platformAdmins.edit{$nameSuffix}");
            Route::put('/admins/{platformAdmin}', [PlatformAdminsController::class, 'update'])->name("superAdmin.platformAdmins.update{$nameSuffix}");
            Route::delete('/admins/{platformAdmin}', [PlatformAdminsController::class, 'destroy'])->name("superAdmin.platformAdmins.destroy{$nameSuffix}");

            Route::get('/activity', [SuperAdminActivityLogsController::class, 'index'])->name("superAdmin.activity.index{$nameSuffix}");

            Route::post('/tenants/{tenant}/users/{tenantUser}/impersonate', [TenantUserImpersonationController::class, 'store'])->name("superAdmin.tenants.users.impersonate{$nameSuffix}");
        });
    });
};

Route::get('/sitemap.xml', [SearchFilesController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SearchFilesController::class, 'robots'])->name('robots');

// On every host, so the platform panel can show the same images as the public site.
Route::get('/images/screenshots/uploaded/{screenshotId}/{variant}', [ScreenshotImagesController::class, 'show'])
    ->whereNumber('screenshotId')
    ->where('variant', 'small\.webp|large\.webp|full\.png')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, AddQueuedCookiesToResponse::class, PreventRequestForgery::class])
    ->name('screenshots.image');

Route::domain('admin.'.$mainDomain)->middleware('super_admin.only')->group(function () use ($registerSuperAdminRoutes): void {
    $registerSuperAdminRoutes();
});

Route::domain('{subdomain}.'.$mainDomain)->middleware(['tenant.only', 'subscription.active'])->group(function () use ($registerTenantRoutes): void {
    Route::get('/', function () {
        $destination = auth()->check() ? '/dashboard' : '/login';

        return redirect()->to(request()->getSchemeAndHttpHost().$destination);
    })->name('tenant.root');

    $registerTenantRoutes();
});

Route::domain($mainDomain)->group(function () use ($registerTenantRoutes, $registerSuperAdminRoutes): void {
    Route::middleware('super_admin.only')->prefix('/admin')->group(function () use ($registerSuperAdminRoutes): void {
        $registerSuperAdminRoutes('.byPath');
    });

    Route::get('/login', [SalonLoginController::class, 'create'])->name('salonLogin');
    Route::post('/login', [SalonLoginController::class, 'store'])->middleware('throttle:20,1')->name('salonLogin.store');

    Route::get('/login/recover', [AccountRecoveryController::class, 'show'])->name('recovery.show');
    Route::post('/login/recover', [AccountRecoveryController::class, 'store'])->middleware('throttle:60,1')->name('recovery.store');

    Route::get('/login/reset', [PasswordResetController::class, 'open'])->name('passwordReset.open');
    Route::post('/login/reset', [PasswordResetController::class, 'verify'])->middleware('throttle:30,1')->name('passwordReset.verify');
    Route::get('/login/reset/password', [PasswordResetController::class, 'edit'])->name('passwordReset.edit');
    Route::put('/login/reset/password', [PasswordResetController::class, 'update'])->middleware('throttle:30,1')->name('passwordReset.update');
    Route::get('/login/reset/invalid', [PasswordResetController::class, 'invalid'])->name('passwordReset.invalid');

    Route::get('/login/confirm-email/{salonId}/{userId}/{hash}', [EmailConfirmationController::class, 'confirm'])
        ->whereNumber('userId')->middleware('throttle:30,1')->name('emailConfirmation.confirm');

    // For app store listings: Google Play bars any path from this page to pricing or payment.
    Route::view('/app-privacy-policy', 'public.legal.appPrivacy')->name('appPrivacy');

    Route::post('/payments/{gateway}/webhook', [PaymentWebhooksController::class, 'handle'])->middleware('throttle:120,1')->name('payments.webhook');

    Route::middleware(['signup.source', 'campaign.count'])->group(function (): void {
        Route::get('/', [LandingController::class, 'show'])->name('landing');
        Route::get('/pricing', [PricingController::class, 'show'])->name('pricing');
        Route::view('/about', 'public.about')->name('about');
        Route::view('/disclaimer', 'public.legal.disclaimer')->name('disclaimer');
        Route::view('/terms-and-conditions', 'public.legal.terms')->name('terms');
        Route::view('/privacy-policy', 'public.legal.privacy')->name('privacy');
        Route::view('/cancellation-and-refund-policy', 'public.legal.refundPolicy')->name('refundPolicy');

        Route::get('/register', [RegistrationController::class, 'create'])->name('registration.create');
    });

    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:5,1')->name('registration.store');
    Route::get('/register/sent', [RegistrationController::class, 'sent'])->name('registration.sent');
    Route::get('/register/verified', [RegistrationController::class, 'verified'])->name('registration.verified');
    Route::get('/register/verify/{tenantId}', [RegistrationController::class, 'verify'])->whereNumber('tenantId')->name('registration.verify');
    Route::post('/register/resend', [RegistrationController::class, 'resend'])->middleware('throttle:3,1')->name('registration.resend');

    Route::middleware(['tenant.only', 'subscription.active'])->prefix('/{slug}')->where(['slug' => '(?!admin$|login$|register$|payments$)[a-z0-9-]+'])->group(function () use ($registerTenantRoutes): void {
        Route::middleware('auth')->get('/', [TenantDashboardController::class, 'index'])->name('tenant.dashboard.bySlugRoot');

        $registerTenantRoutes('.bySlug');
    });
});
