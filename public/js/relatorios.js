/* Gráficos da página de relatórios (Chart.js 4). */
document.addEventListener('DOMContentLoaded', async () => {
    const dataNode = document.getElementById('reportChartData');
    const canvas = document.getElementById('reportChart');
    const message = document.getElementById('chartMessage');
    if (!dataNode || !canvas) return;

    const warn = (texto) => {
        if (message) {
            message.textContent = texto;
            message.hidden = false;
        }
        canvas.parentElement.hidden = true;
    };

    let data;
    try {
        data = JSON.parse(dataNode.textContent);
    } catch (error) {
        console.error('Dados inválidos do gráfico:', error);
        warn('Não foi possível interpretar os dados deste gráfico.');
        return;
    }

    if (typeof Chart === 'undefined') {
        // CDN alternativo; evita perder o gráfico caso apenas o primeiro endereço falhe.
        try {
            await new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/chart.js@4.4.7/dist/chart.umd.js';
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });
        } catch (error) {
            console.error('Falha ao carregar Chart.js nos provedores disponíveis.', error);
        }
        if (typeof Chart === 'undefined') {
            warn('Não foi possível carregar a biblioteca de gráficos. Confira a conexão com a internet.');
            return;
        }
    }

    if (!data || !['bar', 'line', 'doughnut'].includes(data.type) ||
        !Array.isArray(data.labels) || !Array.isArray(data.datasets)) {
        warn('Os dados retornados para o gráfico são inválidos.');
        return;
    }

    const config = {
        type: data.type,
        data: { labels: data.labels, datasets: data.datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: data.type === 'doughnut' },
                tooltip: { enabled: true }
            }
        }
    };

    if (data.type !== 'doughnut') {
        const values = data.datasets.flatMap(dataset => dataset.data || [])
            .map(value => Number(value))
            .filter(Number.isFinite);
        const integerValues = values.length > 0 && values.every(Number.isInteger);
        config.options.scales = {
            y: {
                beginAtZero: true,
                ticks: integerValues ? { precision: 0 } : {}
            },
            x: { grid: { display: false } }
        };
    }

    try {
        new Chart(canvas, config);
    } catch (error) {
        console.error('Erro ao desenhar gráfico:', error);
        warn('O gráfico não pôde ser exibido. Abra F12 > Console para ver o erro.');
    }
});
