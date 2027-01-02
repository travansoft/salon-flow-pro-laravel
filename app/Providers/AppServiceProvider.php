<?php

namespace App\Providers;

use App\Mail\Transport\GraphTransport;
use App\Repositories\Contracts\AccountEmailChangeRepositoryInterface;
use App\Repositories\Contracts\AccountRecoveryTokenRepositoryInterface;
use App\Repositories\Contracts\AppointmentRepositoryInterface;
use App\Repositories\Contracts\BillDraftRepositoryInterface;
use App\Repositories\Contracts\BillLineItemRepositoryInterface;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\BridalEngagementRepositoryInterface;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use App\Repositories\Contracts\ClientMembershipRepositoryInterface;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Repositories\Contracts\DesignationRepositoryInterface;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Repositories\Contracts\GatewayTransactionRepositoryInterface;
use App\Repositories\Contracts\IncentiveSettingRepositoryInterface;
use App\Repositories\Contracts\IncentiveSlabRepositoryInterface;
use App\Repositories\Contracts\InventoryCategoryRepositoryInterface;
use App\Repositories\Contracts\MainDomainRepositoryInterface;
use App\Repositories\Contracts\MembershipPlanRepositoryInterface;
use App\Repositories\Contracts\PaymentGatewayRepositoryInterface;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\PlatformAdminRepositoryInterface;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use App\Repositories\Contracts\PlatformSettingRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\ServiceCategoryRepositoryInterface;
use App\Repositories\Contracts\ServiceComboItemRepositoryInterface;
use App\Repositories\Contracts\ServiceProductUsageRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\ServiceTaxRateRepositoryInterface;
use App\Repositories\Contracts\SiteScreenshotRepositoryInterface;
use App\Repositories\Contracts\StaffIncentiveRepositoryInterface;
use App\Repositories\Contracts\StaffLeaveRequestRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Repositories\Contracts\StaffTargetRepositoryInterface;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use App\Repositories\Contracts\StockPurchaseRepositoryInterface;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\SuperAdminActivityLogRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use App\Repositories\Contracts\TimeSlotRepositoryInterface;
use App\Repositories\Eloquent\AccountEmailChangeRepository;
use App\Repositories\Eloquent\AccountRecoveryTokenRepository;
use App\Repositories\Eloquent\AppointmentRepository;
use App\Repositories\Eloquent\BillDraftRepository;
use App\Repositories\Eloquent\BillLineItemRepository;
use App\Repositories\Eloquent\BillRepository;
use App\Repositories\Eloquent\BranchRepository;
use App\Repositories\Eloquent\BridalEngagementRepository;
use App\Repositories\Eloquent\CampaignVisitRepository;
use App\Repositories\Eloquent\ClientMembershipRepository;
use App\Repositories\Eloquent\ClientRepository;
use App\Repositories\Eloquent\DesignationRepository;
use App\Repositories\Eloquent\ExpenseCategoryRepository;
use App\Repositories\Eloquent\ExpenseRepository;
use App\Repositories\Eloquent\GatewayTransactionRepository;
use App\Repositories\Eloquent\IncentiveSettingRepository;
use App\Repositories\Eloquent\IncentiveSlabRepository;
use App\Repositories\Eloquent\InventoryCategoryRepository;
use App\Repositories\Eloquent\MainDomainRepository;
use App\Repositories\Eloquent\MembershipPlanRepository;
use App\Repositories\Eloquent\PaymentGatewayRepository;
use App\Repositories\Eloquent\PlanRepository;
use App\Repositories\Eloquent\PlatformAdminRepository;
use App\Repositories\Eloquent\PlatformAnalyticsRepository;
use App\Repositories\Eloquent\PlatformSettingRepository;
use App\Repositories\Eloquent\ProductRepository;
use App\Repositories\Eloquent\RoleRepository;
use App\Repositories\Eloquent\ServiceCategoryRepository;
use App\Repositories\Eloquent\ServiceComboItemRepository;
use App\Repositories\Eloquent\ServiceProductUsageRepository;
use App\Repositories\Eloquent\ServiceRepository;
use App\Repositories\Eloquent\ServiceTaxRateRepository;
use App\Repositories\Eloquent\SiteScreenshotRepository;
use App\Repositories\Eloquent\StaffIncentiveRepository;
use App\Repositories\Eloquent\StaffLeaveRequestRepository;
use App\Repositories\Eloquent\StaffProfileRepository;
use App\Repositories\Eloquent\StaffTargetRepository;
use App\Repositories\Eloquent\StockAdjustmentRepository;
use App\Repositories\Eloquent\StockPurchaseRepository;
use App\Repositories\Eloquent\SubscriptionRepository;
use App\Repositories\Eloquent\SuperAdminActivityLogRepository;
use App\Repositories\Eloquent\TenantRepository;
use App\Repositories\Eloquent\TenantUserRepository;
use App\Repositories\Eloquent\TimeSlotRepository;
use App\Services\BranchContext;
use App\Services\Contracts\ReminderChannelInterface;
use App\Services\Formatter;
use App\Services\LaunchOfferService;
use App\Services\LogReminderChannel;
use App\Services\MailSettingsService;
use App\Services\MainDomainResolver;
use App\Services\Marketing\PublicSite;
use App\Services\SalonSubscriptionService;
use App\Services\SuperAdminUrl;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        AliasLoader::getInstance()->alias('Format', Formatter::class);

        $this->useRequestedMainDomain();

        $this->app->singleton(TenantContext::class);
        $this->app->singleton(BranchContext::class);
        $this->app->singleton(TenantUrl::class);
        $this->app->singleton(SuperAdminUrl::class);

        $this->app->bind(BranchRepositoryInterface::class, BranchRepository::class);
        $this->app->bind(AccountRecoveryTokenRepositoryInterface::class, AccountRecoveryTokenRepository::class);
        $this->app->bind(AccountEmailChangeRepositoryInterface::class, AccountEmailChangeRepository::class);
        $this->app->bind(TenantRepositoryInterface::class, TenantRepository::class);
        $this->app->bind(PlanRepositoryInterface::class, PlanRepository::class);
        $this->app->bind(PlatformSettingRepositoryInterface::class, PlatformSettingRepository::class);
        $this->app->bind(SubscriptionRepositoryInterface::class, SubscriptionRepository::class);
        $this->app->bind(PaymentGatewayRepositoryInterface::class, PaymentGatewayRepository::class);
        $this->app->bind(GatewayTransactionRepositoryInterface::class, GatewayTransactionRepository::class);
        $this->app->bind(PlatformAnalyticsRepositoryInterface::class, PlatformAnalyticsRepository::class);
        $this->app->bind(CampaignVisitRepositoryInterface::class, CampaignVisitRepository::class);
        $this->app->bind(MainDomainRepositoryInterface::class, MainDomainRepository::class);
        $this->app->bind(StaffProfileRepositoryInterface::class, StaffProfileRepository::class);
        $this->app->bind(DesignationRepositoryInterface::class, DesignationRepository::class);
        $this->app->bind(StaffLeaveRequestRepositoryInterface::class, StaffLeaveRequestRepository::class);
        $this->app->bind(ServiceRepositoryInterface::class, ServiceRepository::class);
        $this->app->bind(ServiceComboItemRepositoryInterface::class, ServiceComboItemRepository::class);
        $this->app->bind(ServiceTaxRateRepositoryInterface::class, ServiceTaxRateRepository::class);
        $this->app->bind(SiteScreenshotRepositoryInterface::class, SiteScreenshotRepository::class);
        $this->app->bind(ServiceCategoryRepositoryInterface::class, ServiceCategoryRepository::class);
        $this->app->bind(AppointmentRepositoryInterface::class, AppointmentRepository::class);
        $this->app->bind(ClientRepositoryInterface::class, ClientRepository::class);
        $this->app->bind(MembershipPlanRepositoryInterface::class, MembershipPlanRepository::class);
        $this->app->bind(ClientMembershipRepositoryInterface::class, ClientMembershipRepository::class);
        $this->app->bind(BridalEngagementRepositoryInterface::class, BridalEngagementRepository::class);
        $this->app->bind(BillRepositoryInterface::class, BillRepository::class);
        $this->app->bind(BillDraftRepositoryInterface::class, BillDraftRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(InventoryCategoryRepositoryInterface::class, InventoryCategoryRepository::class);
        $this->app->bind(StockAdjustmentRepositoryInterface::class, StockAdjustmentRepository::class);
        $this->app->bind(StockPurchaseRepositoryInterface::class, StockPurchaseRepository::class);
        $this->app->bind(ServiceProductUsageRepositoryInterface::class, ServiceProductUsageRepository::class);
        $this->app->bind(ExpenseRepositoryInterface::class, ExpenseRepository::class);
        $this->app->bind(ExpenseCategoryRepositoryInterface::class, ExpenseCategoryRepository::class);
        $this->app->bind(BillLineItemRepositoryInterface::class, BillLineItemRepository::class);
        $this->app->bind(IncentiveSettingRepositoryInterface::class, IncentiveSettingRepository::class);
        $this->app->bind(IncentiveSlabRepositoryInterface::class, IncentiveSlabRepository::class);
        $this->app->bind(StaffTargetRepositoryInterface::class, StaffTargetRepository::class);
        $this->app->bind(StaffIncentiveRepositoryInterface::class, StaffIncentiveRepository::class);
        $this->app->bind(TimeSlotRepositoryInterface::class, TimeSlotRepository::class);
        $this->app->bind(ReminderChannelInterface::class, LogReminderChannel::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(TenantUserRepositoryInterface::class, TenantUserRepository::class);
        $this->app->bind(PlatformAdminRepositoryInterface::class, PlatformAdminRepository::class);
        $this->app->bind(SuperAdminActivityLogRepositoryInterface::class, SuperAdminActivityLogRepository::class);
    }

    /**
     * Must run before the routes are loaded, as they are bound to the main domain.
     */
    private function useRequestedMainDomain(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $request = $this->app->make('request');
        $configured = config('tenancy.main_domain');
        $host = $request->headers->get('X-Forwarded-Host') ?: $request->getHost();

        $domain = $this->app->make(MainDomainResolver::class)->resolve(
            strtolower(explode(':', $host)[0]),
            $configured,
            parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
        );

        if ($domain === $configured) {
            return;
        }

        config(['tenancy.main_domain' => $domain]);

        // A session cookie scoped to the old domain would be refused on this one.
        if (filled(config('session.domain'))) {
            config(['session.domain' => ".{$domain}"]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Mail::extend('graph', fn (array $config): GraphTransport => new GraphTransport($config));

        $this->app->make(MailSettingsService::class)->apply();

        Queue::before(function (): void {
            $this->app->make(MailSettingsService::class)->apply();
        });

        View::composer('layouts.admin', function ($view): void {
            $tenant = $this->app->make(TenantContext::class)->get();

            $view->with('tenant', $tenant);
            $view->with('currentBranch', $this->app->make(BranchContext::class)->get());
            $user = Auth::guard('web')->user();

            $view->with('ownerEmailUnconfirmed', $user !== null && $user->email_verified_at === null && $user->hasRole('Owner'));
            $view->with('subscriptionBanner', $tenant ? $this->app->make(SalonSubscriptionService::class)->banner($tenant) : null);
        });

        // Child views fill their sections before the layout renders, so the ones that print contacts need $site too.
        View::composer(['layouts.public', 'public.about', 'public.legal.*', 'auth.recovery.*'], function ($view): void {
            $view->with('site', $this->app->make(PublicSite::class));
        });

        View::composer('layouts.public', function ($view): void {
            $view->with('navTrialDays', $this->app->make(LaunchOfferService::class)->advertisedTrialDays());
        });

        View::composer('*', function ($view): void {
            $view->with('tenantUrl', $this->app->make(TenantUrl::class));
            $view->with('superAdminUrl', $this->app->make(SuperAdminUrl::class));
        });
    }
}
