<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->validate(['type' => 'nullable|in:info,alerte_budget,securite'])['type'] ?? null;

        $notifications = Notification::where('client_id', $this->client()->id)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('date_envoi')->orderByDesc('id')
            ->paginate(20);

        return response()->json($notifications);
    }

    public function marquerLue(Notification $notification): JsonResponse
    {
        abort_if((int) $notification->client_id !== (int) $this->client()->id, 404, 'Notification introuvable.');
        $notification->update(['lu' => true]);

        return response()->json($notification);
    }

    public function toutMarquerLu(): JsonResponse
    {
        $nombre = Notification::where('client_id', $this->client()->id)->where('lu', false)->update(['lu' => true]);

        return response()->json(['message' => "$nombre notification(s) marquée(s) comme lue(s)."]);
    }
}
