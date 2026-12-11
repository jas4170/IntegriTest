document.addEventListener("DOMContentLoaded", () => {
  chrome.storage.local.get(["sessionId", "examTitle"], (data) => {
    if (data.sessionId) {
      showActiveState(data.examTitle);
    }
  });
});

document.getElementById("startBtn").addEventListener("click", () => {
  const exam_code = document.getElementById("examCode").value.trim();
  const student_name = document.getElementById("studentName").value.trim();
  const student_number = document.getElementById("studentNumber").value.trim();

  chrome.runtime.sendMessage(
    { type: "START_SESSION", payload: { exam_code, student_name, student_number } },
    (response) => {
      const result = response?.data;
      if (result && result.success) {
        chrome.storage.local.set({
          sessionId: result.session_id,
          token: result.token,
          examTitle: result.exam_title,
          threshold: result.threshold
        }, () => showActiveState(result.exam_title));
      } else {
        document.getElementById("status").style.color = "red";
        document.getElementById("status").innerText = result?.message || "Failed to start session.";
      }
    }
  );
});

document.getElementById("stopBtn").addEventListener("click", () => {
  chrome.storage.local.get(["sessionId", "token"], ({ sessionId, token }) => {
    if (sessionId) {
      chrome.runtime.sendMessage({ type: "END_SESSION", payload: { session_id: sessionId, token } }, () => {
        chrome.storage.local.clear(() => {
          document.getElementById("setupForm").style.display = "block";
          document.getElementById("stopBtn").style.display = "none";
          document.getElementById("status").innerText = "Session ended.";
        });
      });
    } else {
      chrome.storage.local.clear(() => {
        document.getElementById("setupForm").style.display = "block";
        document.getElementById("stopBtn").style.display = "none";
        document.getElementById("status").innerText = "Session ended.";
      });
    }
  });
});

function showActiveState(title) {
  document.getElementById("setupForm").style.display = "none";
  document.getElementById("stopBtn").style.display = "block";
  document.getElementById("status").style.color = "green";
  document.getElementById("status").innerText = `Monitoring Active: ${title}`;
}