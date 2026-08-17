<?php
// dashboard_charts.php - Chart visualizations for the dashboard
// Uses Chart.js library for rendering charts

// Use the global $conn from the parent file
global $conn;

// Get data for charts from database
// 1. Stock status distribution
$stock_status_query = "SELECT 
    SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock,
    SUM(CASE WHEN quantity > 0 AND quantity <= 5 THEN 1 ELSE 0 END) as low_stock,
    SUM(CASE WHEN quantity > 5 THEN 1 ELSE 0 END) as in_stock
    FROM products";
$stock_status_result = mysqli_query($conn, $stock_status_query);
$stock_status = mysqli_fetch_assoc($stock_status_result);

// 2. Category distribution
$category_query = "SELECT c.category_name, COUNT(p.product_id) as product_count 
                   FROM categories c 
                   LEFT JOIN products p ON c.category_id = p.category_id 
                   GROUP BY c.category_id 
                   ORDER BY product_count DESC 
                   LIMIT 8";
$category_result = mysqli_query($conn, $category_query);

// 3. Stock movement (last 7 days)
$movement_query = "SELECT 
    DATE(date_added) as date,
    SUM(CASE WHEN type = 'IN' THEN quantity ELSE 0 END) as stock_in,
    SUM(CASE WHEN type = 'OUT' THEN quantity ELSE 0 END) as stock_out
    FROM stock 
    WHERE date_added >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(date_added)
    ORDER BY date ASC";
$movement_result = mysqli_query($conn, $movement_query);

// Prepare data for charts
$categories = [];
$category_counts = [];
while($row = mysqli_fetch_assoc($category_result)) {
    $categories[] = $row['category_name'];
    $category_counts[] = $row['product_count'];
}

$dates = [];
$stock_in_data = [];
$stock_out_data = [];
while($row = mysqli_fetch_assoc($movement_result)) {
    $dates[] = date('M d', strtotime($row['date']));
    $stock_in_data[] = $row['stock_in'] ?? 0;
    $stock_out_data[] = $row['stock_out'] ?? 0;
}
?>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="charts-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; margin: 30px 0;">
    
    <!-- Chart 1: Stock Status Pie Chart -->
    <div class="chart-card" style="background: #141b26; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35);">
        <h4 style="color: #e2e8f0; margin-bottom: 15px;">Stock Status Distribution</h4>
        <canvas id="stockStatusChart"></canvas>
    </div>

    <!-- Chart 2: Category Distribution Bar Chart -->
    <div class="chart-card" style="background: #141b26; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35);">
        <h4 style="color: #e2e8f0; margin-bottom: 15px;">Products by Category</h4>
        <canvas id="categoryChart"></canvas>
    </div>

    <!-- Chart 3: Stock Movement Line Chart -->
    <div class="chart-card" style="background: #141b26; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35); grid-column: 1 / -1;">
        <h4 style="color: #e2e8f0; margin-bottom: 15px;">Stock Movement (Last 7 Days)</h4>
        <canvas id="movementChart" style="height: 250px;"></canvas>
    </div>

</div>

<script>
// Wait for DOM to load
document.addEventListener('DOMContentLoaded', function() {
    
    // Chart 1: Stock Status Pie Chart
    const stockCtx = document.getElementById('stockStatusChart');
    if(stockCtx) {
        new Chart(stockCtx, {
            type: 'doughnut',
            data: {
                labels: ['In Stock', 'Low Stock', 'Out of Stock'],
                datasets: [{
                    data: [
                        <?php echo isset($stock_status['in_stock']) ? (int)$stock_status['in_stock'] : 0; ?>,
                        <?php echo isset($stock_status['low_stock']) ? (int)$stock_status['low_stock'] : 0; ?>,
                        <?php echo isset($stock_status['out_of_stock']) ? (int)$stock_status['out_of_stock'] : 0; ?>
                    ],
                    backgroundColor: [
                        '#10b981', // Green - In Stock
                        '#f59e0b', // Orange - Low Stock
                        '#ef4444'  // Red - Out of Stock
                    ],
                    borderWidth: 2,
                    borderColor: '#0a0e14'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            font: { size: 12 }
                        }
                    }
                }
            }
        });
    }

    // Chart 2: Category Distribution Bar Chart
    const categoryCtx = document.getElementById('categoryChart');
    if(categoryCtx) {
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($categories); ?>,
                datasets: [{
                    label: 'Products',
                    data: <?php echo json_encode($category_counts); ?>,
                    backgroundColor: [
                        '#2dd4bf', '#0f766e', '#14b8a6', '#0d9488',
                        '#2dd4bf', '#5eead4', '#f72585', '#f8961e'
                    ],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }

    // Chart 3: Stock Movement Line Chart
    const movementCtx = document.getElementById('movementChart');
    if(movementCtx) {
        new Chart(movementCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dates); ?>,
                datasets: [
                    {
                        label: 'Stock In',
                        data: <?php echo json_encode($stock_in_data); ?>,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 4
                    },
                    {
                        label: 'Stock Out',
                        data: <?php echo json_encode($stock_out_data); ?>,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            padding: 20,
                            font: { size: 12 }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }
});
</script>

<style>
.chart-card {
    transition: transform 0.3s ease;
}
.chart-card:hover {
    transform: translateY(-3px);
}
.chart-card {
    overflow: hidden;
    max-height: 350px;
}

.chart-card canvas {
    max-height: 250px !important;
    max-width: 100% !important;
}

/* For the line chart which is bigger */
.chart-card:last-child canvas {
    max-height: 300px !important;
}
</style>