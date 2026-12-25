// Збереження клітинок журналу без перезавантаження сторінки
const table = document.querySelector('.journal');
const status = document.querySelector('.save-status');
const csrf = document.querySelector('meta[name="csrf"]').content;

function updateAverage(row) {
    const grades = [...row.querySelectorAll('input')].map((input) => Number(input.value)).filter((value) => value > 0);
    const sum = grades.reduce((total, value) => total + value, 0);
    row.querySelector('.average').textContent = grades.length ? (sum / grades.length).toFixed(1) : '';
}

async function saveCell(input) {
    const row = input.closest('tr');
    const body = new URLSearchParams({
        csrf,
        student: row.dataset.student,
        subject: table.dataset.subject,
        date: input.dataset.date,
        value: input.value,
    });

    try {
        const response = await fetch('api/save_grade.php', { method: 'POST', body });
        const result = await response.json();
        status.textContent = result.message;
        status.classList.toggle('error', !response.ok);
        input.classList.toggle('invalid', !response.ok);
        if (response.ok) {
            input.defaultValue = input.value;
            updateAverage(row);
        }
    } catch (error) {
        status.textContent = 'Немає зв\'язку із сервером. Оцінку не збережено.';
        status.classList.add('error');
        input.classList.add('invalid');
    }
}

table.addEventListener('change', (event) => {
    event.target.value = event.target.value.trim().toLowerCase();
    saveCell(event.target);
});

table.querySelectorAll('tbody tr').forEach(updateAverage);
