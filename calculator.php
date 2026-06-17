<?php
// calculator.php
require_once 'includes/header.php';
require_once 'includes/config.php';

$calculationDone = false;
$results = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Transportation
    $transportMethod = $_POST['transport_method'] ?? 'car';
    $dailyDistance = (float)($_POST['daily_distance'] ?? 0);
    $commuteDays = (int)($_POST['commute_days'] ?? 0);
    $flightsYear = (int)($_POST['flights_year'] ?? 0);

    $transportFactors = ['car' => 0.21, 'motorcycle' => 0.10, 'public' => 0.04, 'bike' => 0];
    $factor = $transportFactors[$transportMethod] ?? 0.21;
    $transportDaily = ($factor * $dailyDistance * $commuteDays) / 7;
    $flightDaily = ($flightsYear * 250) / 365;
    $transport_emission = $transportDaily + $flightDaily;

    // 2. Household Energy
    $monthlyUnits = (float)($_POST['electricity_units'] ?? 0);
    $numAcs = (int)($_POST['num_acs'] ?? 0);
    $acHours = (float)($_POST['ac_hours'] ?? 0);
    $ledUsage = $_POST['led_usage'] ?? 'no';
    $solarUsage = $_POST['solar_usage'] ?? 'no';

    $baseElecDaily = ($monthlyUnits * 0.50) / 30;
    if ($ledUsage === 'yes') $baseElecDaily *= 0.9;
    if ($solarUsage === 'yes') $baseElecDaily *= 0.5;
    
    $acEmissionDaily = $numAcs * $acHours * 1.5;
    $electricity_emission = $baseElecDaily + $acEmissionDaily;

    // 3. Food & Diet
    $dietType = $_POST['diet_type'] ?? 'mixed';
    $meatFreq = $_POST['meat_freq'] ?? 'medium';
    $foodWaste = $_POST['food_waste'] ?? 'medium';

    $dietFactors = ['vegan' => 1.5, 'vegetarian' => 2.0, 'mixed' => 3.5, 'meat_heavy' => 5.0];
    $baseFood = $dietFactors[$dietType] ?? 3.5;
    
    // Tweak base food if meat frequency is very high and diet is mixed
    if ($dietType === 'mixed' && $meatFreq === 'high') {
        $baseFood += 0.5;
    } elseif ($dietType === 'mixed' && $meatFreq === 'low') {
        $baseFood -= 0.5;
    }
    
    $wastePenalties = ['high' => 1.0, 'medium' => 0.5, 'low' => 0];
    $food_emission = $baseFood + ($wastePenalties[$foodWaste] ?? 0.5);

    // 4. Consumption Habits (Bundled into Waste for DB schema compatibility)
    $onlinePurchases = (int)($_POST['online_purchases'] ?? 0);
    $fastFashion = $_POST['fast_fashion'] ?? 'medium';

    $onlineDaily = ($onlinePurchases * 1.5) / 30;
    $fashionPenalties = ['high' => 2.0, 'medium' => 1.0, 'low' => 0];
    $consumptionDaily = $onlineDaily + ($fashionPenalties[$fastFashion] ?? 1.0);

    // 5. Waste Management
    $recycling = $_POST['recycling'] ?? 'no';
    $plastic = $_POST['plastic'] ?? 'medium';
    $reusableBags = $_POST['reusable_bags'] ?? 'no';

    $baseWaste = 1.5;
    if ($recycling === 'yes') $baseWaste -= 0.8;
    elseif ($recycling === 'partial') $baseWaste -= 0.4;
    
    if ($reusableBags === 'yes') $baseWaste -= 0.2;
    
    $plasticPenalties = ['high' => 1.0, 'medium' => 0.5, 'low' => 0];
    $baseWaste += ($plasticPenalties[$plastic] ?? 0.5);

    // Total Waste = Base waste + Consumption
    $waste_emission = $baseWaste + $consumptionDaily;

    // Total
    $total_emission = $transport_emission + $electricity_emission + $food_emission + $waste_emission;

    // Save to Database
    try {
        $stmt = $pdo->prepare("INSERT INTO carbon_entries (transport_emission, electricity_emission, food_emission, waste_emission, total_emission) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$transport_emission, $electricity_emission, $food_emission, $waste_emission, $total_emission]);
        
        $calculationDone = true;
        
        $results = [
            'transport' => round($transport_emission, 2),
            'electricity' => round($electricity_emission, 2),
            'food' => round($food_emission, 2),
            'waste' => round($waste_emission, 2),
            'total' => round($total_emission, 2)
        ];
        
        $categories = [
            'Transportation' => $transport_emission,
            'Household Energy' => $electricity_emission,
            'Food & Diet' => $food_emission,
            'Waste & Consumption' => $waste_emission
        ];
        arsort($categories);
        $largestSource = array_key_first($categories);
        $largestValue = $categories[$largestSource];
        
        $results['largest_source'] = $largestSource;
        $results['largest_value'] = round($largestValue, 2);
        $results['largest_percent'] = round(($largestValue / $total_emission) * 100);
        
        // Impact Level
        if ($total_emission <= 10) $impact = "Low Impact";
        elseif ($total_emission <= 20) $impact = "Moderate Impact";
        else $impact = "High Impact";
        $results['impact'] = $impact;
        
        // Sustainability Score (0-100)
        $score = 100 - (($total_emission - 5) / 25) * 100;
        $score = max(0, min(100, round($score)));
        $results['score'] = $score;
        
        // Reduction Goal (10% of total)
        $results['goal'] = round($total_emission * 30 * 0.10, 1); 
        
        // Dynamic Recommendations
        if ($largestSource === 'Transportation') {
            $rec = "Your largest footprint comes from transit. Consider carpooling, switching to public transport, walking for short trips, or working from home a few days a week to drastically reduce your emissions.";
        } elseif ($largestSource === 'Household Energy') {
            $rec = "Your home energy draw is your biggest factor. Reduce AC usage, ensure you are using LED bulbs exclusively, unplug idle devices, and consider investing in energy-efficient appliances.";
        } elseif ($largestSource === 'Food & Diet') {
            $rec = "Dietary choices are your main emission source. Try incorporating more plant-based meals into your week, buy locally sourced foods, and strictly plan meals to eliminate food waste.";
        } else {
            $rec = "Consumption and waste generate the most emissions for you. Focus on recycling properly, reducing online impulse purchases, avoiding fast fashion, and completely eliminating single-use plastics.";
        }
        $results['recommendation'] = $rec;

    } catch (PDOException $e) {
        $error = "Failed to save calculation: " . $e->getMessage();
    }
}
?>

