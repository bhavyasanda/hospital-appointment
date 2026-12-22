// Booking page logic: dependent dropdowns + slot loading + validation
(function () {
  const form = document.getElementById('bookingForm');
  if (!form) return;

  const deptSelect = document.getElementById('departmentSelect');
  const doctorSelect = document.getElementById('doctorSelect');
  const dateInput = document.getElementById('dateInput');
  const slotsContainer = document.getElementById('slotsContainer');
  const timeInput = document.getElementById('timeInput');
  const doctorNote = document.getElementById('doctorNote');
  const formMessage = document.getElementById('formMessage');
  const submitBtn = document.getElementById('submitBtn');

  // set min date to today
  const today = new Date();
  const pad = (n) => String(n).padStart(2, '0');
  const todayStr = today.getFullYear() + '-' + pad(today.getMonth() + 1) + '-' + pad(today.getDate());
  if (dateInput) dateInput.min = todayStr;

  function showMessage(msg, type) {
    formMessage.textContent = msg;
    formMessage.className = 'form-message show ' + (type || 'error');
    formMessage.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
  function clearMessage() { formMessage.textContent = ''; formMessage.className = 'form-message'; }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
  }

  function resetSlots(message) {
    timeInput.value = '';
    slotsContainer.innerHTML = '<p class="slots-hint">' + escapeHtml(message || 'Select a doctor and date to see available times.') + '</p>';
  }

  function setDoctorNote(doctor) {
    if (!doctor) { doctorNote.className = 'doctor-note'; doctorNote.innerHTML = ''; return; }
    const days = (doctor.available_days || []).join(', ');
    const time = doctor.start_time && doctor.end_time
      ? (formatTime(doctor.start_time) + ' - ' + formatTime(doctor.end_time))
      : 'See schedule';
    doctorNote.className = 'doctor-note show';
    doctorNote.innerHTML = '<strong>' + escapeHtml(doctor.name) + '</strong> &middot; ' + escapeHtml(doctor.specialization) +
      '<br><span>Available: ' + escapeHtml(days || 'Not scheduled') + ' &nbsp;|&nbsp; Hours: ' + escapeHtml(time) + '</span>';
  }

  function formatTime(t) {
    if (!t) return '';
    const parts = t.split(':');
    let h = parseInt(parts[0], 10);
    const m = parts[1] || '00';
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12; if (h === 0) h = 12;
    return h + ':' + m + ' ' + ampm;
  }

  async function loadDoctors() {
    const deptId = deptSelect ? deptSelect.value : '';
    const preselected = doctorSelect.dataset.selected || '';
    doctorSelect.innerHTML = '<option value="">Loading doctors...</option>';
    doctorSelect.disabled = true;
    try {
      const url = '/actions/get_doctors.php' + (deptId ? ('?department_id=' + encodeURIComponent(deptId)) : '');
      const res = await fetch(url);
      const data = await res.json();
      doctorSelect.innerHTML = '<option value="">Select a doctor</option>';
      (data.doctors || []).forEach(function (d) {
        const opt = document.createElement('option');
        opt.value = d.id;
        opt.textContent = d.name + ' — ' + d.specialization;
        opt.dataset.days = JSON.stringify(d.available_days || []);
        opt.dataset.start = d.start_time || '';
        opt.dataset.end = d.end_time || '';
        opt.dataset.name = d.name;
        opt.dataset.spec = d.specialization;
        if (String(d.id) === String(preselected)) opt.selected = true;
        doctorSelect.appendChild(opt);
      });
      if ((data.doctors || []).length === 0) {
        doctorSelect.innerHTML = '<option value="">No doctors available for this department</option>';
      }
    } catch (err) {
      doctorSelect.innerHTML = '<option value="">Unable to load doctors</option>';
    }
    doctorSelect.disabled = false;
    // trigger change if preselected
    if (doctorSelect.value) {
      doctorSelect.dispatchEvent(new Event('change'));
    } else {
      setDoctorNote(null);
      resetSlots();
    }
  }

  async function loadSlots() {
    const doctorId = doctorSelect.value;
    const date = dateInput.value;
    timeInput.value = '';
    if (!doctorId || !date) { resetSlots('Select a doctor and date to see available times.'); return; }
    if (date < todayStr) { resetSlots('Please choose a date from today onward.'); return; }
    slotsContainer.innerHTML = '<p class="slots-hint">Loading available slots...</p>';
    try {
      const url = '/actions/get_slots.php?doctor_id=' + encodeURIComponent(doctorId) + '&date=' + encodeURIComponent(date);
      const res = await fetch(url);
      const data = await res.json();
      if (data.error) { resetSlots(data.error); return; }
      const slots = data.slots || [];
      if (slots.length === 0) {
        resetSlots(data.message || 'No slots available for this date. Please choose another day.');
        return;
      }
      const grid = document.createElement('div');
      grid.className = 'slots-grid';
      slots.forEach(function (s) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn';
        btn.textContent = formatTime(s.time);
        btn.dataset.time = s.time;
        if (!s.available) {
          btn.disabled = true;
          btn.title = 'This slot is already booked';
        } else {
          btn.addEventListener('click', function () {
            grid.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            timeInput.value = s.time;
            clearMessage();
          });
        }
        grid.appendChild(btn);
      });
      slotsContainer.innerHTML = '';
      slotsContainer.appendChild(grid);

      const legend = document.createElement('div');
      legend.className = 'slot-legend';
      legend.innerHTML = '<span><i class="leg"></i>Available</span><span><i class="leg sel"></i>Selected</span><span><i class="leg off"></i>Booked</span>';
      slotsContainer.appendChild(legend);

      if (!slots.some(s => s.available)) {
        const note = document.createElement('p');
        note.className = 'slots-hint';
        note.style.marginTop = '10px';
        note.textContent = 'All slots are booked for this date. Please try another day.';
        slotsContainer.appendChild(note);
      }
    } catch (err) {
      resetSlots('Could not load slots. Please try again.');
    }
  }

  if (deptSelect) {
    deptSelect.addEventListener('change', function () {
      doctorSelect.dataset.selected = '';
      loadDoctors();
    });
  }

  doctorSelect.addEventListener('change', function () {
    const opt = doctorSelect.options[doctorSelect.selectedIndex];
    if (opt && opt.value) {
      let days = [];
      try { days = JSON.parse(opt.dataset.days || '[]'); } catch (e) {}
      setDoctorNote({ name: opt.dataset.name, specialization: opt.dataset.spec, available_days: days, start_time: opt.dataset.start, end_time: opt.dataset.end });
    } else {
      setDoctorNote(null);
    }
    loadSlots();
  });

  dateInput.addEventListener('change', loadSlots);

  form.addEventListener('submit', function (e) {
    clearMessage();
    const name = document.getElementById('patientName') ? document.getElementById('patientName').value.trim() : 'ok';
    const phone = document.getElementById('patientPhone') ? document.getElementById('patientPhone').value.trim() : 'ok';
    const email = document.getElementById('patientEmail') ? document.getElementById('patientEmail').value.trim() : '';
    if (!doctorSelect.value) { e.preventDefault(); showMessage('Please select a doctor.'); doctorSelect.focus(); return; }
    if (!dateInput.value) { e.preventDefault(); showMessage('Please select an appointment date.'); dateInput.focus(); return; }
    if (dateInput.value < todayStr) { e.preventDefault(); showMessage('Appointment date cannot be in the past.'); return; }
    if (!timeInput.value) { e.preventDefault(); showMessage('Please select an available time slot.'); return; }
    if (document.getElementById('patientName') && name.length < 2) { e.preventDefault(); showMessage('Please enter your full name.'); return; }
    if (document.getElementById('patientPhone') && phone.replace(/\D/g, '').length < 7) { e.preventDefault(); showMessage('Please enter a valid phone number.'); return; }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { e.preventDefault(); showMessage('Please enter a valid email address.'); return; }
    if (submitBtn) { submitBtn.disabled = true; submitBtn.querySelector('.btn-label').textContent = 'Booking...'; }
  });

  // Initial load
  loadDoctors();
  // If date already set (from query), load slots
  if (doctorSelect.value && dateInput.value) loadSlots();
})();
