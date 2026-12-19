<?php

namespace App\Notifications\Admissions;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Application $application)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        $channels = [];

        if (is_string($notifiable->routeNotificationFor('mail')) && $notifiable->routeNotificationFor('mail') !== '') {
            $channels[] = 'mail';
        }
        if (is_string($notifiable->routeNotificationFor('sms')) && $notifiable->routeNotificationFor('sms') !== '') {
            $channels[] = 'sms';
        }

        return $channels;
    }

    public function viaQueues(): array
    {
        return [
            'mail' => 'mail',
            'sms' => 'sms',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->application->loadMissing(['applicant', 'programme', 'session']);
        $programmeName = $application->programme->name;
        $duration = $application->training_duration_weeks !== null
            ? $application->training_duration_weeks.' weeks'
            : ($application->programme->duration_months !== null
                ? $application->programme->duration_months.' months'
                : 'as specified by the Academy');

        $candidateName = collect([
            data_get($application->personal_information, 'first_name'),
            data_get($application->personal_information, 'middle_name'),
            data_get($application->personal_information, 'last_name'),
        ])->filter(fn (mixed $name): bool => filled($name))->implode(' ');

        if (blank($candidateName)) {
            $candidateName = trim(($application->applicant?->first_name ?? '').' '.($application->applicant?->last_name ?? ''));
        }

        return (new MailMessage)
            ->subject('Congratulations - Admission Approved')
            ->greeting('Congratulations'.($candidateName !== '' ? ', '.$candidateName : '').'!')
            ->line('The Academy Management has approved your application and granted you admission into '.$programmeName.' for '.$duration.'.')
            ->line('You can now proceed to accept your admission, make the required payment, and download the required documents for compilation and submission to the School.')
            ->action('View Admission Status', route('admissions.application-status', $application->reference))
            ->line('Please keep your application reference '.$application->reference.' for future correspondence.');
    }

    public function toSms(object $notifiable): string
    {
        $application = $this->application->loadMissing(['applicant', 'programme']);
        $programmeName = $application->programme->name;
        $duration = $application->training_duration_weeks !== null
            ? $application->training_duration_weeks.' weeks'
            : ($application->programme->duration_months !== null
                ? $application->programme->duration_months.' months'
                : 'as specified');

        return 'Congratulations! Academy Management has approved your application and granted you admission into '
            .$programmeName.' for '.$duration.'. Proceed to accept admission, make payment, and download required documents. '
            .'Reference: '.$application->reference.'.';
    }
}
