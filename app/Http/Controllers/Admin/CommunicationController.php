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
     * Dispatch Communications & Chat
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $res = $this->api->getConversations($token);
        $conversations = $res['data'] ?? [];

        if (!is_array($conversations)) {
            $conversations = [];
        }

        $activeConvId = $request->query('conversation_id');
        $messages = [];

        if ($activeConvId) {
            $msgRes = $this->api->getConversationMessages($activeConvId, $token);
            $messages = $msgRes['data']['messages'] ?? [];
        } elseif (!empty($conversations)) {
            $first = $conversations[0];
            $activeConvId = $first['id'] ?? null;
            if ($activeConvId) {
                $msgRes = $this->api->getConversationMessages($activeConvId, $token);
                $messages = $msgRes['data']['messages'] ?? [];
            }
        }

        return view('admin.communication.index', [
            'conversations' => $conversations,
            'activeConvId' => $activeConvId,
            'messages' => $messages,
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

        if (!$res['success']) {
            return back()->with('error', 'Gagal mengirim pesan: ' . ($res['error']['message'] ?? 'Error'));
        }

        return back()->with('success', 'Pesan berhasil terkirim ke kanal pengemudi.');
    }
}
