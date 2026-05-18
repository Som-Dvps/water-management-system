(function () {
  const html = document.documentElement;
  const savedTheme = localStorage.getItem('theme') || 'light';
  html.setAttribute('data-bs-theme', savedTheme);

  document.getElementById('themeToggle')?.addEventListener('click', () => {
    const next = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-bs-theme', next);
    localStorage.setItem('theme', next);
  });

  document.querySelector('.sidebar-toggle')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('open');
  });

  document.querySelectorAll('[data-confirm]').forEach((button) => {
    button.addEventListener('click', (event) => {
      if (!confirm(button.dataset.confirm || 'Continue?')) event.preventDefault();
    });
  });

  const search = document.getElementById('globalSearch');
  const results = document.getElementById('searchResults');
  let timer = null;
  search?.addEventListener('input', () => {
    clearTimeout(timer);
    const q = search.value.trim();
    if (q.length < 2) {
      results.style.display = 'none';
      results.innerHTML = '';
      return;
    }
    timer = setTimeout(async () => {
      const response = await fetch(`${search.closest('form').action}?q=${encodeURIComponent(q)}`);
      results.innerHTML = await response.text();
      results.style.display = 'block';
    }, 250);
  });

  document.addEventListener('click', (event) => {
    if (results && !event.target.closest('.global-search')) results.style.display = 'none';
  });
})();

function printPage() {
  window.print();
}

window.addEventListener('load', () => {
  if (!window.Chart || !window.chartData) return;
  const incomeCanvas = document.getElementById('incomeChart');
  if (incomeCanvas) {
    new Chart(incomeCanvas, {
      type: 'bar',
      data: {
        labels: window.chartData.incomeLabels,
        datasets: [{ label: 'Income', data: window.chartData.incomeValues, backgroundColor: '#0f766e', borderRadius: 6 }]
      },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
  }
  const usageCanvas = document.getElementById('usageChart');
  if (usageCanvas) {
    new Chart(usageCanvas, {
      type: 'doughnut',
      data: {
        labels: window.chartData.usageLabels,
        datasets: [{ data: window.chartData.usageValues, backgroundColor: ['#0f766e', '#2563eb', '#f59e0b', '#dc2626'] }]
      },
      options: { responsive: true, maintainAspectRatio: false }
    });
  }
});
