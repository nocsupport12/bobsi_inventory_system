<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Inventory Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-card {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .low-stock-warning {
            border: 2px solid #ffc107; /* Yellow */
        }
        .out-of-stock-warning {
            border: 2px solid #dc3545; /* Red */
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?> <div class="container mt-5">
        <h1 class="mb-4">Dashboard</h1>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card h-100 dashboard-card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">Low & Out-of-Stock Warnings</h5>
                    </div>
                    <ul id="low-stock-list" class="list-group list-group-flush">
                        </ul>
                </div>
            </div>

            <div class="col-md-4 mb-4">
                <div class="card h-100 dashboard-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">All Categories</h5>
                    </div>
                    <div class="card-body">
                        <ul id="categories-list" class="list-group">
                            </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-8 mb-4">
                <div class="card h-100 dashboard-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Recently Added Items (Last 6 Months)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="recentItemsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <?php include '../../includes/footer.php'; ?> <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // JavaScript to fetch and render dashboard data
        document.addEventListener('DOMContentLoaded', function() {
            fetch('../../actions/dashboard_data.php') // Adjust the path as necessary
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        renderCategoriesList(data.data.categories_list);
                        renderLowStockWarnings(data.data.low_stock_items);
                        renderRecentItemsChart(data.data.recent_items_graph);
                    } else {
                        console.error('API Error:', data.message);
                    }
                })
                .catch(error => console.error('Fetch Error:', error));
        });

        function renderCategoriesList(categories) {
            const listContainer = document.getElementById('categories-list');
            listContainer.innerHTML = ''; // Clear existing content
            categories.forEach(category => {
                const li = document.createElement('li');
                li.className = 'list-group-item d-flex justify-content-between align-items-center';
                li.textContent = category.name;
                const span = document.createElement('span');
                span.className = 'badge bg-secondary rounded-pill';
                span.textContent = category.stock;
                li.appendChild(span);
                listContainer.appendChild(li);
            });
        }

        function renderLowStockWarnings(items) {
            const listContainer = document.getElementById('low-stock-list');
            listContainer.innerHTML = ''; // Clear existing content
            if (items.length === 0) {
                const li = document.createElement('li');
                li.className = 'list-group-item list-group-item-success';
                li.textContent = '✅ All categories have sufficient stock!';
                listContainer.appendChild(li);
                return;
            }

            items.forEach(item => {
                const li = document.createElement('li');
                let warningClass = '';
                if (item.stock == 0) {
                    warningClass = 'list-group-item-danger';
                } else {
                    warningClass = 'list-group-item-warning';
                }
                li.className = `list-group-item d-flex justify-content-between align-items-center ${warningClass}`;
                li.innerHTML = `
                    <span>${item.stock == 0 ? '🔴 Out of Stock' : '🟡 Low Stock'}: ${item.name}</span>
                    <span class="badge ${item.stock == 0 ? 'bg-danger' : 'bg-warning'} text-white rounded-pill">${item.stock}</span>
                `;
                listContainer.appendChild(li);
            });
        }

        function renderRecentItemsChart(data) {
            const ctx = document.getElementById('recentItemsChart').getContext('2d');

            const labels = [];
            const datasets = {};

            data.forEach(item => {
                const monthYear = `${item.purchase_month}/${item.purchase_year}`;
                if (!labels.includes(monthYear)) {
                    labels.push(monthYear);
                }

                if (!datasets[item.category_name]) {
                    datasets[item.category_name] = {
                        label: item.category_name,
                        data: Array(labels.length).fill(0),
                        backgroundColor: getRandomColor(),
                        borderColor: getRandomColor(),
                        borderWidth: 1
                    };
                }
                
                const labelIndex = labels.indexOf(monthYear);
                if (labelIndex !== -1) {
                    datasets[item.category_name].data[labelIndex] = item.item_count;
                }
            });

            // Finalize datasets, ensuring they have the same length as labels
            for (const category in datasets) {
                if (datasets.hasOwnProperty(category)) {
                    datasets[category].data = datasets[category].data.slice(0, labels.length);
                }
            }
            
            new Chart(ctx, {
                type: 'bar', // You can change this to 'line' if you prefer
                data: {
                    labels: labels,
                    datasets: Object.values(datasets)
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Items Added'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Recently Added Items by Category and Month'
                        }
                    }
                }
            });
        }
        
        function getRandomColor() {
            const letters = '0123456789ABCDEF';
            let color = '#';
            for (let i = 0; i < 6; i++) {
                color += letters[Math.floor(Math.random() * 16)];
            }
            return color;
        }
    </script>
</body>
</html>