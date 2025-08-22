document.addEventListener('DOMContentLoaded', function() {
    const darkModeToggle = document.getElementById('darkModeToggle');
    const body = document.body;

    // Function to apply chart dark mode styles
    function applyChartDarkMode(isDarkMode) {
        if (typeof window.itemAvailabilityChart !== 'undefined' && window.itemAvailabilityChart) {
            const textColor = isDarkMode ? 'white' : '#202124'; // Match Gemini text color for light mode charts
            const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';

            if (window.itemAvailabilityChart.options.scales.x) {
                window.itemAvailabilityChart.options.scales.x.ticks.color = textColor;
                window.itemAvailabilityChart.options.scales.x.grid.color = gridColor;
                if (window.itemAvailabilityChart.options.scales.x.title) window.itemAvailabilityChart.options.scales.x.title.color = textColor;
            }
            if (window.itemAvailabilityChart.options.scales.y) {
                window.itemAvailabilityChart.options.scales.y.ticks.color = textColor;
                window.itemAvailabilityChart.options.scales.y.grid.color = gridColor;
                if (window.itemAvailabilityChart.options.scales.y.title) window.itemAvailabilityChart.options.scales.y.title.color = textColor;
            }
            if (window.itemAvailabilityChart.options.plugins && window.itemAvailabilityChart.options.plugins.legend && window.itemAvailabilityChart.options.plugins.legend.labels) {
                window.itemAvailabilityChart.options.plugins.legend.labels.color = textColor;
            }
            if (window.itemAvailabilityChart.options.plugins && window.itemAvailabilityChart.options.plugins.title) {
                window.itemAvailabilityChart.options.plugins.title.color = textColor;
            }

            window.itemAvailabilityChart.update();
        }
    }

    // Check for saved dark mode preference on load
    if (localStorage.getItem('darkMode') === 'enabled') {
        body.classList.add('dark-mode');
        body.classList.remove('bg-light'); // Ensure bg-light is removed
        body.classList.add('bg-dark');    // Add bg-dark
        darkModeToggle.innerHTML = '<i class="fas fa-sun"></i> Light Mode';
        darkModeToggle.classList.remove('btn-outline-dark');
        darkModeToggle.classList.add('btn-outline-light');
    } else {
        body.classList.remove('dark-mode');
        body.classList.remove('bg-dark'); // Ensure bg-dark is removed
        body.classList.add('bg-light');   // Add bg-light (default)
        darkModeToggle.innerHTML = '<i class="fas fa-moon"></i> Dark Mode';
        darkModeToggle.classList.remove('btn-outline-light');
        darkModeToggle.classList.add('btn-outline-dark');
    }

    darkModeToggle.addEventListener('click', function() {
        if (body.classList.contains('dark-mode')) {
            // Switching to Light Mode
            body.classList.remove('dark-mode');
            body.classList.remove('bg-dark');
            body.classList.add('bg-light');
            localStorage.setItem('darkMode', 'disabled');
            darkModeToggle.innerHTML = '<i class="fas fa-moon"></i> Dark Mode';
            darkModeToggle.classList.remove('btn-outline-light');
            darkModeToggle.classList.add('btn-outline-dark');
            applyChartDarkMode(false); // Update chart to light mode colors
        } else {
            // Switching to Dark Mode
            body.classList.add('dark-mode');
            body.classList.remove('bg-light');
            body.classList.add('bg-dark');
            localStorage.setItem('darkMode', 'enabled');
            darkModeToggle.innerHTML = '<i class="fas fa-sun"></i> Light Mode';
            darkModeToggle.classList.remove('btn-outline-dark');
            darkModeToggle.classList.add('btn-outline-light');
            applyChartDarkMode(true); // Update chart to dark mode colors
        }
    });
});