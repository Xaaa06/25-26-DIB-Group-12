// ===== Flash Message Auto-hide =====
document.addEventListener('DOMContentLoaded', function() {
    const flashContainer = document.querySelector('.flash-container');
    if (flashContainer) {
        setTimeout(() => {
            flashContainer.classList.add('fade-out');
            setTimeout(() => {
                flashContainer.style.display = 'none';
            }, 300);
        }, 5000);

        const closeBtn = flashContainer.querySelector('.flash-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                flashContainer.classList.add('fade-out');
                setTimeout(() => {
                    flashContainer.style.display = 'none';
                }, 300);
            });
        }
    }
});

// ===== Analytics Dashboard Chart (admin_dashboard.php) =====
function initDashboardChart(labels, data) {
    const chartCanvas = document.getElementById('scoreDistributionChart');
    if (!chartCanvas) return;
    
    const ctx = chartCanvas.getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Number of Students',
                data: data,
                backgroundColor: [
                    'rgba(0, 66, 133, 0.7)',
                    'rgba(0, 66, 133, 0.6)',
                    'rgba(0, 66, 133, 0.5)',
                    'rgba(0, 66, 133, 0.4)',
                    'rgba(0, 66, 133, 0.3)',
                    'rgba(0, 66, 133, 0.5)'
                ],
                borderColor: '#004285',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    title: {
                        display: true,
                        text: 'Number of Students',
                        font: {
                            size: 12
                        }
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Score Range (%)',
                        font: {
                            size: 12
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' student(s)';
                        }
                    }
                }
            }
        }
    });
}
