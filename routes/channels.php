<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.{id}', function ($user, $id) {
    return ['id' => $user->id, 'name' => $user->name];
});

Broadcast::channel('chat.group.main', function ($user) {
    return ['id' => $user->id, 'name' => $user->name];
});