<div class="row mb-4 mt-3">
    <div class="col-12 text-center">
        <h2 class="fw-bold text-primary-green">Carbon Footprint Assessment Tool</h2>
        <p class="text-muted lead">Get a comprehensive, detailed analysis of your environmental impact across all areas of your life.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($calculationDone): ?>
    <!-- RESULTS SECTION -->
    <div class="card shadow-sm border-0 mb-5" style="border-radius: 1rem; background-color: #f8fcf9;">
        <div class="card-body p-5">
            <div class="text-center mb-5">
                <h4 class="fw-bold text-muted text-uppercase mb-3">Your Assessment Results</h4>
                <div class="d-inline-flex flex-column justify-content-center align-items-center bg-primary-green text-white rounded-circle shadow" style="width: 200px; height: 200px; border: 8px solid #EAF7EE;">
                    <h1 class="display-4 fw-bold mb-0"><?= $results['total'] ?></h1>
                    <span class="fs-5">kg CO₂ / day</span>
                </div>
                <div class="mt-4">
                    <?php if($results['impact'] == 'Low Impact'): ?>
                        <span class="badge bg-success rounded-pill px-4 py-2 fs-5 shadow-sm"><i class="fa-solid fa-leaf me-2"></i>Low Impact</span>
                    <?php elseif($results['impact'] == 'Moderate Impact'): ?>
                        <span class="badge bg-warning text-dark rounded-pill px-4 py-2 fs-5 shadow-sm"><i class="fa-solid fa-scale-balanced me-2"></i>Moderate Impact</span>
                    <?php else: ?>
                        <span class="badge bg-danger rounded-pill px-4 py-2 fs-5 shadow-sm"><i class="fa-solid fa-fire me-2"></i>High Impact</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-5">
                <div class="col-lg-6">
                    <h5 class="fw-bold border-bottom pb-2 mb-4"><i class="fa-solid fa-chart-pie text-primary-green me-2"></i>Emission Breakdown</h5>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="resultsPieChart"></canvas>
                    </div>
                </div>
                <div class="col-lg-6 d-flex flex-column justify-content-center">
                    <h5 class="fw-bold border-bottom pb-2 mb-4"><i class="fa-solid fa-bars-progress text-primary-green me-2"></i>Category Impact</h5>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span><i class="fa-solid fa-car text-secondary me-2"></i>Transportation</span>
                            <span><?= $results['transport'] ?> kg</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= ($results['transport'] / $results['total']) * 100 ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span><i class="fa-solid fa-bolt text-warning me-2"></i>Household Energy</span>
                            <span><?= $results['electricity'] ?> kg</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?= ($results['electricity'] / $results['total']) * 100 ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span><i class="fa-solid fa-utensils text-danger me-2"></i>Food & Diet</span>
                            <span><?= $results['food'] ?> kg</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?= ($results['food'] / $results['total']) * 100 ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span><i class="fa-solid fa-trash text-info me-2"></i>Waste & Consumption</span>
                            <span><?= $results['waste'] ?> kg</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-info" role="progressbar" style="width: <?= ($results['waste'] / $results['total']) * 100 ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mt-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 bg-white shadow-sm" style="border-radius: 1rem;">
                        <div class="card-body text-center p-4">
                            <i class="fa-solid fa-medal fa-3x text-warning mb-3"></i>
                            <h6 class="fw-bold text-muted text-uppercase">Sustainability Score</h6>
                            <h2 class="fw-bold mb-0 text-dark"><?= $results['score'] ?><span class="fs-5 text-muted">/100</span></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 bg-white shadow-sm" style="border-radius: 1rem; border-bottom: 5px solid #dc3545 !important;">
                        <div class="card-body text-center p-4">
                            <i class="fa-solid fa-circle-exclamation fa-3x text-danger mb-3"></i>
                            <h6 class="fw-bold text-muted text-uppercase">Largest Source</h6>
                            <h4 class="fw-bold mb-0 text-dark"><?= $results['largest_source'] ?></h4>
                            <p class="text-muted small mb-0">(<?= $results['largest_percent'] ?>% of total)</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 bg-white shadow-sm" style="border-radius: 1rem; border-bottom: 5px solid var(--primary-green) !important;">
                        <div class="card-body text-center p-4">
                            <i class="fa-solid fa-bullseye fa-3x text-primary-green mb-3"></i>
                            <h6 class="fw-bold text-muted text-uppercase">Monthly Reduction Goal</h6>
                            <h2 class="fw-bold mb-0 text-dark"><?= $results['goal'] ?><span class="fs-5 text-muted"> kg CO₂</span></h2>
                        </div>
                    </div>
                </div>
            </div>

            <div class="alert alert-success mt-4 mb-0 border-0 shadow-sm" style="border-radius: 1rem;">
                <h5 class="fw-bold"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Personalized Recommendation</h5>
                <p class="mb-0 fs-6"><?= $results['recommendation'] ?></p>
            </div>
            
            <div class="text-center mt-5">
                <a href="calculator.php" class="btn btn-outline-primary-green rounded-pill px-4 fw-bold me-2"><i class="fa-solid fa-rotate-left me-2"></i>Recalculate</a>
                <a href="activities.php" class="btn btn-primary-green rounded-pill px-4 fw-bold"><i class="fa-solid fa-person-walking me-2"></i>Log Eco-Activity</a>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('resultsPieChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Transportation', 'Household Energy', 'Food & Diet', 'Waste & Consumption'],
                datasets: [{
                    data: [<?= $results['transport'] ?>, <?= $results['electricity'] ?>, <?= $results['food'] ?>, <?= $results['waste'] ?>],
                    backgroundColor: ['#0d6efd', '#ffc107', '#dc3545', '#0dcaf0'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                cutout: '65%'
            }
        });
    });
    </script>
