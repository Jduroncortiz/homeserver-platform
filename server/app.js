const websocketService = require('./services/websocketService');
const schedulerService = require('./services/schedulerService');
const notificationService = require('./services/notificationService');
const db = require('./config/database');

// Start WebSocket server
websocketService.start();

// Start Scheduler
schedulerService.start();
notificationService.start();
