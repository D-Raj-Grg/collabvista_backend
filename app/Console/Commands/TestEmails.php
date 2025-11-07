<?php

namespace App\Console\Commands;

use App\Mail\CollaborationAcceptedByCreator;
use App\Mail\CollaborationCompletedNotification;
use App\Mail\CollaborationRequestReceived;
use App\Mail\DeliverableApprovedNotification;
use App\Mail\DeliverableRejectedNotification;
use App\Mail\DeliverableSubmittedNotification;
use App\Mail\NewMessageNotification;
use App\Mail\NewPayoutRequestNotification;
use App\Mail\PaymentRefundedNotification;
use App\Mail\PaymentSecuredNotification;
use App\Mail\PayoutApprovedNotification;
use App\Mail\PayoutProcessedNotification;
use App\Mail\PayoutRejectedNotification;
use App\Mail\UserSuspendedNotification;
use App\Mail\UserUnsuspendedNotification;
use App\Models\Collaboration;
use App\Models\Message;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:test {type?} {--email=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test CollabVista email notifications';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $email = $this->option('email') ?? 'test@example.com';
        $type = $this->argument('type');

        if (!$type) {
            $this->info('Available email types:');
            $this->table(['Type', 'Description'], [
                ['collaboration-request', 'New collaboration request received (Creator)'],
                ['collaboration-accepted', 'Collaboration accepted by creator (Brand)'],
                ['payment-secured', 'Payment secured in escrow (Creator)'],
                ['deliverable-submitted', 'Deliverable submitted for review (Brand)'],
                ['deliverable-approved', 'Deliverable approved + payment released (Creator)'],
                ['deliverable-rejected', 'Deliverable needs revision (Creator)'],
                ['collaboration-completed', 'Collaboration completed successfully (Both)'],
                ['payout-approved', 'Payout request approved (Creator)'],
                ['payout-rejected', 'Payout request rejected (Creator)'],
                ['payout-processed', 'Payout successfully processed (Creator)'],
                ['payout-request', 'New payout request notification (Admin)'],
                ['user-suspended', 'Account suspended (User)'],
                ['user-unsuspended', 'Account reactivated (User)'],
                ['new-message', 'New message received (User)'],
                ['payment-refunded', 'Payment refunded (Brand)'],
                ['all', 'Send all test emails'],
            ]);
            $this->newLine();
            $this->info('Usage: php artisan email:test {type} --email=your@email.com');

            return;
        }

        if ($type === 'all') {
            $this->info('Sending all test emails to: ' . $email);
            $this->testAllEmails($email);

            return;
        }

        $this->info("Sending {$type} email to: {$email}");
        $this->sendTestEmail($type, $email);
    }

    protected function sendTestEmail($type, $email): void
    {
        try {
            // Get test models
            $creator = User::where('user_type', 'CREATOR')->first();
            $brand = User::where('user_type', 'BRAND')->first();
            $admin = User::where('user_type', 'ADMIN')->first();
            $collaboration = Collaboration::with(['creator', 'brand', 'service', 'campaign', 'payment'])->first();
            $payment = Payment::with('collaboration')->where('payment_type', 'ESCROW')->first();
            $payout = PayoutRequest::with('user')->first();
            $message = Message::with(['sender', 'receiver'])->first();

            // Fallback: create minimal test data if models don't exist
            if (!$creator) {
                $creator = new User(['name' => 'Test Creator', 'email' => 'creator@test.com', 'user_type' => 'CREATOR']);
            }
            if (!$brand) {
                $brand = new User(['name' => 'Test Brand', 'email' => 'brand@test.com', 'user_type' => 'BRAND']);
            }
            if (!$admin) {
                $admin = new User(['name' => 'Test Admin', 'email' => 'admin@test.com', 'user_type' => 'ADMIN']);
            }

            switch ($type) {
                case 'collaboration-request':
                    if (!$collaboration) {
                        $this->error('No collaboration found. Please create test data first.');

                        return;
                    }
                    Mail::to($email)->send(new CollaborationRequestReceived($collaboration));
                    break;

                case 'collaboration-accepted':
                    if (!$collaboration) {
                        $this->error('No collaboration found.');

                        return;
                    }
                    Mail::to($email)->send(new CollaborationAcceptedByCreator($collaboration));
                    break;

                case 'payment-secured':
                    if (!$collaboration || !$payment) {
                        $this->error('No collaboration or payment found.');

                        return;
                    }
                    Mail::to($email)->send(new PaymentSecuredNotification($collaboration, $payment));
                    break;

                case 'deliverable-submitted':
                    if (!$collaboration) {
                        $this->error('No collaboration found.');

                        return;
                    }
                    Mail::to($email)->send(new DeliverableSubmittedNotification($collaboration));
                    break;

                case 'deliverable-approved':
                    if (!$collaboration || !$payment) {
                        $this->error('No collaboration or payment found.');

                        return;
                    }
                    Mail::to($email)->send(new DeliverableApprovedNotification($collaboration, $payment));
                    break;

                case 'deliverable-rejected':
                    if (!$collaboration) {
                        $this->error('No collaboration found.');

                        return;
                    }
                    Mail::to($email)->send(new DeliverableRejectedNotification($collaboration, 'The deliverable needs some revisions. Please check the feedback and resubmit.'));
                    break;

                case 'collaboration-completed':
                    if (!$collaboration) {
                        $this->error('No collaboration found.');

                        return;
                    }
                    Mail::to($email)->send(new CollaborationCompletedNotification($collaboration, $creator));
                    break;

                case 'payout-approved':
                    if (!$payout) {
                        $this->error('No payout request found.');

                        return;
                    }
                    Mail::to($email)->send(new PayoutApprovedNotification($payout));
                    break;

                case 'payout-rejected':
                    if (!$payout) {
                        $this->error('No payout request found.');

                        return;
                    }
                    Mail::to($email)->send(new PayoutRejectedNotification($payout, 'Your account information could not be verified. Please update your payout details.'));
                    break;

                case 'payout-processed':
                    if (!$payout) {
                        $this->error('No payout request found.');

                        return;
                    }
                    Mail::to($email)->send(new PayoutProcessedNotification($payout));
                    break;

                case 'payout-request':
                    if (!$payout) {
                        $this->error('No payout request found.');

                        return;
                    }
                    Mail::to($email)->send(new NewPayoutRequestNotification($payout, $creator));
                    break;

                case 'user-suspended':
                    Mail::to($email)->send(new UserSuspendedNotification($creator, 'Multiple policy violations reported by other users.'));
                    break;

                case 'user-unsuspended':
                    Mail::to($email)->send(new UserUnsuspendedNotification($creator));
                    break;

                case 'new-message':
                    if (!$message) {
                        $this->error('No message found.');

                        return;
                    }
                    Mail::to($email)->send(new NewMessageNotification($message, $message->sender, $message->receiver));
                    break;

                case 'payment-refunded':
                    if (!$payment) {
                        $this->error('No payment found.');

                        return;
                    }
                    Mail::to($email)->send(new PaymentRefundedNotification($payment, $payment->collaboration, 'The collaboration was cancelled by mutual agreement.'));
                    break;

                default:
                    $this->error("Unknown email type: {$type}");

                    return;
            }

            $this->info("✅ Email sent successfully to {$email}");
            $this->info('Check your Mailtrap inbox: https://mailtrap.io/inboxes');
        } catch (\Exception $e) {
            $this->error('❌ Error sending email: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
        }
    }

    protected function testAllEmails($email): void
    {
        $types = [
            'collaboration-request',
            'collaboration-accepted',
            'payment-secured',
            'deliverable-submitted',
            'deliverable-approved',
            'deliverable-rejected',
            'collaboration-completed',
            'payout-approved',
            'payout-rejected',
            'payout-processed',
            'payout-request',
            'user-suspended',
            'user-unsuspended',
            'new-message',
            'payment-refunded',
        ];

        $this->info('Sending ' . count($types) . ' test emails...');
        $this->newLine();

        $bar = $this->output->createProgressBar(count($types));
        $bar->start();

        foreach ($types as $type) {
            $this->sendTestEmail($type, $email);
            $bar->advance();
            sleep(1); // Small delay to avoid rate limiting
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('✅ All test emails sent!');
        $this->info('Check your Mailtrap inbox: https://mailtrap.io/inboxes');
    }
}
