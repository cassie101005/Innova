/**
 * InnovaPOS - Dashboard Charts
 * Gráficas del dashboard con Chart.js
 */

(function initDashboardCharts() {
    if (typeof Chart === 'undefined' || !window.dashboardData) return;

    var data = window.dashboardData;

    // Color scheme aware
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    var textColor = isDark ? '#94a3b8' : '#6b7280';

    Chart.defaults.color = textColor;
    Chart.defaults.font.family = "'Inter', sans-serif";

    // ============================================
    // Sales Chart (Line)
    // ============================================
    var ventasCanvas = document.getElementById('chart-ventas');
    if (ventasCanvas && data.ventasPorDia) {
        var labels = data.ventasPorDia.map(function (v) {
            var d = new Date(v.fecha + 'T00:00:00');
            return d.toLocaleDateString('es-MX', { day: 'numeric', month: 'short' });
        });
        var values = data.ventasPorDia.map(function (v) { return parseFloat(v.total); });

        new Chart(ventasCanvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Ventas ($)',
                    data: values,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: isDark ? '#1e293b' : '#fff',
                        titleColor: isDark ? '#f1f5f9' : '#111827',
                        bodyColor: isDark ? '#94a3b8' : '#6b7280',
                        borderColor: isDark ? '#334155' : '#e5e7eb',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) {
                                return '$' + ctx.parsed.y.toLocaleString('es-MX', { minimumFractionDigits: 2 });
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { maxRotation: 45 }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            callback: function (val) { return '$' + val.toLocaleString('es-MX'); }
                        }
                    }
                }
            }
        });
    }

    // ============================================
    // Top Products Chart (Bar)
    // ============================================
    var productosCanvas = document.getElementById('chart-productos');
    if (productosCanvas && data.topProductos) {
        var prodLabels = data.topProductos.map(function (p) {
            return p.nombre.length > 18 ? p.nombre.substr(0, 18) + '…' : p.nombre;
        });
        var prodValues = data.topProductos.map(function (p) { return parseInt(p.total_vendido); });

        var barColors = ['#6366f1', '#8b5cf6', '#a855f7', '#d946ef', '#ec4899',
            '#f43f5e', '#f97316', '#eab308', '#22c55e', '#06b6d4'];

        new Chart(productosCanvas, {
            type: 'bar',
            data: {
                labels: prodLabels,
                datasets: [{
                    label: 'Unidades Vendidas',
                    data: prodValues,
                    backgroundColor: barColors.slice(0, prodValues.length),
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: isDark ? '#1e293b' : '#fff',
                        titleColor: isDark ? '#f1f5f9' : '#111827',
                        bodyColor: isDark ? '#94a3b8' : '#6b7280',
                        borderColor: isDark ? '#334155' : '#e5e7eb',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { stepSize: 1 }
                    },
                    y: {
                        grid: { display: false }
                    }
                }
            }
        });
    }
})();
