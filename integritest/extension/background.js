const API_BASE = "https://integritest.freehosting.dev/backend/api";

function relay(url, payload, sendResponse) {
  fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  })
    .then(res => res.json())
    .then(data => sendResponse({ success: true, data }))
    .catch(err => {
      console.error("IntegriTest request failed:", err);
      sendResponse({ success: false, error: err.message });
    });
}

chrome.runtime.onMessage.addListener((message, sender, sendResponse) => {
  if (message.type === "LOG_EVENT") {
    relay(`${API_BASE}/log_event.php`, message.payload, sendResponse);
    return true;
  }
  if (message.type === "START_SESSION") {
    relay(`${API_BASE}/start_session.php`, message.payload, sendResponse);
    return true;
  }
  if (message.type === "END_SESSION") {
    relay(`${API_BASE}/end_session.php`, message.payload, sendResponse);
    return true;
  }
});