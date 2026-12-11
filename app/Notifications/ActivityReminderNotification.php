<?php

namespace App\Notifications;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Pengingat bahwa sebuah kegiatan akan segera dimulai.
 *
 * Dikirim sinkron dari scheduler (itinerary:send-reminders) sehingga tidak
 * bergantung pada queue worker. Kanal:
 *  - database : selalu (tampil di lonceng notifikasi aplikasi)
 *  - webpush  : jika VAPID dikonfigurasi dan perangkat sudah berlangganan
 *  - mail     : jika REMINDER_MAIL=true
 */
class ActivityReminderNotification extends Notification
{
    public function __construct(public readonly Activity $activity) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        $channels = ['database'];

        if (filled(config('webpush.vapid.public_key')) && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        if (config('itinerary.reminders.mail') && filled($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * @return array{trip_id: string, activity_id: string, title: string, body: string, url: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'trip_id' => $this->activity->trip_id,
            'activity_id' => $this->activity->getKey(),
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => $this->url(),
        ];
    }

    public function toWebPush(User $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title())
            ->body($this->body())
            ->icon(asset('android-chrome-192x192.png'))
            ->badge(asset('favicon-32x32.png'))
            ->tag('activity-' . $this->activity->getKey())
            ->data(['url' => $this->url()])
            ->options(['TTL' => 3600, 'urgency' => 'high']);
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting('Hai, ' . $notifiable->first_name . '!')
            ->line($this->body())
            ->action('Lihat jadwal', $this->url());
    }

    private function title(): string
    {
        return '⏰ ' . $this->activity->title;
    }

    private function body(): string
    {
        $time = Activity::formatTime($this->activity->start_time);
        $place = $this->activity->from_name ?: $this->activity->to_name;

        return trim(sprintf(
            'Mulai pukul %s%s — %s',
            $time ?? '-',
            $place ? ' di ' . $place : '',
            $this->activity->trip->title,
        ));
    }

    private function url(): string
    {
        return route('trips.show', $this->activity->trip_id) . '?day=' . $this->activity->trip_day_id;
    }
}
