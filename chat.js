const socket = io('http://localhost:3000');

let currentSessionId = null;

function joinSession(sessionId, userId, userName, role) {
    currentSessionId = sessionId;
    socket.emit('join-session', { 
        sessionId, 
        userId, 
        userName, 
        role 
    });
}

socket.on('user-joined', (data) => {
    addMessage(`${data.userName} (${data.role}) joined`, 'system');
});

socket.on('user-left', (data) => {
    addMessage('Someone left the session', 'system');
});

socket.on('new-message', (data) => {
    addMessage(data.message, 'other', data.userName);
});

socket.on('user-typing', (data) => {
    // Show typing indicator
    showTypingIndicator(data.userName);
});

function sendMessage() {
    const message = document.getElementById('messageInput').value.trim();
    if (message && currentSessionId) {
        socket.emit('chat-message', {
            sessionId: currentSessionId,
            message,
            userName: '<?php echo $_SESSION["user_name"]; ?>'
        });
        addMessage(message, 'self');
        document.getElementById('messageInput').value = '';
    }
}

function addMessage(message, type, username = '') {
    const chatBox = document.getElementById('chatMessages');
    const msgDiv = document.createElement('div');
    msgDiv.className = `message ${type}`;
    
    if (type === 'self') {
        msgDiv.innerHTML = `<div><strong>You:</strong> ${message}</div>`;
    } else if (type === 'other') {
        msgDiv.innerHTML = `<div><strong>${username}:</strong> ${message}</div>`;
    } else {
        msgDiv.innerHTML = `<div class="system">${message}</div>`;
    }
    
    chatBox.appendChild(msgDiv);
    chatBox.scrollTop = chatBox.scrollHeight;
}

document.getElementById('messageInput').addEventListener('keypress', (e) => {
    if (e.key === 'Enter') sendMessage();
});
