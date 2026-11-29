<?php

namespace Tests\Unit\SuperAdmin;

use App\Mail\PaymentApprovedMail;
use App\Mail\PaymentRejectedMail;
use App\Models\PaymentRequest;
use App\Models\Tenant;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Services\SubscriptionService;
use App\Services\SuperAdmin\PaymentRequestReviewService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use DomainException;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class PaymentRequestReviewServiceTest extends TestCase
{
    private SubscriptionService&MockInterface $subscriptions;

    private SubscriptionRepositoryInterface&MockInterface $repository;

    private SuperAdminActivityLogger&MockInterface $logger;

    private PaymentRequestReviewService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->subscriptions = Mockery::mock(SubscriptionService::class);
        $this->repository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $this->logger = Mockery::mock(SuperAdminActivityLogger::class);
        $this->service = new PaymentRequestReviewService($this->subscriptions, $this->repository, $this->logger);
    }

    private function request(string $status, ?string $ownerEmail = 'owner@example.test'): PaymentRequest
    {
        $request = new PaymentRequest(['amount' => 999, 'status' => $status, 'months' => 1, 'utr' => 'U1']);
        $request->id = 5;
        $request->setRelation('tenant', new Tenant(['name' => 'Studio', 'owner_email' => $ownerEmail]));
        $request->setRelation('plan', null);

        return $request;
    }

    public function test_approve_refuses_a_request_that_is_no_longer_pending(): void
    {
        $this->repository->shouldReceive('findPaymentRequest')->with(5)->andReturn($this->request('approved'));
        $this->subscriptions->shouldReceive('approvePaymentRequest')->never();

        $this->expectException(DomainException::class);

        $this->service->approve($this->request('pending'), null);
    }

    public function test_reject_refuses_a_request_that_is_no_longer_pending(): void
    {
        $this->repository->shouldReceive('findPaymentRequest')->with(5)->andReturn($this->request('rejected'));
        $this->subscriptions->shouldReceive('rejectPaymentRequest')->never();

        $this->expectException(DomainException::class);

        $this->service->reject($this->request('pending'), 'nope', null);
    }

    public function test_reject_delegates_logs_and_queues_the_mail(): void
    {
        $pending = $this->request('pending');
        $rejected = $this->request('rejected');
        $rejected->reject_reason = 'bad utr';
        $this->repository->shouldReceive('findPaymentRequest')->andReturn($pending);
        $this->subscriptions->shouldReceive('rejectPaymentRequest')->once()->with($pending, 'bad utr', null)->andReturn($rejected);
        $this->logger->shouldReceive('log')->once()->with('payment_request.rejected', Mockery::type('string'), $pending);

        $this->service->reject($pending, 'bad utr', null);

        Mail::assertQueued(PaymentRejectedMail::class, fn ($mail) => $mail->hasTo('owner@example.test'));
        Mail::assertNotQueued(PaymentApprovedMail::class);
    }

    public function test_no_mail_is_queued_when_the_tenant_has_no_owner_email(): void
    {
        $pending = $this->request('pending', null);
        $this->repository->shouldReceive('findPaymentRequest')->andReturn($pending);
        $this->subscriptions->shouldReceive('rejectPaymentRequest')->once()->andReturn($this->request('rejected', null));
        $this->logger->shouldReceive('log')->once();

        $this->service->reject($pending, 'bad utr', null);

        Mail::assertNothingQueued();
    }
}
