let sessionId = null;
let token = null;
let questionThreshold = 60;
let blurStartTime = null;

let activeQuestionText = null;
let activeQuestionStart = null;
let flaggedQuestions = new Set();

// Load active session
chrome.storage.local.get(["sessionId", "token", "threshold"], (data) => {
  if (data.sessionId) {
    sessionId = data.sessionId;
    token = data.token || null;
    questionThreshold = data.threshold || 60;
  }
});

chrome.storage.onChanged.addListener((changes) => {
  if (changes.sessionId) sessionId = changes.sessionId.newValue || null;
  if (changes.token) token = changes.token.newValue || null;
  if (changes.threshold) questionThreshold = changes.threshold.newValue || 60;
});

function sendEvent(eventType, details, durationSeconds = 0) {
  if (!sessionId || !token) return;
  chrome.runtime.sendMessage({
    type: "LOG_EVENT",
    payload: {
      session_id: sessionId,
      token: token,
      event_type: eventType,
      details: details,
      duration_seconds: durationSeconds
    }
  });
}

// 1. TAB SWITCH & LOST FOCUS DURATION MONITOR
document.addEventListener("visibilitychange", () => {
  if (!sessionId) return;
  if (document.hidden) {
    blurStartTime = Date.now();
  } else if (blurStartTime) {
    const elapsedSeconds = Math.max(1, Math.round((Date.now() - blurStartTime) / 1000));
    blurStartTime = null;
    sendEvent("TAB_SWITCH", "Switched away from exam tab", elapsedSeconds);
  }
});

// 2. COPY DETECTION
document.addEventListener("copy", () => {
  if (!sessionId) return;
  const copiedText = window.getSelection().toString().trim().substring(0, 150);
  sendEvent("COPY_ATTEMPT", `Copied text: "${copiedText || '[Empty/Selection]'}"`);
});

// 3. QUESTION TIME TRACKING (Google Forms & Microsoft Forms)
function getQuestionContainer(target) {
  return target.closest('.Qr7Oae') || target.closest('[data-automation-id="questionItem"]');
}

function getQuestionTitle(container) {
  const titleEl = container.querySelector('[role="heading"]') || container.querySelector('[data-automation-id="questionTitle"]');
  return titleEl ? titleEl.innerText.trim().substring(0, 100) : "Unnamed Question";
}

function checkPreviousQuestionDuration() {
  if (activeQuestionText && activeQuestionStart) {
    const spentSec = Math.round((Date.now() - activeQuestionStart) / 1000);
    if (spentSec >= questionThreshold && !flaggedQuestions.has(activeQuestionText)) {
      flaggedQuestions.add(activeQuestionText);
      sendEvent("LONG_QUESTION", `Took too long on: "${activeQuestionText}"`, spentSec);
    }
  }
}

document.addEventListener("focusin", (e) => {
  if (!sessionId) return;
  const container = getQuestionContainer(e.target);
  if (!container) return;

  const title = getQuestionTitle(container);
  if (title !== activeQuestionText) {
    checkPreviousQuestionDuration();
    activeQuestionText = title;
    activeQuestionStart = Date.now();
  }
});

setInterval(() => {
  if (!sessionId || document.hidden) return;
  checkPreviousQuestionDuration();
}, 10000);