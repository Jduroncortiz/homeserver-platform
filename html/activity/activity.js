const state = {
  filter: 'all',
  events: [],
};

const iconByType = {
  ALARM: '⚠️',
  GREENHOUSE: '🌿',
  PRINTER: '🖨️',
  WOL: '🖧',
  NOTIFICATION: '✉️',
  SYSTEM: '⚙️',
  TADO: '🌡️',
};

function $(id) {
  return document.getElementById(id);
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function parseServerDate(value) {
  if (!value) return null;
  const raw = String(value).trim();
  const hasTimezone = /(?:Z|[+-]\d{2}:?\d{2})$/i.test(raw);
  const isoLike = raw.replace(' ', 'T');
  const normalized = hasTimezone ? isoLike : `${isoLike}Z`;
  const date = new Date(normalized);
  return Number.isNaN(date.getTime()) ? null : date;
}

function formatEventTime(value) {
  const date = parseServerDate(value);
  if (!date) return value || '-';
  return date.toLocaleString([], {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function eventDatetime(value) {
  const date = parseServerDate(value);
  return date ? date.toISOString() : String(value || '');
}

function eventIcon(type) {
  return iconByType[type] || '•';
}

function eventClasses(event) {
  const classes = ['activity-event'];
  if (event.event_type === 'ALARM') classes.push('is-alarm');
  if (Number(event.active) === 1) classes.push('is-open');
  if (event.event_type === 'NOTIFICATION') classes.push('is-notification');
  return classes.join(' ');
}

function visibleEvents() {
  if (state.filter === 'all') return state.events;
  return state.events.filter((event) => event.event_type === state.filter || event.device === state.filter.toLowerCase());
}

function renderSummary(events) {
  const openAlarms = state.events.filter((event) => event.event_type === 'ALARM' && Number(event.active) === 1).length;
  $('activityLastEvent').textContent = state.events[0] ? formatEventTime(state.events[0].created_at) : 'No events yet';
  $('activityOpenAlarms').textContent = String(openAlarms);
  $('activityEventCount').textContent = String(events.length);
}

function renderTimeline() {
  const timeline = $('activityTimeline');
  const status = $('activityStatus');
  const events = visibleEvents();

  renderSummary(events);
  timeline.innerHTML = '';

  if (!events.length) {
    status.textContent = state.events.length ? 'No events match this filter.' : 'No activity recorded yet.';
    return;
  }

  status.textContent = '';
  timeline.innerHTML = events.map((event) => {
    const message = event.message || `${event.event_type} event`;
    const device = event.device || 'system';
    const isAlarm = event.event_type === 'ALARM';
    const activeLabel = Number(event.active) === 1 ? 'Open' : 'Resolved';
    const ackLabel = isAlarm
      ? (event.acknowledged_at ? `Acknowledged ${formatEventTime(event.acknowledged_at)}` : activeLabel)
      : 'Recorded';
    const payloadMessage = event.payload?.error || event.payload?.details || '';
    const payloadHtml = payloadMessage && payloadMessage !== message
      ? `<span class="activity-event-detail">${escapeHtml(payloadMessage)}</span>`
      : '';

    return `
      <li class="${eventClasses(event)}">
        <span class="activity-event-icon" aria-hidden="true">${eventIcon(event.event_type)}</span>
        <div class="activity-event-main">
          <span class="activity-event-badge">${escapeHtml(event.event_type)}</span>
          <span class="activity-event-title">${escapeHtml(message)}</span>
          ${payloadHtml}
          <span class="activity-event-meta">
            <span>${escapeHtml(device)}</span>
            <span>•</span>
            <span>${escapeHtml(ackLabel)}</span>
          </span>
        </div>
        <time class="activity-event-time" datetime="${escapeHtml(eventDatetime(event.created_at))}">${escapeHtml(formatEventTime(event.created_at))}</time>
      </li>
    `;
  }).join('');
}

async function loadActivity() {
  const status = $('activityStatus');
  const limit = $('activityLimit').value || '50';
  status.textContent = 'Loading activity…';

  try {
    const response = await fetch(`/php/activity/list.php?limit=${encodeURIComponent(limit)}`, { cache: 'no-store' });
    const data = await response.json();
    if (!response.ok || !data.ok) {
      throw new Error(data.error || `HTTP ${response.status}`);
    }
    state.events = data.events || [];
    renderTimeline();
  } catch (error) {
    console.error('[Activity] Failed to load events:', error);
    state.events = [];
    renderSummary([]);
    status.textContent = `Unable to load activity: ${error.message || error}`;
    $('activityTimeline').innerHTML = '';
  }
}

function initFilters() {
  document.querySelectorAll('.activity-filter').forEach((button) => {
    button.addEventListener('click', () => {
      state.filter = button.dataset.filter || 'all';
      document.querySelectorAll('.activity-filter').forEach((item) => item.classList.remove('is-active'));
      button.classList.add('is-active');
      renderTimeline();
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initFilters();
  $('activityRefresh').addEventListener('click', loadActivity);
  $('activityLimit').addEventListener('change', loadActivity);
  loadActivity();
});
