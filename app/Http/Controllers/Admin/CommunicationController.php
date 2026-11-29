<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;

class CommunicationController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Dispatch Communications & Notifications
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $res = $this->api->getConversations($token);
        $conversations = $this->api->extractList($res, 'conversations');

        $notifRes = $this->api->getNotifications($token);
        $notifications = $this->api->extractList($notifRes, 'notifications');

        $activeConvId = $request->query('conversation_id');
        $activeConversation = null;
        $messages = [];

        if ($activeConvId) {
            foreach ($conversations as $conv) {
                if (($conv['id'] ?? null) === $activeConvId) {
                    $activeConversation = $conv;
                    break;
                }
            }
        } elseif (!empty($conversations)) {
            $activeConversation = $conversations[0];
            $activeConvId = $activeConversation['id'] ?? null;
        }

        if ($activeConvId) {
            $msgRes = $this->api->getConversationMessages($activeConvId, $token);
            $messages = $this->api->extractList($msgRes, 'messages');
        }

        return view('admin.communication.index', [
            'conversations' => $conversations,
            'activeConvId' => $activeConvId,
            'activeConversation' => $activeConversation,
            'messages' => $messages,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Send Message in Conversation
     */
    public function sendMessage(string $id, Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $token = session('armada_access_token');
        $res = $this->api->sendConversationMessage($id, $validated['content'], $token);

        if (!($res['success'] ?? false)) {
            return back()->with('error', 'Gagal mengirim pesan: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', 'Pesan berhasil terkirim.');
    }
}
