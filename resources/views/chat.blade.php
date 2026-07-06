@extends('layouts.app')

@section('title', 'Chat')

@section('content')
<div x-data="chatApp()" x-init="init()" class="h-[calc(100vh-120px)] flex bg-white dark:bg-gray-800 rounded-xl shadow-lg overflow-hidden border border-gray-200 dark:border-gray-700">
    
    <!-- Left Sidebar: Contacts & Conversations -->
    <div class="w-80 border-r border-gray-200 dark:border-gray-700 flex flex-col bg-gray-50 dark:bg-gray-900">
        <!-- Header -->
        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                <i class="fas fa-comments text-primary-500"></i>
                Messages
            </h2>
        </div>

        <!-- Search -->
        <div class="p-3 border-b border-gray-200 dark:border-gray-700">
            <div class="relative">
                <input 
                    type="text" 
                    x-model="searchQuery" 
                    placeholder="Search contacts..."
                    class="w-full pl-10 pr-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                >
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex border-b border-gray-200 dark:border-gray-700">
            <button 
                @click="activeTab = 'recent'" 
                :class="activeTab === 'recent' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                class="flex-1 py-2.5 text-sm font-medium border-b-2 transition-colors"
            >
                Recent
            </button>
            <button 
                @click="activeTab = 'contacts'" 
                :class="activeTab === 'contacts' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                class="flex-1 py-2.5 text-sm font-medium border-b-2 transition-colors"
            >
                Contacts
            </button>
        </div>

        <!-- Contact/Conversation List -->
        <div class="flex-1 overflow-y-auto">
            <!-- Recent Conversations -->
            <template x-if="activeTab === 'recent'">
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="conv in filteredConversations" :key="conv.id">
                        <button 
                            @click="openConversation(conv.other_user)"
                            :class="selectedUser && selectedUser.id === conv.other_user.id ? 'bg-primary-50 dark:bg-primary-900/20' : 'hover:bg-gray-100 dark:hover:bg-gray-800'"
                            class="w-full p-3 flex items-center gap-3 transition-colors text-left"
                        >
                            <div class="relative">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center text-white font-semibold text-lg">
                                    <template x-if="conv.other_user.avatar">
                                        <img :src="'/storage/' + conv.other_user.avatar" class="w-12 h-12 rounded-full object-cover">
                                    </template>
                                    <template x-if="!conv.other_user.avatar">
                                        <span x-text="conv.other_user.name.charAt(0).toUpperCase()"></span>
                                    </template>
                                </div>
                                <template x-if="conv.unread_count > 0">
                                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-medium" x-text="conv.unread_count > 9 ? '9+' : conv.unread_count"></span>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium text-gray-900 dark:text-gray-100 truncate" x-text="conv.other_user.name"></span>
                                    <span x-show="conv.latest_message" class="text-xs text-gray-500 dark:text-gray-400" x-text="formatTime(conv.latest_message?.created_at)"></span>
                                </div>
                                <p class="text-sm text-gray-500 dark:text-gray-400 truncate" x-text="conv.latest_message?.body || 'No messages yet'"></p>
                            </div>
                        </button>
                    </template>
                    <template x-if="filteredConversations.length === 0">
                        <div class="p-6 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-inbox text-3xl mb-2"></i>
                            <p class="text-sm">No conversations yet</p>
                            <p class="text-xs mt-1">Start a new chat from Contacts</p>
                        </div>
                    </template>
                </div>
            </template>

            <!-- All Contacts -->
            <template x-if="activeTab === 'contacts'">
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="user in filteredContacts" :key="user.id">
                        <button 
                            @click="openConversation(user)"
                            :class="selectedUser && selectedUser.id === user.id ? 'bg-primary-50 dark:bg-primary-900/20' : 'hover:bg-gray-100 dark:hover:bg-gray-800'"
                            class="w-full p-3 flex items-center gap-3 transition-colors text-left"
                        >
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-gray-400 to-gray-600 flex items-center justify-center text-white font-semibold text-lg">
                                <template x-if="user.avatar">
                                    <img :src="'/storage/' + user.avatar" class="w-12 h-12 rounded-full object-cover">
                                </template>
                                <template x-if="!user.avatar">
                                    <span x-text="user.name.charAt(0).toUpperCase()"></span>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="font-medium text-gray-900 dark:text-gray-100 truncate block" x-text="user.name"></span>
                                <span class="text-sm text-gray-500 dark:text-gray-400 truncate block" x-text="user.email"></span>
                            </div>
                        </button>
                    </template>
                    <template x-if="filteredContacts.length === 0">
                        <div class="p-6 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-users text-3xl mb-2"></i>
                            <p class="text-sm">No contacts found</p>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- Right Panel: Chat Area -->
    <div class="flex-1 flex flex-col">
        <!-- Chat Header -->
        <template x-if="selectedUser">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center gap-3 bg-white dark:bg-gray-800">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center text-white font-semibold">
                    <template x-if="selectedUser.avatar">
                        <img :src="'/storage/' + selectedUser.avatar" class="w-10 h-10 rounded-full object-cover">
                    </template>
                    <template x-if="!selectedUser.avatar">
                        <span x-text="selectedUser.name.charAt(0).toUpperCase()"></span>
                    </template>
                </div>
                <div class="flex-1">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100" x-text="selectedUser.name"></h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="selectedUser.email"></p>
                </div>
                <button @click="closeChat()" class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </template>

        <!-- Messages Area -->
        <div x-ref="messagesContainer" class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50 dark:bg-gray-900">
            <template x-if="!selectedUser">
                <div class="h-full flex flex-col items-center justify-center text-gray-400 dark:text-gray-500">
                    <i class="fas fa-comments text-6xl mb-4"></i>
                    <h3 class="text-xl font-medium text-gray-600 dark:text-gray-400">Select a conversation</h3>
                    <p class="text-sm">Choose someone to chat with</p>
                </div>
            </template>

            <template x-if="selectedUser && loading">
                <div class="h-full flex items-center justify-center">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-500"></div>
                </div>
            </template>

            <template x-if="selectedUser && !loading">
                <div class="space-y-4">
                    <template x-if="messages.length === 0">
                        <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                            <i class="fas fa-paper-plane text-3xl mb-2"></i>
                            <p class="text-sm">No messages yet. Send a message to start chatting!</p>
                        </div>
                    </template>
                    <template x-for="message in messages" :key="message.id">
                        <div :class="message.sender_id === currentUserId ? 'flex justify-end' : 'flex justify-start'">
                            <div :class="message.sender_id === currentUserId ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-700'" class="max-w-md px-4 py-2 rounded-2xl shadow-sm">
                                <p class="text-sm whitespace-pre-wrap break-words" x-text="message.body"></p>
                                <div :class="message.sender_id === currentUserId ? 'text-primary-200' : 'text-gray-400'" class="text-xs mt-1 flex items-center gap-1 justify-end">
                                    <span x-text="formatTime(message.created_at)"></span>
                                    <template x-if="message.sender_id === currentUserId && message.read_at">
                                        <i class="fas fa-check-double text-xs"></i>
                                    </template>
                                    <template x-if="message.sender_id === currentUserId && !message.read_at">
                                        <i class="fas fa-check text-xs"></i>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Message Input -->
        <template x-if="selectedUser">
            <div class="p-4 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <form @submit.prevent="sendMessage()" class="flex items-end gap-3">
                    <div class="flex-1">
                        <textarea 
                            x-model="newMessage" 
                            @keydown.enter.prevent="if(!$event.shiftKey) sendMessage()"
                            placeholder="Type a message..." 
                            rows="1"
                            class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-primary-500 focus:border-transparent resize-none"
                            :disabled="sending"
                        ></textarea>
                    </div>
                    <button 
                        type="submit" 
                        :disabled="!newMessage.trim() || sending"
                        :class="newMessage.trim() && !sending ? 'bg-primary-500 hover:bg-primary-600' : 'bg-gray-300 dark:bg-gray-600 cursor-not-allowed'"
                        class="p-3 rounded-xl text-white transition-colors"
                    >
                        <template x-if="sending">
                            <i class="fas fa-spinner fa-spin"></i>
                        </template>
                        <template x-if="!sending">
                            <i class="fas fa-paper-plane"></i>
                        </template>
                    </button>
                </form>
            </div>
        </template>
    </div>
