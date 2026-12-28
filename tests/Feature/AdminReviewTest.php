<?php

namespace Tests\Feature;

use App\Mail\BusinessApplicationDecision;
use App\Mail\BusinessApplicationSubmitted;
use App\Models\Administrator;
use App\Models\AdminNotification;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \LogicException('Admin profile tests require isolated in-memory SQLite.');
        }
    }

    public function test_settings_require_an_admin_and_current_password_for_account_changes(): void
    {
        $admin = Administrator::create(['name' => 'settings-admin', 'email' => 'settings-admin@example.test', 'password' => 'existing123']);
        $business = User::factory()->create();
        $newAccount = [
            'name' => 'new-review-admin',
            'email' => 'NEW-REVIEW-ADMIN@example.test',
            'password' => 'newadmin123',
            'password_confirmation' => 'newadmin123',
            'current_password' => 'existing123',
        ];

        $this->actingAs($business, 'web')->postJson(route('admin.settings.administrators'), $newAccount)->assertUnauthorized();
        $this->actingAs($admin, 'admin')->get(route('admin.settings'))->assertOk()->assertSee('Administrator profile');

        $this->post(route('admin.settings.administrators'), [...$newAccount, 'current_password' => 'incorrect'])
            ->assertSessionHasErrorsIn('account', ['current_password']);
        $this->assertDatabaseMissing('administrator', ['name' => 'new-review-admin']);

        $this->post(route('admin.settings.administrators'), [...$newAccount, 'email' => $business->email])
            ->assertSessionHasErrorsIn('account', ['email']);

        $this->post(route('admin.settings.administrators'), $newAccount)->assertRedirect(route('admin.settings'));
        $created = Administrator::query()->where('name', 'new-review-admin')->firstOrFail();
        $this->assertSame('new-review-admin@example.test', $created->email);
        $this->assertTrue(Hash::check('newadmin123', $created->password));

        $this->patch(route('admin.settings.profile'), [
            'name' => 'renamed-admin', 'email' => $admin->email, 'current_password' => 'existing123',
        ])->assertRedirect(route('admin.settings'));
        $this->assertSame('renamed-admin', $admin->refresh()->name);
    }

    public function test_only_company_detail_pages_show_back_navigation(): void
    {
        $admin = Administrator::create(['name' => 'Navigation admin', 'email' => 'navigation@example.test', 'password' => 'existing123']);
        $company = User::factory()->create(['account_status' => 'approved']);
        $this->actingAs($admin, 'admin');

        foreach (['admin.inventory', 'admin.reviews', 'admin.reports', 'admin.settings', 'admin.subscriptions'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('Back to dashboard')->assertDontSee('aria-label="Back navigation"', false);
        }
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Back to dashboard');
        $this->get(route('admin.inventory.show', $company))->assertOk()->assertSee('Back to companies');
        $this->get(route('admin.reviews.show', $company))->assertOk()->assertSee('Back to companies');
    }

    public function test_inventory_profile_opens_in_place_on_the_original_inventory_page(): void
    {
        $admin = Administrator::create(['name' => 'Inventory navigation admin', 'email' => 'inventory-navigation@example.test', 'password' => 'existing123']);
        $companies = User::factory()->count(16)->create(['business_name' => 'Inventory navigation company', 'account_status' => 'approved']);
        $this->actingAs($admin, 'admin');

        $inventory = $this->get(route('admin.inventory', ['page' => 2]));

        $inventory->assertOk()->assertSee('Back to inventory')->assertSee('/js/admin/business-profile.js', false)
            ->assertDontSee('data-return-url', false);
        $document = new \DOMDocument;
        $document->loadHTML($inventory->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $this->assertSame(0, $xpath->query('//a[normalize-space(.)="View Profile"]')->length);
        $buttons = $xpath->query('//section[@aria-labelledby="company-list"]//button[normalize-space(.)="View Profile"]');
        $this->assertSame(1, $buttons->length);
        preg_match('/^openBusinessModal\((.*)\)$/s', $buttons->item(0)->getAttribute('onclick'), $payload);
        $this->assertSame($companies->last()->id, json_decode($payload[1], true, 512, JSON_THROW_ON_ERROR)['id']);
        $this->assertSame(1, $xpath->query('//dialog[@id="admin-biz-modal"]')->length);
        $this->assertSame(1, $xpath->query('//dialog[@id="admin-biz-modal"]//button[@aria-label="Close" and @onclick="closeBusinessModal()"]')->length);
        $this->assertSame(1, $xpath->query('//dialog[@id="admin-biz-modal"]//button[normalize-space(.)="Back to inventory" and @onclick="closeBusinessModal()"]')->length);
        $this->assertSame(2, $inventory->viewData('companies')->currentPage());
    }

    public function test_inventory_and_dashboard_reuse_profile_details_documents_and_review_actions_safely(): void
    {
        $admin = Administrator::create(['name' => 'Profile navigation admin', 'email' => 'profile-navigation@example.test', 'password' => 'existing123']);
        $company = User::factory()->create([
            'business_name' => 'Eco <script>alert("profile")</script> O\'Reilly', 'account_status' => 'pending',
            'registered_address' => '12 Jalan Hijau', 'postcode' => '75000', 'city' => 'Melaka', 'state' => 'Melaka',
        ]);
        Item::create(['business_id' => $company->id, 'name' => 'Profile stock', 'category' => 'Paper',
            'quantity' => '10.00', 'unit' => 'kg', 'price' => '12.00', 'status' => 'active', 'listing_type' => 'buy', 'reusability' => 'reusable']);
        $this->actingAs($admin, 'admin');

        foreach (['admin.inventory', 'admin.dashboard'] as $page) {
            $response = $this->get(route($page, ['return_to' => 'https://example.test/untrusted']))
                ->assertOk()->assertDontSee('data-return-url', false)->assertDontSee('<script>alert("profile")</script>', false);
            $document = new \DOMDocument;
            $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $button = $xpath->query('//button[normalize-space(.)="View Profile"]')->item(0);
            preg_match('/^openBusinessModal\((.*)\)$/s', $button->getAttribute('onclick'), $payload);
            $details = json_decode($payload[1], true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($company->business_name, $details['business_name']);
            $this->assertSame('12 Jalan Hijau, 75000, Melaka, Melaka', $details['address']);
            $this->assertSame(1, $details['inventory_count']);
            $this->assertSame(1, $details['listings_count']);
            $this->assertSame(route('admin.business.document', [$company, 'certificate']), $details['cert_url']);
            $this->assertSame(route('admin.business.document', [$company, 'profile']), $details['profile_url']);
            $this->assertSame(route('admin.business.approve', $company), $details['approve_url']);
            $this->assertSame(route('admin.business.request-changes', $company), $details['request_changes_url']);
            $this->assertSame(route('admin.business.reject', $company), $details['reject_url']);
            $this->assertSame(1, $xpath->query('//dialog[@id="admin-review-dialog"]')->length);
            $this->assertSame(1, $xpath->query('//dialog[@id="admin-biz-modal"]')->length);
        }
    }

    public function test_admin_can_approve_business_and_foreign_key_is_saved(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Chief Admin',
            'email' => 'admin@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'business_name' => 'Eco Plastics Sdn Bhd',
            'account_status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.business.approve', $business));

        $response->assertSessionHas('status', 'Eco Plastics Sdn Bhd has been approved.');

        $business->refresh();
        $this->assertEquals('approved', $business->account_status);
        $this->assertEquals($admin->id, $business->reviewed_by);
        $this->assertNotNull($business->reviewed_at);
        $this->assertEquals($admin->id, $business->reviewedBy->id);

        Mail::assertSent(BusinessApplicationDecision::class, function ($mail) use ($business) {
            $isToBusiness = $mail->hasTo($business->email);
            $hasCorrectSubject = $mail->envelope()->subject === 'Update regarding your EcoCycle business registration: Application Approved';
            $isApproved = $mail->decision === 'approved';

            $rendered = $mail->render();
            $containsBizName = str_contains($rendered, 'Eco Plastics Sdn Bhd');
            $containsStatus = str_contains($rendered, 'Approved');

            return $isToBusiness && $hasCorrectSubject && $isApproved && $containsBizName && $containsStatus;
        });
    }

    public function test_admin_can_reject_business_with_note_and_foreign_key_is_saved(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin',
            'email' => 'reviewer@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'business_name' => 'Sample Corp',
            'account_status' => 'pending',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.business.reject', $business), [
                'review_note' => 'Please upload a clearer SSM certificate copy.',
            ]);

        $response->assertSessionHas('status', 'Sample Corp needs changes before approval.');

        $business->refresh();
        $this->assertEquals('rejected', $business->account_status);
        $this->assertEquals('Please upload a clearer SSM certificate copy.', $business->review_note);
        $this->assertEquals($admin->id, $business->reviewed_by);
        $this->assertNotNull($business->reviewed_at);

        Mail::assertSent(BusinessApplicationDecision::class, function ($mail) use ($business, $admin) {
            return $mail->hasTo($business->email)
                && ! $mail->hasTo($admin->email)
                && ! $mail->hasTo('ssyahmidhabit@gmail.com');
        });
        Mail::assertNotSent(BusinessApplicationSubmitted::class);

        // Rejection is communicated only in email
        $this->assertDatabaseMissing('business_notification', [
            'business_id' => $business->id,
        ]);
    }

    public function test_admin_dashboard_displays_business_profile_and_approval_creates_real_notification(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin',
            'email' => 'admin2@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'business_name' => 'Apex Recyclers Sdn Bhd',
            'account_status' => 'pending',
            'profile_image' => 'profile-images/apex_logo.png',
            'city' => 'Shah Alam',
            'state' => 'Selangor',
        ]);

        // Admin sees the business info and profile on the dashboard
        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Apex Recyclers Sdn Bhd')
            ->assertSee('Shah Alam')
            ->assertSee('Selangor')
            ->assertSee('View Profile');

        // Admin approves business
        $this->actingAs($admin, 'admin')
            ->post(route('admin.business.approve', $business))
            ->assertSessionHas('status');

        // Verify a real notification was created in database
        $this->assertDatabaseHas('business_notification', [
            'business_id' => $business->id,
            'type' => 'verification_approved',
            'title' => 'Business Verification Approved',
            'is_read' => false,
        ]);

        $business->refresh();

        // Business logs in and sees the real notification
        $this->actingAs($business)
            ->get(route('business.dashboard'))
            ->assertOk()
            ->assertSee('Business Verification Approved');

        // Business marks all notifications as read
        $this->actingAs($business)
            ->postJson(route('business.notifications.mark-read'))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('business_notification', [
            'business_id' => $business->id,
            'is_read' => true,
        ]);
    }

    public function test_admin_receives_in_system_notifications_and_can_mark_them_read(): void
    {
        $admin = Administrator::create([
            'name' => 'Notification Admin',
            'email' => 'adminnotif@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'business_name' => 'Solar Biofuel Enterprise',
            'account_status' => 'pending',
        ]);

        $notification = AdminNotification::send(
            'new_registration',
            'New Business Registration',
            'Solar Biofuel Enterprise has registered for review.',
            '/admin/dashboard',
            $business->id
        );

        $otherNotification = AdminNotification::send('application_resubmitted', 'Updated application', 'Documents updated.');
        $readUrl = route('admin.notifications.read', $notification->id);

        $this->postJson($readUrl)->assertUnauthorized();

        $this->actingAs($admin, 'admin')
            ->postJson($readUrl)
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 1]);

        $this->assertTrue($notification->refresh()->is_read);
        $this->assertNotNull($notification->read_at);
        $this->assertFalse($otherNotification->refresh()->is_read);

        $this->postJson($readUrl)->assertOk()->assertJsonPath('unread_count', 1);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New Business Registration')
            ->assertSee('#business-card-'.$business->id)
            ->assertSee('Solar Biofuel Enterprise has registered for review.');

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.notifications.mark-read'))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertTrue($otherNotification->refresh()->is_read);
        $this->assertDatabaseHas('admin_notification', [
            'type' => 'new_registration',
            'business_id' => $business->id,
            'is_read' => true,
        ]);
    }

    public function test_admin_can_request_changes_and_email_is_sent_with_remarks_and_status(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin',
            'email' => 'reviewer2@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'name' => 'sarah_biz',
            'business_name' => 'Sarah Eco Tech',
            'email' => 'sarah@ecotech.my',
            'account_status' => 'pending',
            'business_registration_number' => '202301019999 (1234567-T)',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.business.reject', $business), [
                'review_note' => 'Please provide page 2 of your SSM certificate clearly.',
                'action_type' => 'request_changes',
            ]);

        $response->assertSessionHas('status', 'Sarah Eco Tech needs changes before approval.');

        $business->refresh();
        $this->assertSame('rejected', $business->account_status);
        $this->assertSame('Please provide page 2 of your SSM certificate clearly.', $business->review_note);

        Mail::assertSent(BusinessApplicationDecision::class, function ($mail) {
            $isToBusiness = $mail->hasTo('sarah@ecotech.my');
            $hasCorrectSubject = $mail->envelope()->subject === 'Update regarding your EcoCycle business registration: Changes Requested';
            $isChangesRequested = $mail->decision === 'changes_requested';

            $rendered = $mail->render();
            $containsRemarks = str_contains($rendered, 'Please provide page 2 of your SSM certificate clearly.');
            $containsBizName = str_contains($rendered, 'Sarah Eco Tech');
            $containsStatus = str_contains($rendered, 'Changes Required');

            return $isToBusiness && $hasCorrectSubject && $isChangesRequested && $containsRemarks && $containsBizName && $containsStatus;
        });
    }

    public function test_admin_can_reject_registration_and_email_is_sent_with_rejection_reason_and_status(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin',
            'email' => 'reviewer3@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'name' => 'banned_biz',
            'business_name' => 'Invalid Timber Ltd',
            'email' => 'invalid@timber.my',
            'account_status' => 'pending',
            'business_registration_number' => '202001099999 (9999999-X)',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.business.reject', $business), [
                'review_note' => 'SSM certificate registration does not match company registry.',
                'action_type' => 'reject',
            ]);

        $response->assertSessionHas('status', 'Invalid Timber Ltd registration has been rejected.');

        $business->refresh();
        $this->assertSame('rejected', $business->account_status);

        Mail::assertSent(BusinessApplicationDecision::class, function ($mail) {
            $isToBusiness = $mail->hasTo('invalid@timber.my');
            $hasCorrectSubject = $mail->envelope()->subject === 'Update regarding your EcoCycle business registration: Application Rejected';
            $isRejected = $mail->decision === 'rejected';

            $rendered = $mail->render();
            $containsReason = str_contains($rendered, 'SSM certificate registration does not match company registry.');
            $containsBizName = str_contains($rendered, 'Invalid Timber Ltd');
            $containsStatus = str_contains($rendered, 'Registration Rejected');

            return $isToBusiness && $hasCorrectSubject && $isRejected && $containsReason && $containsBizName && $containsStatus;
        });
    }

    public function test_duplicate_status_update_does_not_send_duplicate_emails(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin',
            'email' => 'reviewer4@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'business_name' => 'Duplicate Test Corp',
            'email' => 'dupe@testcorp.my',
            'account_status' => 'pending',
        ]);

        // First review note
        $this->actingAs($admin, 'admin')
            ->post(route('admin.business.reject', $business), [
                'review_note' => 'First note',
                'action_type' => 'request_changes',
            ]);

        Mail::assertSent(BusinessApplicationDecision::class, 1);

        // Immediate duplicate submission with the same note
        $this->actingAs($admin, 'admin')
            ->post(route('admin.business.reject', $business), [
                'review_note' => 'First note',
                'action_type' => 'request_changes',
            ]);

        // Still only 1 email sent, no duplicate sent
        Mail::assertSent(BusinessApplicationDecision::class, 1);
    }

    public function test_admin_can_use_dedicated_request_changes_endpoint(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin 5',
            'email' => 'reviewer5@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'name' => 'green_metals',
            'business_name' => 'Green Metals Sdn Bhd',
            'email' => 'contact@greenmetals.com',
            'account_status' => 'pending',
            'business_registration_number' => '202401055555 (5555555-M)',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.business.request-changes', $business), [
                'review_note' => 'Please provide complete page 1-3 of SSM profile.',
            ]);

        $response->assertSessionHas('status', 'Green Metals Sdn Bhd needs changes before approval.');

        $business->refresh();
        $this->assertSame('rejected', $business->account_status);
        $this->assertSame('Please provide complete page 1-3 of SSM profile.', $business->review_note);

        Mail::assertSent(BusinessApplicationDecision::class, function ($mail) {
            $isToBusiness = $mail->hasTo('contact@greenmetals.com');
            $hasCorrectSubject = $mail->envelope()->subject === 'Update regarding your EcoCycle business registration: Changes Requested';
            $isChangesRequested = $mail->decision === 'changes_requested';

            $rendered = $mail->render();
            $containsRemarks = str_contains($rendered, 'Please provide complete page 1-3 of SSM profile.');
            $containsBizName = str_contains($rendered, 'Green Metals Sdn Bhd');
            $containsStatus = str_contains($rendered, 'Changes Required');

            return $isToBusiness && $hasCorrectSubject && $isChangesRequested && $containsRemarks && $containsBizName && $containsStatus;
        });
    }

    public function test_admin_can_reapprove_or_resend_approval_email(): void
    {
        Mail::fake();

        $admin = Administrator::create([
            'name' => 'Reviewer Admin 6',
            'email' => 'reviewer6@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'business_name' => 'Circular Rubber Sdn Bhd',
            'email' => 'rubber@circulareco.com',
            'account_status' => 'approved',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.business.approve', $business));

        $response->assertSessionHas('status', 'Circular Rubber Sdn Bhd has been approved.');

        Mail::assertSent(BusinessApplicationDecision::class, function ($mail) {
            return $mail->hasTo('rubber@circulareco.com')
                && $mail->decision === 'approved'
                && $mail->envelope()->subject === 'Update regarding your EcoCycle business registration: Application Approved';
        });
    }

    public function test_admin_can_preview_both_ssm_documents(): void
    {
        Storage::fake('local');

        $admin = Administrator::create([
            'name' => 'Document Reviewer',
            'email' => 'document-reviewer@ecocycle.test',
            'password' => 'secret123',
        ]);

        $business = User::factory()->create([
            'ssm_certificate_path' => 'ssm/certificate.pdf',
            'ssm_profile_path' => 'ssm/profile.pdf',
        ]);

        $this->getJson(route('admin.business.document', [$business, 'certificate']))->assertUnauthorized();

        $disk = Storage::disk('local');

        foreach (['certificate', 'profile'] as $document) {
            $disk->put("ssm/{$document}.pdf", "%PDF-1.4\n");
            $this->actingAs($admin, 'admin')
                ->get(route('admin.business.document', [$business, $document]))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', "inline; filename={$document}.pdf");
        }
    }
}
