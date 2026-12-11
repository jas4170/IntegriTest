document.addEventListener('click', (e) => {
  if (e.target.classList.contains('inspect-btn')) {
    viewLogs(e.target.dataset.sessionId);
  }
});

document.getElementById('examSelect')?.addEventListener('change', (e) => {
  e.target.form.submit();
});

document.getElementById('refreshBtn')?.addEventListener('click', () => {
  location.reload();
});

document.getElementById('closeModalBtn')?.addEventListener('click', () => {
  document.getElementById('logModal').style.display = 'none';
});

async function viewLogs(sessionId) {
    const box = document.getElementById('logContent');
    document.getElementById('logModal').style.display = 'block';
    box.textContent = 'Loading...';

    const res = await fetch(`api/get_details.php?session_id=${sessionId}`);
    if (!res.ok) { box.textContent = 'Could not load logs.'; return; }
    const logs = await res.json();

    if (!logs.length) { box.textContent = 'No suspicious events recorded.'; return; }

    const ul = document.createElement('ul');
    logs.forEach(log => {
        const li = document.createElement('li');
        const strong = document.createElement('strong');
        strong.textContent = `[${log.created_at}] ${log.event_type}`; // safe: textContent, not innerHTML
        li.append(strong, `: ${log.details}` + (log.duration_seconds > 0 ? ` (${log.duration_seconds}s)` : ''));
        ul.appendChild(li);
    });
    box.replaceChildren(ul);
}