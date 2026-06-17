<?php
// report.php
require_once 'includes/header.php';
require_once 'includes/config.php';

// Fetch Statistics
$totalEmissions = 0;
$avgEmissions = 0;
$totalSaved = 0;
$numActivities = 0;

try {
    $totalEmissions = $pdo->query("SELECT SUM(total_emission) FROM carbon_entries")->fetchColumn() ?: 0;
    $avgEmissions = $pdo->query("SELECT AVG(total_emission) FROM carbon_entries")->fetchColumn() ?: 0;
    $totalSaved = $pdo->query("SELECT SUM(carbon_saved) FROM activities")->fetchColumn() ?: 0;
    $numActivities = $pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn() ?: 0;
    
    // 1. Monthly Carbon Emissions
    $monthlyEmissions = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%b %Y') as month, SUM(total_emission) as total 
        FROM carbon_entries 
        GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
        ORDER BY created_at ASC LIMIT 12
    ")->fetchAll();

    // 2. Emissions Comparison (Totals of each category)
    $emissionComparison = $pdo->query("
        SELECT SUM(transport_emission) as transport, 
               SUM(electricity_emission) as electricity, 
               SUM(food_emission) as food, 
               SUM(waste_emission) as waste 
        FROM carbon_entries
    ")->fetch();

    // 3. Carbon Saved Over Time
    $carbonSavedMonthly = $pdo->query("
        SELECT DATE_FORMAT(activity_date, '%b %Y') as month, SUM(carbon_saved) as total 
        FROM activities 
        GROUP BY DATE_FORMAT(activity_date, '%Y-%m') 
        ORDER BY activity_date ASC LIMIT 12
    ")->fetchAll();

    // 4. Activity Distribution
    $activityDistribution = $pdo->query("
        SELECT activity_name, COUNT(*) as count 
        FROM activities 
        GROUP BY activity_name
    ")->fetchAll();

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Database Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}

// Prepare data for Chart.js
$monthsEmissions = json_encode(array_column($monthlyEmissions, 'month'));
$totalsEmissions = json_encode(array_column($monthlyEmissions, 'total'));

$comparisonData = json_encode([
    $emissionComparison['transport'] ?? 0,
    $emissionComparison['electricity'] ?? 0,
    $emissionComparison['food'] ?? 0,
    $emissionComparison['waste'] ?? 0
]);

$monthsSaved = json_encode(array_column($carbonSavedMonthly, 'month'));
$totalsSaved = json_encode(array_column($carbonSavedMonthly, 'total'));

$activityNames = json_encode(array_column($activityDistribution, 'activity_name'));
$activityCounts = json_encode(array_column($activityDistribution, 'count'));
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">Reports & Analytics</h2>
        <p class="text-muted">Analyze your carbon footprint and track your sustainability progress over time.</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card h-100" style="border-left-color: #dc3545;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Total Emissions</h6>
                    <h3 class="fw-bold mb-0 text-danger"><?= round($totalEmissions, 2) ?> <small class="fs-6 fw-normal">kg</small></h3>
                </div>
                <div class="stat-icon text-danger">
                    <i class="fa-solid fa-cloud-showers-heavy"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card h-100" style="border-left-color: #fd7e14;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Avg per Entry</h6>
                    <h3 class="fw-bold mb-0" style="color: #fd7e14;"><?= round($avgEmissions, 2) ?> <small class="fs-6 fw-normal">kg</small></h3>
                </div>
                <div class="stat-icon" style="color: #fd7e14;">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card h-100" style="border-left-color: #198754;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Total Carbon Saved</h6>
                    <h3 class="fw-bold mb-0 text-success"><?= round($totalSaved, 2) ?> <small class="fs-6 fw-normal">kg</small></h3>
                </div>
                <div class="stat-icon text-success">
                    <i class="fa-solid fa-leaf"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card h-100" style="border-left-color: #0dcaf0;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Activities Logged</h6>
                    <h3 class="fw-bold mb-0 text-info"><?= $numActivities ?></h3>
                </div>
                <div class="stat-icon text-info">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-5 pb-3">
    <!-- 1. Monthly Carbon Emissions Line Chart -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Monthly Carbon Emissions</h5>
            </div>
            <div class="card-body p-4">
                <div style="height: 250px;">
                    <canvas id="monthlyEmissionsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 2. Emissions Comparison Bar Chart -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Emissions by Category</h5>
            </div>
            <div class="card-body p-4">
                <div style="height: 250px;">
                    <canvas id="emissionComparisonChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Carbon Saved Chart -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Carbon Saved Over Time</h5>
            </div>
            <div class="card-body p-4">
                <div style="height: 250px;">
                    <canvas id="carbonSavedChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Activity Distribution Chart -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Activity Distribution</h5>
            </div>
            <div class="card-body p-4 d-flex justify-content-center">
                <div style="height: 250px; width: 80%;">
                    <canvas id="activityDistributionChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>

<!-- Initialize Chart.js -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // Chart options for aesthetics
    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    font: { family: "'Segoe UI', sans-serif" }
                }
            }
        }
    };

    // 1. Monthly Emissions (Line Chart)
    const ctxMonthly = document.getElementById('monthlyEmissionsChart').getContext('2d');
    new Chart(ctxMonthly, {
        type: 'line',
        data: {
            labels: <?= $monthsEmissions ?>,
            datasets: [{
                label: 'Total Emissions (kg CO₂)',
                data: <?= $totalsEmissions ?>,
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: commonOptions
    });

    // 2. Emission Comparison (Bar Chart)
    const ctxComparison = document.getElementById('emissionComparisonChart').getContext('2d');
    new Chart(ctxComparison, {
        type: 'bar',
        data: {
            labels: ['Transport', 'Electricity', 'Food', 'Waste'],
            datasets: [{
                label: 'Emissions by Category (kg CO₂)',
                data: <?= $comparisonData ?>,
                backgroundColor: [
                    'rgba(13, 202, 240, 0.7)',
                    'rgba(255, 193, 7, 0.7)',
                    'rgba(25, 135, 84, 0.7)',
                    'rgba(111, 66, 193, 0.7)'
                ],
                borderColor: [
                    '#0dcaf0',
                    '#ffc107',
                    '#198754',
                    '#6f42c1'
                ],
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: commonOptions
    });

    // 3. Carbon Saved (Bar/Line Chart)
    const ctxSaved = document.getElementById('carbonSavedChart').getContext('2d');
    new Chart(ctxSaved, {
        type: 'bar',
        data: {
            labels: <?= $monthsSaved ?>,
            datasets: [{
                label: 'Carbon Saved (kg CO₂)',
                data: <?= $totalsSaved ?>,
                backgroundColor: 'rgba(25, 135, 84, 0.8)',
                borderRadius: 5
            }]
        },
        options: commonOptions
    });

    // 4. Activity Distribution (Doughnut Chart)
    const ctxActivity = document.getElementById('activityDistributionChart').getContext('2d');
    new Chart(ctxActivity, {
        type: 'doughnut',
        data: {
            labels: <?= $activityNames ?>,
            datasets: [{
                data: <?= $activityCounts ?>,
                backgroundColor: [
                    '#198754', '#20c997', '#0dcaf0', 
                    '#ffc107', '#fd7e14', '#0d6efd'
                ],
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        font: { family: "'Segoe UI', sans-serif" },
                        boxWidth: 12
                    }
                }
            },
            cutout: '65%'
        }
    });

});
</script>
