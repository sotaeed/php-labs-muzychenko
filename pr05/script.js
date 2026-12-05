'use strict';

const searchInput = document.getElementById('search');
const resultsBody = document.getElementById('results');
const totalEl = document.getElementById('total');
const messageEl = document.getElementById('message');
const form = document.getElementById('add-form');

let workouts = [];
let currentQuery = '';
let listController = null;

function showMessage(text, isError = true) {
    messageEl.textContent = text;
    messageEl.className = 'message ' + (isError ? 'message-error' : 'message-ok');
    messageEl.hidden = false;
}

function hideMessage() {
    messageEl.hidden = true;
}

function sortWorkouts() {
    workouts.sort((a, b) =>
        b.workout_date.localeCompare(a.workout_date) || b.id - a.id
    );
}

function render() {
    resultsBody.replaceChildren();

    if (workouts.length === 0) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 5;
        td.textContent = 'Тренувань не знайдено.';
        tr.appendChild(td);
        resultsBody.appendChild(tr);
    }

    for (const w of workouts) {
        const tr = document.createElement('tr');
        for (const value of [w.id, w.type, w.duration_min, w.calories_burned, w.workout_date]) {
            const td = document.createElement('td');
            td.textContent = value;
            tr.appendChild(td);
        }
        resultsBody.appendChild(tr);
    }

    const total = workouts.reduce((sum, w) => sum + w.calories_burned, 0);
    totalEl.textContent = total;
}

async function loadList(query = '') {
    currentQuery = query;

    if (listController) {
        listController.abort();
    }
    listController = new AbortController();

    try {
        const response = await fetch('api_list.php?q=' + encodeURIComponent(query), {
            signal: listController.signal,
        });
        if (!response.ok) {
            throw new Error('Сервер повернув помилку ' + response.status);
        }
        workouts = await response.json();
        hideMessage();
        render();
    } catch (err) {
        if (err.name === 'AbortError') {
            return;
        }
        showMessage('Не вдалося завантажити список: ' + err.message);
    }
}

let searchTimer = null;
searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadList(searchInput.value.trim()), 250);
});

function clearFormErrors() {
    form.querySelectorAll('[data-error-for]').forEach(el => { el.textContent = ''; });
}

function showFormErrors(errors) {
    for (const [field, text] of Object.entries(errors)) {
        const el = form.querySelector('[data-error-for="' + field + '"]');
        if (el) {
            el.textContent = text;
        }
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault(); 
    clearFormErrors();
    hideMessage();

    const payload = {
        type: form.type.value.trim(),
        duration_min: form.duration_min.value.trim(),
        calories_burned: form.calories_burned.value.trim(),
        workout_date: form.workout_date.value,
    };

    try {
        const response = await fetch('api_add.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });

        if (response.status === 422) {
            const data = await response.json();
            showFormErrors(data.errors || {});
            return;
        }
        if (!response.ok) {
            throw new Error('Сервер повернув помилку ' + response.status);
        }

        const created = await response.json(); 

        if (currentQuery === '' || created.type.toLowerCase().includes(currentQuery.toLowerCase())) {
            workouts.push(created);
            sortWorkouts();
            render(); 
        }

        form.reset();
        setToday();
        showMessage('Тренування додано.', false);
    } catch (err) {
        showMessage('Не вдалося додати тренування: ' + err.message);
    }
});


function setToday() {
    const now = new Date();
    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
    const today = local.toISOString().slice(0, 10);
    form.workout_date.value = today;
    form.workout_date.max = today;
}

setToday();
loadList();
