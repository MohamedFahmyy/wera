<?php

namespace App\Http\Controllers\API\Rider;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Repositories\NotificationRepository;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = NotificationRepository::authNotifyListByStatus(request('is_read'));

        $totalUnRead = NotificationRepository::query()->unRead()->where('user_id', auth()->id())->count();


        return $this->json('Notification list', [
            'total_unread' => $totalUnRead,
            'notification' => NotificationResource::collection($notifications),
        ]);
    }

    public function update(Notification $notification)
    {
        $notification = NotificationRepository::readUpdateByRequest($notification);

        return $this->json('Notification read successfully', [
            'notification' => NotificationResource::make($notification),
        ]);
    }

    /** Marks every unread notification of the signed-in user read, the same way `update` does one. */
    public function readAll()
    {
        $updated = Notification::query()
            ->where('user_id', auth()->id())
            ->unRead()
            ->update(['is_read' => 1]);

        return $this->json(__('All notifications marked as read'), ['updated' => $updated]);
    }

    public function delete($notification)
    {
        $notification = NotificationRepository::find($notification);

        if (! $notification) {
            return $this->json('Notification not found', [], 422);
        }

        $notification->delete();

        return $this->json('Notification deleted successfully');
    }
}
