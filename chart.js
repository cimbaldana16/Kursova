// Стовпчикова діаграма середніх балів. Дані надходять з api/stats.php.
const MAX_GRADE = 12;

async function drawChart(container) {
    try {
        const response = await fetch(container.dataset.url);
        if (!response.ok) {
            throw new Error(response.status);
        }
        const rows = await response.json();
        container.textContent = rows.length ? '' : 'Оцінок поки немає.';

        rows.forEach((row) => {
            const line = document.createElement('div');
            const label = document.createElement('span');
            const track = document.createElement('span');
            const bar = document.createElement('span');
            const value = document.createElement('strong');

            line.className = 'chart-row';
            track.className = 'chart-track';
            bar.className = 'chart-bar';
            label.textContent = row.label;
            bar.style.width = (row.value / MAX_GRADE) * 100 + '%';
            value.textContent = row.value.toFixed(1);

            track.append(bar);
            line.append(label, track, value);
            container.append(line);
        });
    } catch (error) {
        container.textContent = 'Не вдалося завантажити дані.';
    }
}

document.querySelectorAll('.chart').forEach(drawChart);
