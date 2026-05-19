<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Events\MessageSent;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index()
    {
        $users = User::where('id', '!=', auth()->id())->get();
        return view('dashboard', compact('users'));
    }

    public function getMessages($chat_type, $receiver_id)
    {
        if ($chat_type === 'private') {
            $messages = Message::with('sender')
                ->where(function($q) use ($receiver_id) {
                    $q->where('sender_id', auth()->id())->where('receiver_id', $receiver_id);
                })
                ->orWhere(function($q) use ($receiver_id) {
                    $q->where('sender_id', $receiver_id)->where('receiver_id', auth()->id());
                })
                ->oldest()
                ->get();
        } else {
            $messages = Message::with('sender')
                ->where('chat_type', 'group')
                ->oldest()
                ->get();
        }

        return response()->json($messages);
    }

    public function sendMessage(Request $request)
    {
        $message = Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $request->receiver_id,
            'chat_type' => $request->chat_type,
            'message' => $request->message,
        ]);
        broadcast(new MessageSent($message));

        return response()->json(['status' => 'Message Sent!', 'message' => $message->load('sender')]);
    }
}