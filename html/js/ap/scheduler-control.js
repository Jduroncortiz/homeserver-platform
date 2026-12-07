document.addEventListener('DOMContentLoaded', () => {
  fetchScheduleList();

  const showFormBtn = document.getElementById('showAddFormBtn');
  const form = document.getElementById('scheduleForm');
  const submitBtn = document.getElementById('submitScheduleBtn');
  const cancelBtn = document.getElementById('cancelScheduleBtn');

  showFormBtn?.addEventListener('click', () => form.classList.remove('hidden'));
  cancelBtn?.addEventListener('click', () => form.classList.add('hidden'));

  submitBtn?.addEventListener('click', () => {
    const action = document.getElementById('scheduleAction').value;
    const setpoint = document.getElementById('scheduleSetpoint').value;
    const fan = document.getElementById('scheduleFan').value;
    const time = document.getElementById('scheduleTime').value;

    if (!action || !time  || !setpoint) return alert("Fill required fields.");

    fetch('/php/ap/add_airco_schedule.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, setpoint, fan_speed: fan, starting_time: time })
    })
    .then(res => res.json())
    .then(() => {
      form.classList.add('hidden');
      fetchScheduleList();
    })
    .catch(err => console.error('Failed to add schedule:', err));
  });
});

function fetchScheduleList() {
  fetch('/php/ap/get_airco_schedule.php')
    .then(res => res.json())
    .then(data => {
      const ul = document.getElementById('scheduleList');
      ul.innerHTML = '';

      data.forEach(row => {
        const li = document.createElement('li');
        li.textContent = `${row.action} • ${row.setpoint ?? '--'}°C • ${row.fan_speed ?? '--'} • ${row.starting_time}`;

        const delBtn = document.createElement('button');
        delBtn.textContent = 'Delete';
        delBtn.onclick = () => {
		if (!confirm('Delete this schedule?')) return;
          fetch('/php/ap/delete_airco_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: row.id })
          })
          .then(() => fetchScheduleList());
        };

        li.appendChild(delBtn);
        ul.appendChild(li);
      });
    });
}
