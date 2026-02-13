<?php


namespace App\Repositories\Eloquent;


use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Models\User;


class NotificationRepository implements NotificationRepositoryInterface
{
    public function unreadCount(int $userId): int
    {
       return User::findOrFail($userId)->unreadNotifications()->count();
    }


    public function all(int $userId)
    {
       return User::findOrFail($userId)->notifications()->latest()->get();
    }


    public function unread(int $userId)
    {
       return User::findOrFail($userId)->unreadNotifications()->latest()->get();
    }


    public function markAsRead(int $userId, string $notificationId)
    {
        $notification = User::findOrFail($userId)->notifications()->where('id', $notificationId)->firstOrFail();
        $notification->markAsRead();
        return $notification;
    }


    public function markAllAsRead(int $userId)
    {
       return User::findOrFail($userId)->unreadNotifications->markAsRead();
    }
}