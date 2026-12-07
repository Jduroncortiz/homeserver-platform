// controllers/commandDispatcher.js
let queue = [];
let isProcessing = false;
let sendFunction = null;

function setSendFunction(fn) {
  sendFunction = fn;
}

function enqueueCommand(command) {
  queue.push(command);
  processQueue();
}

async function processQueue() {
  if (isProcessing || queue.length === 0 || !sendFunction) return;

  isProcessing = true;
  while (queue.length > 0) {
    const command = queue.shift();
    console.log('Dispatching command:', command);
    sendFunction(command); // uses injected function
    await new Promise(resolve => setTimeout(resolve, 2500));
  }
  isProcessing = false;
}

module.exports = {
  enqueueCommand,
  setSendFunction
};