<?php else: ?>

    <!-- CALCULATOR FORM -->
    <div class="card shadow border-0 mb-5" style="border-radius: 1rem;">
        <div class="card-body p-4 p-md-5">
            <form method="POST" action="calculator.php">
                
                <!-- 1. Transportation -->
                <h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-car text-primary me-3"></i>1. Transportation</h4>
                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Primary Transport Method</label>
                        <select class="form-select form-select-lg" name="transport_method" required>
                            <option value="car">Car (Petrol/Diesel)</option>
                            <option value="motorcycle">Motorcycle</option>
                            <option value="public">Public Transport (Bus/Train)</option>
                            <option value="bike">Bicycle / Walking</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Daily Distance Travelled (km)</label>
                        <input type="number" class="form-control form-control-lg" name="daily_distance" min="0" step="0.1" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Commute Days per Week</label>
                        <input type="number" class="form-control form-control-lg" name="commute_days" min="0" max="7" value="5" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Flights per Year</label>
                        <input type="number" class="form-control form-control-lg" name="flights_year" min="0" value="0" required>
                    </div>
                </div>

                <!-- 2. Household Energy -->
                <h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-bolt text-warning me-3"></i>2. Household Energy</h4>
                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Monthly Electricity Units (kWh)</label>
                        <input type="number" class="form-control form-control-lg" name="electricity_units" min="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Number of ACs</label>
                        <input type="number" class="form-control form-control-lg" name="num_acs" min="0" value="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Daily AC Usage (Hours per AC)</label>
                        <input type="number" class="form-control form-control-lg" name="ac_hours" min="0" max="24" value="0" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Use LED Bulbs?</label>
                        <select class="form-select form-select-lg" name="led_usage">
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Use Solar Energy?</label>
                        <select class="form-select form-select-lg" name="solar_usage">
                            <option value="no">No</option>
                            <option value="yes">Yes</option>
                        </select>
                    </div>
                </div>

                <!-- 3. Food & Diet -->
                <h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-utensils text-danger me-3"></i>3. Food & Diet</h4>
                <div class="row g-4 mb-5">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Diet Type</label>
                        <select class="form-select form-select-lg" name="diet_type" required>
                            <option value="vegan">Vegan</option>
                            <option value="vegetarian">Vegetarian</option>
                            <option value="mixed" selected>Mixed (Meat & Plant)</option>
                            <option value="meat_heavy">Meat-Heavy</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Meat Consumption Frequency</label>
                        <select class="form-select form-select-lg" name="meat_freq">
                            <option value="low">Low (1-2 times/week)</option>
                            <option value="medium" selected>Medium (3-5 times/week)</option>
                            <option value="high">High (Daily)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Food Waste Frequency</label>
                        <select class="form-select form-select-lg" name="food_waste">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>

                <!-- 4. Consumption Habits -->
                <h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-bag-shopping text-secondary me-3"></i>4. Consumption Habits</h4>
                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Online Purchases per Month</label>
                        <input type="number" class="form-control form-control-lg" name="online_purchases" min="0" value="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Fast Fashion Purchase Frequency</label>
                        <select class="form-select form-select-lg" name="fast_fashion">
                            <option value="low" selected>Low (Rarely)</option>
                            <option value="medium">Medium (Monthly)</option>
                            <option value="high">High (Weekly)</option>
                        </select>
                    </div>
                </div>

                <!-- 5. Waste Management -->
                <h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-recycle text-info me-3"></i>5. Waste Management</h4>
                <div class="row g-4 mb-5">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Recycling Habits</label>
                        <select class="form-select form-select-lg" name="recycling">
                            <option value="yes">Yes, consistently</option>
                            <option value="partial" selected>Partially</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Plastic Usage Level</label>
                        <select class="form-select form-select-lg" name="plastic">
                            <option value="low">Low (Avoid single-use)</option>
                            <option value="medium" selected>Medium (Some single-use)</option>
                            <option value="high">High (Frequent single-use)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Use Reusable Bags?</label>
                        <select class="form-select form-select-lg" name="reusable_bags">
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                </div>

                <div class="text-center mt-5">
                    <button type="submit" class="btn btn-primary-green btn-lg px-5 py-3 rounded-pill fw-bold shadow-sm" style="font-size: 1.1rem;">
                        <i class="fa-solid fa-calculator me-2"></i>Calculate My Comprehensive Footprint
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
