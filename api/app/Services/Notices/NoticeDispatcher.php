<?php

namespace App\Services\Notices;

use App\Contracts\PushGateway;
use App\Enums\PushOutcome;
use App\Mail\NoticeMail;
use App\Models\PushSubscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Delivers each notice once, to every device of its owner or by email when there is none (AVI-05).
 */
final class NoticeDispatcher
{
    public function __construct(
        private readonly NoticePlanner $_planner,
        private readonly PushGateway $_push,
    ) {}

    /** @return int how many notices were sent */
    public function run(CarbonImmutable $now): int
    {
        $sent = 0;
        User::query()->with('pushSubscriptions')
            ->where(fn ($query) => $query->whereHas('pushSubscriptions')->orWhere('notices_by_email', true))
            ->each(function (User $user) use ($now, &$sent): void {
                try {
                    $sent += $this->sendTo($user, $now->setTimezone($user->timezone));
                } catch (\Throwable $error) {
                    report($error); // one person's problem does not leave the others without their notices
                }
            });

        return $sent;
    }

    private function sendTo(User $user, CarbonImmutable $now): int
    {
        return count(array_filter($this->_planner->dueAt($user, $now), fn (Notice $notice): bool => $this->once($user, $notice)));
    }

    /** @return bool whether it reached the person somewhere */
    public function deliver(User $user, Notice $notice): bool
    {
        if ($this->_push->isAvailable() && $this->toDevices($user->pushSubscriptions, $notice)) {
            return true;
        }
        if (! $user->notices_by_email || ! config('solvencia.notices.email')) {
            return false;
        }
        Mail::to($user)->send(new NoticeMail($notice));

        return true;
    }

    /** The key is claimed before sending, so two runs at the same time send it once. */
    private function once(User $user, Notice $notice): bool
    {
        $row = ['user_id' => $user->id, 'notice_key' => $notice->key];
        if (DB::table('sent_notices')->insertOrIgnore([...$row, 'sent_at' => now()]) === 0) {
            return false;
        }
        if ($this->deliver($user, $notice)) {
            return true;
        }
        DB::table('sent_notices')->where($row)->delete();

        return false;
    }

    /** @param Collection<int, PushSubscription> $devices */
    private function toDevices(Collection $devices, Notice $notice): bool
    {
        $isDelivered = false;
        foreach ($devices->filter(fn (PushSubscription $device): bool => $device->exists) as $device) {
            $outcome = $this->_push->send($device, $notice);
            if ($outcome === PushOutcome::Gone) {
                $device->delete();
            }
            $isDelivered = $isDelivered || $outcome === PushOutcome::Delivered;
        }

        return $isDelivered;
    }
}
