// Socket.IO Server
const express = require('express');
const http = require('http');
const socketIo = require('socket.io');

const app = express();
const server = http.createServer(app);
const io = socketIo(server, {
    cors: {
        origin: "http://localhost:8000",
        methods: ["GET", "POST"],
        credentials: true
    }
});

// Store connected users
const users = new Map();

io.on('connection', (socket) => {
    console.log('🔗 New user connected:', socket.id);
    
    // User joins the chat
    socket.on('join', (userData) => {
        if (!userData.userId || !userData.username) {
            console.error('Invalid join data:', userData);
            return;
        }
        
        users.set(socket.id, {
            id: userData.userId,
            username: userData.username,
            socketId: socket.id,
            joinedAt: new Date().toISOString()
        });
        
        console.log(`👤 ${userData.username} joined the chat`);
        
        // Send welcome message
        socket.emit('welcome', {
            message: `Welcome to the chat, ${userData.username}!`,
            timestamp: new Date().toISOString()
        });
        
        // Notify others that user came online
        socket.broadcast.emit('user_status', {
            userId: userData.userId,
            username: userData.username,
            status: 'online',
            timestamp: new Date().toISOString()
        });
        
        // Broadcast updated user list
        broadcastUserList();
    });
    
    // User sends a message
    socket.on('send_message', (data) => {
        if (!data.userId || !data.username || !data.message) {
            console.error('Invalid message data:', data);
            return;
        }
        
        console.log(`💬 Message from ${data.username}: ${data.message.substring(0, 50)}...`);
        
        // Broadcast to all connected clients
        io.emit('receive_message', {
            userId: data.userId,
            username: data.username,
            message: data.message,
            timestamp: new Date().toISOString()
        });
    });
    
    // User disconnects
    socket.on('disconnect', () => {
        const user = users.get(socket.id);
        if (user) {
            console.log(`👋 ${user.username} disconnected`);
            
            // Notify others that user went offline
            socket.broadcast.emit('user_status', {
                userId: user.id,
                username: user.username,
                status: 'offline',
                timestamp: new Date().toISOString()
            });
            
            users.delete(socket.id);
            broadcastUserList();
        }
    });
});

// Broadcast user list to all clients
function broadcastUserList() {
    const userList = Array.from(users.values()).map(user => ({
        userId: user.id,
        username: user.username
    }));
    
    io.emit('update_users', userList);
    console.log(`📊 Online users: ${userList.length}`);
}

// Basic routes for testing
app.get('/', (req, res) => {
    res.json({
        status: 'online',
        service: 'Chat Socket.IO Server',
        online_users: Array.from(users.values()).length,
        timestamp: new Date().toISOString()
    });
});

app.get('/health', (req, res) => {
    res.json({ status: 'healthy', timestamp: new Date().toISOString() });
});

// Start server
const PORT = 3000;
server.listen(PORT, () => {
    console.log(`✅ Socket.IO server running on port ${PORT}`);
    console.log(`🌐 WebSocket URL: ws://localhost:${PORT}`);
    console.log(`📡 HTTP URL: http://localhost:${PORT}`);
});