<?php

namespace Tests\Feature\Subscriptions;

use App\Mail\VerifySalonMail;
use App\Services\LaunchOfferService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\OpensLaunchOffer;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class LaunchOfferSignupTest extends TestCase
{
    use OpensLaunchOffer, RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    public function test_tenth_salon_gets_ninety_days_and_eleventh_gets_thirty(): void
    {
        $this->openLaunchOffer();
        $this->takePlaces(9);

        $tenth = $this->verifyEmail($this->signUp('tenth'));
        $eleventh = $this->verifyEmail($this->signUp('eleventh'));

        $this->assertTrialDays(90, $tenth);
        $this->assertNotNull($tenth->launch_offer_at);
        $this->assertTrialDays(30, $eleventh);
        $this->assertNull($eleventh->launch_offer_at);
    }

    public function test_place_goes_to_whoever_confirms_first(): void
    {
        $this->openLaunchOffer(1);
        $early = $this->signUp('early');
        $late = $this->signUp('late');

        $this->assertTrialDays(90, $this->verifyEmail($late));
        $this->assertTrialDays(30, $this->verifyEmail($early));
    }

    public function test_offer_switched_off_gives_the_default_length(): void
    {
        $this->closeLaunchOffer();

        $this->assertTrialDays(30, $this->verifyEmail($this->signUp('plain')));
    }

    public function test_ticked_test_salons_neither_take_nor_hold_a_place(): void
    {
        $this->openLaunchOffer(1);
        $tester = $this->signUp('tester');
        $this->markAsTestSalons([$tester->id]);

        $this->assertTrialDays(30, $this->verifyEmail($tester));
        $this->assertTrialDays(90, $this->verifyEmail($this->signUp('real')));
    }

    public function test_an_unverified_salon_holds_the_default_days_and_no_place(): void
    {
        $this->openLaunchOffer(1);

        $pending = $this->signUp('pending');

        $this->assertTrialDays(30, $pending);
        $this->assertNull($pending->launch_offer_at);
        $this->assertSame(0, app(LaunchOfferService::class)->placesUsed());
    }

    public function test_verification_extends_the_trial_counted_from_registration(): void
    {
        $this->openLaunchOffer();
        $tenant = $this->signUp('offered');
        $this->travel(5)->days();

        $verified = $this->verifyEmail($tenant);

        $this->assertTrue($verified->trial_ends_at->equalTo($verified->created_at->copy()->addDays(90)));
        $this->assertSame(90, $verified->trial_days);
    }

    public function test_later_setting_changes_do_not_affect_a_salon_already_registered(): void
    {
        $this->openLaunchOffer();
        $tenant = $this->signUp('early');
        app(PlatformSettingsService::class)->setMany([
            PlatformSettingsService::TrialDays => '7',
            PlatformSettingsService::LaunchOfferDays => '45',
            PlatformSettingsService::LaunchOfferEnabled => '0',
        ]);

        $this->assertTrialDays(90, $this->verifyEmail($tenant));
        $this->assertTrialDays(7, $this->verifyEmail($this->signUp('later')));
    }

    public function test_salon_registered_before_this_change_takes_no_place(): void
    {
        $this->openLaunchOffer();
        $tenant = $this->signUp('older');
        $tenant->update(['trial_days' => null, 'launch_offer_days' => null, 'trial_ends_at' => null]);
        $this->travel(5)->days();

        $verified = $this->verifyEmail($tenant);

        $this->assertTrialDays(30, $verified);
        $this->assertNull($verified->launch_offer_at);
    }

    public function test_public_pages_show_the_offer_only_while_places_are_left(): void
    {
        $this->openLaunchOffer();
        $this->takePlaces(9);

        foreach (['/', '/pricing', '/register'] as $page) {
            $this->get($this->mainUrl($page))->assertSee('First 10 salons get 90 days free');
        }

        $this->takePlaces(1);

        foreach (['/', '/pricing', '/register'] as $page) {
            $this->get($this->mainUrl($page))->assertDontSee('salons get')->assertDontSee('90-day');
        }

        $this->get($this->mainUrl('/register'))->assertSee('Start my 30-day free trial');
    }

    public function test_plans_api_reports_the_length_a_new_salon_would_get(): void
    {
        $this->openLaunchOffer(1);

        $this->getJson($this->mainUrl('/api/v1/plans'))
            ->assertJsonPath('trial_days', 90)
            ->assertJsonPath('launch_offer', 'First 1 salons get 90 days free');

        $this->takePlaces(1);

        $this->getJson($this->mainUrl('/api/v1/plans'))
            ->assertJsonPath('trial_days', 30)
            ->assertJsonPath('launch_offer', null);
    }

    public function test_confirmation_email_states_both_lengths_while_the_offer_is_open(): void
    {
        $this->openLaunchOffer();
        $this->signUp('offered');

        Mail::assertQueued(VerifySalonMail::class, function (VerifySalonMail $mail): bool {
            $mail->assertSeeInHtml('90 days, counted from the day you registered, if a launch offer place is still available');
            $mail->assertSeeInHtml('30 days otherwise');

            return true;
        });
    }

    public function test_confirmation_email_uses_the_default_length_when_places_are_gone(): void
    {
        $this->openLaunchOffer(1);
        $this->takePlaces(1);
        $this->signUp('full');

        Mail::assertQueued(VerifySalonMail::class, function (VerifySalonMail $mail): bool {
            $mail->assertSeeInHtml('30-day free trial');
            $mail->assertDontSeeInHtml('launch offer');

            return true;
        });
    }
}
