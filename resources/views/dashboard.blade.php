<x-app-layout>
    <div class="py-6" x-data="chatApp()" x-init="initWebSocket()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg flex" style="height: 75vh;">
                
                <!-- Sidebar: Daftar User & Group -->
                <div class="w-1/3 border-r border-gray-200 bg-gray-50 p-4 flex flex-col">
                    <h3 class="font-bold text-lg mb-4 text-gray-700">Channels & Users</h3>
                    
                    <!-- Group Chat Button -->
                    <button @click="selectChat('group', 999, 'Group Global')"
                        :class="activeId === 999 && chatType === 'group' ? 'bg-blue-500 text-white' : 'bg-white text-gray-700'"
                        class="w-full text-left p-3 rounded-lg shadow-sm mb-4 font-semibold flex justify-between items-center transition">
                        <span>Group Global</span>
                    </button>

                    <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Private Messages</h4>
                    <div class="flex-1 overflow-y-auto space-y-2">
                        @foreach($users as $user)
                            <button @click="selectChat('private', {{ $user->id }}, '{{ $user->name }}')"
                                :class="activeId === {{ $user->id }} && chatType === 'private' ? 'bg-blue-500 text-white' : 'bg-white text-gray-700'"
                                class="w-full text-left p-3 rounded-lg shadow-sm flex items-center justify-between transition">
                                <span class="font-medium">{{ $user->name }}</span>
                                <!-- Indikator Status Online / Offline -->
                                <span :class="onlineUsers.includes({{ $user->id }}) ? 'bg-green-500' : 'bg-gray-300'" 
                                      class="w-3 h-3 rounded-full border border-white shadow-sm"></span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Chat Area -->
                <div class="w-2/3 flex flex-col bg-white">
                    <!-- Chat Header -->
                    <div class="p-4 border-b border-gray-200 bg-gray-50 flex items-center">
                        <h3 class="font-bold text-gray-700 text-lg" x-text="activeChatName">Pilih obrolan untuk memulai</h3>
                    </div>

                    <!-- Messages List -->
                    <div class="flex-1 p-4 overflow-y-auto bg-gray-100 space-y-4" id="chat-box">
                        <template x-for="msg in messages" :key="msg.id">
                            <div :class="msg.sender_id === {{ auth()->id() }} ? 'text-right' : 'text-left'">
                                <div :class="msg.sender_id === {{ auth()->id() }} ? 'bg-blue-500 text-white rounded-br-none' : 'bg-white text-gray-800 rounded-bl-none'"
                                     class="inline-block p-3 rounded-2xl max-w-md shadow-sm">
                                    <span class="block text-xs font-bold opacity-75 mb-1" x-text="msg.sender.name"></span>
                                    <p class="text-sm leading-relaxed" x-text="msg.message"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Message Input -->
                    <div class="p-4 border-t border-gray-200 bg-white" x-show="activeId">
                        <form @submit.prevent="sendMessage()" class="flex space-x-2">
                            <input type="text" x-model="newMessage" placeholder="Tulis pesan..." 
                                   class="flex-1 border-gray-300 focus:border-blue-500 focus:ring focus:ring-blue-200 rounded-lg shadow-sm">
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-5 py-2 rounded-lg font-medium transition">
                                Kirim
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Alpine.js Logic & Laravel Echo Integration -->
    <script>
        function chatApp() {
            return {
                chatType: '',
                activeId: null,
                activeChatName: 'Pilih obrolan untuk memulai',
                messages: [],
                newMessage: '',
                onlineUsers: [],

                initWebSocket() {
                    // Fitur Presence Tracking: Melacak siapa saja yang Online/Offline
                    // Bergabung ke channel group global untuk memantau status user
                    Echo.join('chat.group.main')
                        .here((users) => {
                            this.onlineUsers = users.map(u => u.id);
                        })
                        .joining((user) => {
                            if (!this.onlineUsers.includes(user.id)) this.onlineUsers.push(user.id);
                        })
                        .leaving((user) => {
                            this.onlineUsers = this.onlineUsers.filter(id => id !== user.id);
                        })
                        .listen('MessageSent', (e) => {
                            if (this.chatType === 'group') {
                                this.messages.push(e.message);
                                this.scrollToBottom();
                            }
                        });

                    // Bergabung ke channel pribadi user yang sedang login saat ini
                    Echo.join('chat.' + {{ auth()->id() }})
                        .listen('MessageSent', (e) => {
                            if (this.chatType === 'private' && e.message.sender_id === this.activeId) {
                                this.messages.push(e.message);
                                this.scrollToBottom();
                            }
                        });
                },

                selectChat(type, id, name) {
                    this.chatType = type;
                    this.activeId = id;
                    this.activeChatName = name;

                    // Ambil riwayat chat lama dari database lewat API
                    fetch(`/messages/${type}/${id}`)
                        .then(res => res.json())
                        .then(data => {
                            this.messages = data;
                            this.scrollToBottom();
                        });
                },

                sendMessage() {
                    if (this.newMessage.trim() === '') return;

                    let payload = {
                        receiver_id: this.activeId,
                        chat_type: this.chatType,
                        message: this.newMessage
                    };

                    fetch('/messages', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(res => res.json())
                    .then(data => {
                        // Masukkan pesan langsung ke layar pengirim
                        this.messages.push(data.message);
                        this.newMessage = '';
                        this.scrollToBottom();
                    });
                },

                scrollToBottom() {
                    setTimeout(() => {
                        const box = document.getElementById('chat-box');
                        box.scrollTop = box.scrollHeight;
                    }, 50);
                }
            }
        }
    </script>
</x-app-layout>