</div>

<script>
function chatApp() {
    return {
        // Data from server
        companyUsers: @json($companyUsers),
        conversations: @json($conversations),
        currentUserId: {{ auth()->id() }},
        
        // UI State
        activeTab: 'recent',
        searchQuery: '',
        selectedUser: null,
        conversationId: null,
        messages: [],
        newMessage: '',
        loading: false,
        sending: false,
        lastMessageId: 0,
        pollInterval: null,

        init() {
            // Start polling for new messages when conversation is open
            this.startPolling();
            
            // Also poll for unread counts
            setInterval(() => this.fetchUnreadCounts(), 10000);

            // Open specific conversation when arriving from a notification.
            this.openConversationFromUrl();
        },

        openConversationFromUrl() {
            const params = new URLSearchParams(window.location.search);
            const userId = parseInt(params.get('user') || '', 10);

            if (!userId) {
                return;
            }

            const contactUser = this.companyUsers.find(user => user.id === userId);
            const conversationUser = this.conversations.find(conv => conv.other_user && conv.other_user.id === userId)?.other_user;
            const selectedUser = contactUser || conversationUser;

            if (selectedUser) {
                this.activeTab = 'recent';
                this.openConversation(selectedUser);
            }
        },

        get filteredConversations() {
            if (!this.searchQuery) return this.conversations;
            const query = this.searchQuery.toLowerCase();
            return this.conversations.filter(c => 
                c.other_user.name.toLowerCase().includes(query)
            );
        },

        get filteredContacts() {
            if (!this.searchQuery) return this.companyUsers;
            const query = this.searchQuery.toLowerCase();
            return this.companyUsers.filter(u => 
                u.name.toLowerCase().includes(query) || 
                u.email.toLowerCase().includes(query)
            );
        },

        async openConversation(user) {
            this.selectedUser = user;
            this.messages = [];
            this.loading = true;
            this.lastMessageId = 0;

            try {
                const response = await fetch(`/chat/user/${user.id}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await response.json();
                
                this.conversationId = data.conversation_id;
                this.messages = data.messages;
                if (this.messages.length > 0) {
                    this.lastMessageId = this.messages[this.messages.length - 1].id;
                }
                
                // Update unread count in conversations list
                const convIndex = this.conversations.findIndex(c => c.other_user.id === user.id);
                if (convIndex !== -1) {
                    this.conversations[convIndex].unread_count = 0;
                }

                this.$nextTick(() => this.scrollToBottom());
            } catch (error) {
                console.error('Error loading conversation:', error);
            } finally {
                this.loading = false;
            }
        },

        async sendMessage() {
            if (!this.newMessage.trim() || this.sending) return;

            this.sending = true;
            const messageBody = this.newMessage;
            this.newMessage = '';

            try {
                const response = await fetch('/chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        recipient_id: this.selectedUser.id,
                        body: messageBody
                    })
                });

                const data = await response.json();
                this.messages.push(data.message);
                this.lastMessageId = data.message.id;
                this.conversationId = data.conversation_id;

                // Update or add to conversations list
                this.updateConversationsList(data.message);

                this.$nextTick(() => this.scrollToBottom());
            } catch (error) {
                console.error('Error sending message:', error);
                this.newMessage = messageBody; // Restore message on error
            } finally {
                this.sending = false;
            }
        },

        updateConversationsList(message) {
            const existingIndex = this.conversations.findIndex(c => c.other_user.id === this.selectedUser.id);
            
            if (existingIndex !== -1) {
                this.conversations[existingIndex].latest_message = message;
                // Move to top
                const conv = this.conversations.splice(existingIndex, 1)[0];
                this.conversations.unshift(conv);
            } else {
                // Add new conversation
                this.conversations.unshift({
                    id: this.conversationId,
                    other_user: this.selectedUser,
                    latest_message: message,
                    unread_count: 0
                });
            }
        },

        startPolling() {
            this.pollInterval = setInterval(async () => {
                if (!this.conversationId || !this.selectedUser) return;

                try {
                    const response = await fetch(`/chat/conversation/${this.conversationId}/messages?after=${this.lastMessageId}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    const data = await response.json();

                    if (data.messages.length > 0) {
                        this.messages.push(...data.messages);
                        this.lastMessageId = data.messages[data.messages.length - 1].id;
                        this.$nextTick(() => this.scrollToBottom());
                    }
                } catch (error) {
                    console.error('Error polling messages:', error);
                }
            }, 3000);
        },

        async fetchUnreadCounts() {
            try {
                const response = await fetch('/chat/unread-counts', {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await response.json();

                // Update sidebar badge if exists
                const badge = document.getElementById('chat-unread-badge');
                if (badge) {
                    badge.textContent = data.total > 9 ? '9+' : data.total;
                    badge.style.display = data.total > 0 ? 'flex' : 'none';
                }

                // Update conversation unread counts
                this.conversations.forEach(conv => {
                    if (data.conversations[conv.id] !== undefined && 
                        (!this.selectedUser || conv.other_user.id !== this.selectedUser.id)) {
                        conv.unread_count = data.conversations[conv.id];
                    }
                });
            } catch (error) {
                console.error('Error fetching unread counts:', error);
            }
        },

        closeChat() {
            this.selectedUser = null;
            this.conversationId = null;
            this.messages = [];
        },

        scrollToBottom() {
            const container = this.$refs.messagesContainer;
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        },

        formatTime(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            const now = new Date();
            const diffDays = Math.floor((now - date) / (1000 * 60 * 60 * 24));

            if (diffDays === 0) {
                return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            } else if (diffDays === 1) {
                return 'Yesterday';
            } else if (diffDays < 7) {
                return date.toLocaleDateString([], { weekday: 'short' });
            } else {
                return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
            }
        }
    };
}
</script>
@endsection
