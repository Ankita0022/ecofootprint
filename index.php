<?php
// index.php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Fetch global dashboard data
$totalFootprint = getTotalCarbonFootprint($pdo) ?? 0;
$latestCalculation = getLatestCarbonCalculation($pdo) ?? 0;
$totalSaved = getTotalCarbonSaved($pdo) ?? 0;
$sustainabilityScore = getSustainabilityScore($pdo) ?? 0;
$activeChallengesCount = getActiveChallengesCount($pdo) ?? 0;
$recentActivities = getRecentActivities($pdo, 5);

// Fetch latest entry for granular breakdown
$stmt = $pdo->query("SELECT * FROM carbon_entries ORDER BY created_at DESC LIMIT 1");
$latestEntry = $stmt->fetch();

$transport = $latestEntry['transport_emission'] ?? 0;
$electricity = $latestEntry['electricity_emission'] ?? 0;
$food = $latestEntry['food_emission'] ?? 0;
$waste = $latestEntry['waste_emission'] ?? 0;
$total = $latestEntry['total_emission'] ?? 0;

// Identify largest contributor
$categories = [
    'Transportation' => $transport,
    'Electricity' => $electricity,
    'Food' => $food,
    'Waste' => $waste
];
arsort($categories);
$largestSource = array_key_first($categories);
$largestValue = $categories[$largestSource];
$largestPercent = $total > 0 ? round(($largestValue / $total) * 100) : 0;

// Determine Carbon Impact Level
if ($total <= 50) { 
    $impactLvl = "Eco Champion 🟢"; 
    $impactDesc = "Excellent sustainability practices."; 
    $impactSug = "Maintain your current habits and inspire others."; 
    $impactBadge = "success";
} elseif ($total <= 100) { 
    $impactLvl = "Good 🟢"; 
    $impactDesc = "Above average eco-friendly habits."; 
    $impactSug = "Look for minor adjustments in your daily routine."; 
    $impactBadge = "success";
} elseif ($total <= 200) { 
    $impactLvl = "Moderate 🟡"; 
    $impactDesc = "Average carbon footprint."; 
    $impactSug = "Start making active changes in your highest emission areas."; 
    $impactBadge = "warning text-dark";
} elseif ($total <= 300) { 
    $impactLvl = "High 🟠"; 
    $impactDesc = "Significant environmental impact."; 
    $impactSug = "Implement immediate reduction strategies."; 
    $impactBadge = "danger";
} else { 
    $impactLvl = "Very High 🔴"; 
    $impactDesc = "Severe environmental footprint."; 
    $impactSug = "Urgent action required across all categories."; 
    $impactBadge = "danger";
}

// Fetch Trend Data for Line Chart
$stmt = $pdo->query("SELECT total_emission, DATE_FORMAT(created_at, '%b %d') as date_label FROM carbon_entries ORDER BY created_at ASC LIMIT 6");
$trends = $stmt->fetchAll();
$trendLabels = json_encode(array_column($trends, 'date_label'));
$trendData = json_encode(array_column($trends, 'total_emission'));

// Random Facts
$facts = [
    "Air travel can produce more emissions than months of daily commuting.",
    "Reducing food waste helps reduce greenhouse gas emissions.",
    "Walking and cycling generate almost zero direct emissions.",
    "LED bulbs use up to 90% less energy than incandescent bulbs."
];
$randomFact = $facts[array_rand($facts)];

// Goals
$targetFootprint = $total > 0 ? round($total * 0.8, 1) : 0; 
$reductionNeeded = $total - $targetFootprint;
?>



<!-- SECTION 1: HERO AWARENESS BANNER -->
<div class="card shadow-sm border-0 mb-4 bg-primary-green text-white" style="border-radius: 1rem; background: linear-gradient(135deg, #198754 0%, #146c43 100%);">
    <div class="card-body p-4 p-md-5">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 class="fw-bold mb-3 display-5">Understand Your Impact. Reduce Your Footprint.</h1>
                <p class="lead mb-4 opacity-75">Track your carbon emissions, discover your biggest impact areas, and take meaningful actions toward a sustainable future.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="calculator.php" class="btn btn-light text-primary-green rounded-pill px-4 py-2 fw-bold shadow-sm"><i class="fa-solid fa-calculator me-2"></i>Calculate Carbon Footprint</a>
                    <a href="insights.php" class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold"><i class="fa-solid fa-lightbulb me-2"></i>View Recommendations</a>
                </div>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0 text-center">
                <div class="bg-white text-dark p-4 rounded-4 shadow-sm d-inline-block w-100">
                    <h6 class="fw-bold text-muted text-uppercase mb-3 tracking-wide">Current Status</h6>
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-3">
                        <span class="fw-bold fs-5 text-secondary">Score:</span>
                        <span class="badge bg-primary-green fs-5 rounded-pill px-3 py-2 shadow-sm"><?= $sustainabilityScore ?>/100</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-5 text-secondary">Impact:</span>
                        <span class="badge bg-<?= $impactBadge ?> fs-6 rounded-pill px-3 py-2 shadow-sm"><?= $impactLvl ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Original Statistics Cards -->
<div class="row g-4 mb-5">
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem; border-bottom: 4px solid var(--bs-secondary) !important;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted fw-bold mb-1 text-uppercase small">Total Footprint</h6>
                    <h3 class="fw-bold mb-0 text-dark"><?= $totalFootprint ?> <span class="fs-6 text-muted fw-normal">kg CO₂</span></h3>
                </div>
                <div class="bg-light text-secondary rounded-circle d-flex justify-content-center align-items-center" style="width: 50px; height: 50px;">
                    <i class="fa-solid fa-cloud fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem; border-bottom: 4px solid var(--bs-warning) !important;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted fw-bold mb-1 text-uppercase small">Latest Entry</h6>
                    <h3 class="fw-bold mb-0 text-dark"><?= $latestCalculation ?> <span class="fs-6 text-muted fw-normal">kg CO₂</span></h3>
                </div>
                <div class="bg-light text-warning rounded-circle d-flex justify-content-center align-items-center" style="width: 50px; height: 50px;">
                    <i class="fa-solid fa-calculator fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem; border-bottom: 4px solid var(--bs-info) !important;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted fw-bold mb-1 text-uppercase small">Total Saved</h6>
                    <h3 class="fw-bold mb-0 text-dark"><?= $totalSaved ?> <span class="fs-6 text-muted fw-normal">kg CO₂</span></h3>
                </div>
                <div class="bg-light text-info rounded-circle d-flex justify-content-center align-items-center" style="width: 50px; height: 50px;">
                    <i class="fa-solid fa-leaf fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem; border-bottom: 4px solid var(--primary-green) !important;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted fw-bold mb-1 text-uppercase small">Active Challenges</h6>
                    <h3 class="fw-bold mb-0 text-dark"><?= $activeChallengesCount ?></h3>
                </div>
                <div class="bg-light text-primary-green rounded-circle d-flex justify-content-center align-items-center" style="width: 50px; height: 50px;">
                    <i class="fa-solid fa-trophy fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 2: CARBON FOOTPRINT BREAKDOWN -->
<h4 class="fw-bold mb-4">Where Your Carbon Footprint Comes From</h4>
<div class="row g-4 mb-5">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem;">
            <div class="card-body p-4">
                <div style="position: relative; height: 350px; width: 100%;">
                    <canvas id="breakdownChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100 bg-white" style="border-radius: 1rem;">
            <div class="card-body p-4 d-flex flex-column justify-content-center">
                <?php
                $colors = ['Transportation' => 'primary', 'Electricity' => 'warning', 'Food' => 'danger', 'Waste' => 'info'];
                $icons = ['Transportation' => 'fa-car', 'Electricity' => 'fa-bolt', 'Food' => 'fa-utensils', 'Waste' => 'fa-trash'];
                foreach($categories as $cat => $val):
                    $pct = $total > 0 ? round(($val / $total) * 100) : 0;
                    $isLargest = ($cat === $largestSource);
                ?>
                <div class="mb-4 <?= $isLargest ? 'p-3 bg-light rounded-3 border border-2 border-'.$colors[$cat] : 'px-2' ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold fs-5 <?= $isLargest ? 'text-'.$colors[$cat] : 'text-dark' ?>">
                            <i class="fa-solid <?= $icons[$cat] ?> me-2"></i><?= $cat ?> 
                            <?php if($isLargest): ?>
                                <span class="badge bg-danger ms-2 fs-6 rounded-pill"><i class="fa-solid fa-circle-exclamation me-1"></i>Largest Contributor</span>
                            <?php endif; ?>
                        </span>
                        <span class="fw-bold fs-5"><?= round($val, 1) ?> kg CO₂ <span class="text-muted fs-6 fw-normal">(<?= $pct ?>%)</span></span>
                    </div>
                    <div class="progress shadow-sm" style="height: 12px; border-radius: 1rem;">
                        <div class="progress-bar bg-<?= $colors[$cat] ?>" role="progressbar" style="width: <?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-5">
    <!-- SECTION 3: BIGGEST IMPACT AREA -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100 bg-light-green" style="border-radius: 1rem; border-left: 6px solid var(--primary-green) !important;">
            <div class="card-body p-4 p-md-5">
                <h5 class="fw-bold text-muted text-uppercase mb-4">Biggest Impact Area</h5>
                <h2 class="fw-bold text-primary-green mb-3 display-6"><i class="fa-solid <?= $icons[$largestSource] ?> me-3"></i><?= $largestSource ?></h2>
                <p class="fs-5 text-dark mb-4">This category contributes <strong class="badge bg-primary-green fs-5 rounded-pill mx-1"><?= $largestPercent ?>%</strong> of your carbon footprint.</p>
                <p class="text-muted mb-4">Focus on reducing emissions in this specific area to achieve the greatest impact on your sustainability score.</p>
                
                <div class="bg-white p-4 rounded-4 mb-4 shadow-sm border">
                    <span class="fw-bold text-secondary text-uppercase small">Potential Reduction Target</span>
                    <h3 class="fw-bold text-success mb-0 mt-2"><i class="fa-solid fa-arrow-trend-down me-2"></i>~<?= round($largestValue * 0.3, 1) ?> kg CO₂/mo</h3>
                </div>
                
                <a href="insights.php" class="btn btn-primary-green rounded-pill px-4 py-3 fw-bold w-100 fs-5 shadow-sm">View Reduction Tips</a>
            </div>
        </div>
    </div>
    
    <!-- SECTION 4: PERSONALIZED ACTION PLAN -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100 bg-white" style="border-radius: 1rem;">
            <div class="card-body p-4 p-md-5">
                <h4 class="fw-bold mb-4"><i class="fa-solid fa-list-check text-primary-green me-2"></i>Recommended Actions For You</h4>
                <p class="text-muted mb-4 fs-5">Based on your highest emission category, here are your top tailored action items:</p>
                
                <div class="row g-4 mt-2">
                    <?php
                    $actionItems = [];
                    if($largestSource == 'Transportation') {
                        $actionItems = [
                            ['Use public transport twice a week', 15.5],
                            ['Walk or cycle short distances', 8.2],
                            ['Carpool with colleagues', 12.0]
                        ];
                    } elseif($largestSource == 'Electricity') {
                        $actionItems = [
                            ['Reduce AC usage by 2 hours daily', 20.0],
                            ['Switch all lighting to LED bulbs', 5.5],
                            ['Turn off unused devices completely', 3.2]
                        ];
                    } elseif($largestSource == 'Food') {
                        $actionItems = [
                            ['Reduce meat consumption to 2 days/week', 18.5],
                            ['Eliminate food waste with meal planning', 10.0],
                            ['Buy local produce to reduce footprint', 4.5]
                        ];
                    } else {
                        $actionItems = [
                            ['Increase recycling of household waste', 6.0],
                            ['Use reusable shopping bags daily', 2.5],
                            ['Avoid fast fashion purchases', 14.0]
                        ];
                    }
                    foreach($actionItems as $idx => $act):
                    ?>
                    <div class="col-12">
                        <div class="card bg-light border-0 shadow-sm" style="border-radius: 1rem; transition: transform 0.2s;">
                            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary-green text-white rounded-circle d-flex justify-content-center align-items-center shadow-sm me-4" style="width: 50px; height: 50px; font-weight: bold; font-size: 1.2rem;">
                                        <?= $idx+1 ?>
                                    </div>
                                    <span class="fw-bold fs-5 text-dark"><?= $act[0] ?></span>
                                </div>
                                <div class="text-end ms-3">
                                    <span class="text-muted small d-block fw-bold text-uppercase mb-1">Est. Savings</span>
                                    <span class="badge bg-success rounded-pill fs-6 px-3 py-2 shadow-sm">-<?= $act[1] ?> kg CO₂</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-5 pb-3">
    <!-- SECTION 5: SUSTAINABILITY JOURNEY -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem;">
            <div class="card-body p-4 p-md-5 d-flex flex-column">
                <h4 class="fw-bold mb-4"><i class="fa-solid fa-route text-primary-green me-2"></i>Your Sustainability Journey</h4>
                
                <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded-3 border-start border-4 border-secondary">
                    <span class="text-muted fw-bold">Current Footprint</span>
                    <span class="fw-bold fs-4"><?= round($total, 1) ?> kg CO₂</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light-green rounded-3 border-start border-4 border-success">
                    <span class="text-success fw-bold">Target Footprint (20% Reduction)</span>
                    <span class="fw-bold fs-4 text-success"><?= $targetFootprint ?> kg CO₂</span>
                </div>
                
                <div class="bg-white border p-4 rounded-4 text-center mb-5 shadow-sm">
                    <h6 class="fw-bold text-muted text-uppercase mb-2">Reduction Needed</h6>
                    <h1 class="fw-bold text-danger mb-0 display-6"><?= round($reductionNeeded, 1) ?> <span class="fs-5 text-muted">kg CO₂</span></h1>
                </div>
                
                <div class="mt-auto">
                    <div class="d-flex justify-content-between mb-2">
                        <h6 class="fw-bold text-dark mb-0">Goal Progress Overview</h6>
                        <span class="text-primary-green fw-bold">15% Completed</span>
                    </div>
                    <div class="progress shadow-sm" style="height: 25px; border-radius: 1rem; background-color: var(--light-green);">
                        <div class="progress-bar bg-primary-green progress-bar-striped progress-bar-animated fs-6 fw-bold" role="progressbar" style="width: 15%;"></div>
                    </div>
                    <p class="text-muted small text-center mt-3 mb-0">Log more eco-friendly activities to reach your target faster!</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- SECTION 6: CARBON IMPACT LEVEL -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100 text-center" style="border-radius: 1rem; border-top: 10px solid var(--bs-<?= $impactBadge ?>) !important; background-color: #fcfcfc;">
            <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-center align-items-center">
                <div class="bg-light rounded-circle d-flex justify-content-center align-items-center mb-4 shadow-sm" style="width: 90px; height: 90px;">
                    <i class="fa-solid fa-earth-americas fa-3x text-<?= $impactBadge ?>"></i>
                </div>
                <h5 class="fw-bold text-muted text-uppercase mb-2 tracking-wide">Carbon Impact Level</h5>
                <h1 class="display-3 fw-bold mb-4 text-<?= $impactBadge ?>"><?= $impactLvl ?></h1>
                
                <div class="bg-white w-100 p-4 rounded-4 shadow-sm border mb-5">
                    <h4 class="fw-bold text-dark mb-3"><?= $impactDesc ?></h4>
                    <p class="text-muted fs-5 mb-0"><?= $impactSug ?></p>
                </div>
                
                <div class="mt-auto w-100">
                    <div class="d-flex justify-content-between text-muted small fw-bold bg-light p-3 rounded-pill">
                        <span><i class="fa-solid fa-circle text-success me-1"></i>0-50 Eco Champion</span>
                        <span><i class="fa-solid fa-circle text-warning me-1"></i>101-200 Moderate</span>
                        <span><i class="fa-solid fa-circle text-danger me-1"></i>300+ Very High</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 9: DID YOU KNOW? -->
<div class="card shadow border-0 bg-primary-green text-white mb-5" style="border-radius: 1rem;">
    <div class="card-body p-4 p-md-5 d-flex flex-column flex-md-row align-items-center">
        <div class="bg-white p-4 rounded-circle text-warning shadow me-md-5 mb-4 mb-md-0 d-flex align-items-center justify-content-center" style="min-width: 90px; height: 90px;">
            <i class="fa-solid fa-lightbulb fa-3x"></i>
        </div>
        <div class="text-center text-md-start">
            <h4 class="fw-bold text-light-green mb-2 text-uppercase tracking-wide">Did You Know?</h4>
            <h3 class="mb-0 fst-italic lh-base">"<?= $randomFact ?>"</h3>
        </div>
    </div>
</div>

<div class="row g-4 mb-5 pb-3">
    <!-- SECTION 7: DAILY ECO HABITS CHECKLIST -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem;">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                    <h4 class="fw-bold mb-0"><i class="fa-solid fa-list-check text-primary-green me-2"></i>Daily Eco Habits</h4>
                    <span class="badge bg-primary-green rounded-pill px-4 py-2 fs-5 shadow-sm">Score: <span id="habit-score">0</span>/5</span>
                </div>
                
                <label class="d-flex align-items-center justify-content-between p-3 mb-3 bg-light rounded-4 border transition-all hover-shadow habit-container" for="habit1" style="cursor: pointer;">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex justify-content-center align-items-center shadow-sm me-3" style="width: 45px; height: 45px;">
                            <i class="fa-solid fa-bus text-primary fa-lg"></i>
                        </div>
                        <span class="fs-5 fw-medium text-dark habit-text transition-all">Used Public Transport</span>
                    </div>
                    <div class="form-check m-0">
                        <input class="form-check-input habit-check border-secondary" type="checkbox" id="habit1" style="transform: scale(1.5); cursor: pointer;">
                    </div>
                </label>
                
                <label class="d-flex align-items-center justify-content-between p-3 mb-3 bg-light rounded-4 border transition-all hover-shadow habit-container" for="habit2" style="cursor: pointer;">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex justify-content-center align-items-center shadow-sm me-3" style="width: 45px; height: 45px;">
                            <i class="fa-solid fa-recycle text-info fa-lg"></i>
                        </div>
                        <span class="fs-5 fw-medium text-dark habit-text transition-all">Recycled Waste Properly</span>
                    </div>
                    <div class="form-check m-0">
                        <input class="form-check-input habit-check border-secondary" type="checkbox" id="habit2" style="transform: scale(1.5); cursor: pointer;">
                    </div>
                </label>
                
                <label class="d-flex align-items-center justify-content-between p-3 mb-3 bg-light rounded-4 border transition-all hover-shadow habit-container" for="habit3" style="cursor: pointer;">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex justify-content-center align-items-center shadow-sm me-3" style="width: 45px; height: 45px;">
                            <i class="fa-solid fa-bag-shopping text-success fa-lg"></i>
                        </div>
                        <span class="fs-5 fw-medium text-dark habit-text transition-all">Used Reusable Shopping Bag</span>
                    </div>
                    <div class="form-check m-0">
                        <input class="form-check-input habit-check border-secondary" type="checkbox" id="habit3" style="transform: scale(1.5); cursor: pointer;">
                    </div>
                </label>
                
                <label class="d-flex align-items-center justify-content-between p-3 mb-3 bg-light rounded-4 border transition-all hover-shadow habit-container" for="habit4" style="cursor: pointer;">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex justify-content-center align-items-center shadow-sm me-3" style="width: 45px; height: 45px;">
                            <i class="fa-solid fa-person-walking text-warning fa-lg"></i>
                        </div>
                        <span class="fs-5 fw-medium text-dark habit-text transition-all">Walked Instead of Driving</span>
                    </div>
                    <div class="form-check m-0">
                        <input class="form-check-input habit-check border-secondary" type="checkbox" id="habit4" style="transform: scale(1.5); cursor: pointer;">
                    </div>
                </label>
                
                <label class="d-flex align-items-center justify-content-between p-3 mb-0 bg-light rounded-4 border transition-all hover-shadow habit-container" for="habit5" style="cursor: pointer;">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex justify-content-center align-items-center shadow-sm me-3" style="width: 45px; height: 45px;">
                            <i class="fa-solid fa-plug text-danger fa-lg"></i>
                        </div>
                        <span class="fs-5 fw-medium text-dark habit-text transition-all">Turned Off Unused Electronics</span>
                    </div>
                    <div class="form-check m-0">
                        <input class="form-check-input habit-check border-secondary" type="checkbox" id="habit5" style="transform: scale(1.5); cursor: pointer;">
                    </div>
                </label>
                
                <script>
                    document.querySelectorAll('.habit-check').forEach(cb => {
                        cb.addEventListener('change', () => {
                            let score = document.querySelectorAll('.habit-check:checked').length;
                            document.getElementById('habit-score').innerText = score;
                            
                            let container = cb.closest('.habit-container');
                            let text = container.querySelector('.habit-text');
                            
                            if(cb.checked) {
                                container.classList.replace('bg-light', 'bg-light-green');
                                container.classList.replace('border', 'border-success');
                                text.classList.add('text-success', 'text-decoration-line-through', 'opacity-75');
                            } else {
                                container.classList.replace('bg-light-green', 'bg-light');
                                container.classList.replace('border-success', 'border');
                                text.classList.remove('text-success', 'text-decoration-line-through', 'opacity-75');
                            }
                        });
                    });
                </script>
            </div>
        </div>
    </div>
    
    <!-- SECTION 8: WEEKLY ECO CHALLENGE -->
    <div class="col-lg-5">
        <div class="card shadow border-0 h-100 text-white text-center" style="border-radius: 1rem; background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);">
            <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-center align-items-center">
                <span class="badge bg-warning text-dark rounded-pill px-4 py-2 mb-4 fw-bold text-uppercase tracking-wide shadow">Weekly Eco Challenge</span>
                <i class="fa-solid fa-bicycle fa-5x mb-4 text-white opacity-75"></i>
                <h2 class="fw-bold mb-4">Bike To Work Challenge</h2>
                
                <div class="bg-white text-dark p-4 rounded-4 w-100 mb-5 text-start shadow-sm">
                    <p class="mb-3 fs-5 border-bottom pb-2"><strong>Goal:</strong> Use a bicycle for 3 days this week.</p>
                    <p class="mb-3 fs-5 border-bottom pb-2"><strong>Reward:</strong> <span class="text-success fw-bold"><i class="fa-solid fa-star text-warning me-1"></i>25 Sustainability Points</span></p>
                    <p class="mb-0 fs-5"><strong>Status:</strong> <span class="badge bg-info text-dark fs-6 px-3 rounded-pill ms-2">In Progress</span></p>
                </div>
                
                <a href="challenges.php" class="btn btn-light text-primary fs-5 fw-bold rounded-pill px-5 py-3 w-100 shadow">Join Challenge Now</a>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 10: CARBON FOOTPRINT IN DAILY LIFE -->
<h4 class="fw-bold mb-4"><i class="fa-solid fa-calendar-day text-primary-green me-2"></i>Carbon Footprint in Daily Life</h4>
<div class="row g-4 mb-5 pb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 text-center h-100 transition-all hover-lift" style="border-radius: 1rem; border-bottom: 5px solid #dc3545 !important;">
            <div class="card-body p-4">
                <div class="bg-light rounded-circle d-inline-flex justify-content-center align-items-center mb-3" style="width: 70px; height: 70px;">
                    <i class="fa-solid fa-car fa-2x text-danger"></i>
                </div>
                <h5 class="fw-bold text-dark">Driving 10 km</h5>
                <p class="text-muted small mb-3">Internal Combustion Engine</p>
                <span class="badge bg-danger rounded-pill fs-6 px-3 py-2 w-100">≈ 2.1 kg CO₂</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 text-center h-100 transition-all hover-lift" style="border-radius: 1rem; border-bottom: 5px solid #ffc107 !important;">
            <div class="card-body p-4">
                <div class="bg-light rounded-circle d-inline-flex justify-content-center align-items-center mb-3" style="width: 70px; height: 70px;">
                    <i class="fa-solid fa-snowflake fa-2x text-warning"></i>
                </div>
                <h5 class="fw-bold text-dark">Running AC (8 Hrs)</h5>
                <p class="text-muted small mb-3">High electricity consumption</p>
                <span class="badge bg-warning text-dark rounded-pill fs-6 px-3 py-2 w-100">≈ High Emissions</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 text-center h-100 transition-all hover-lift" style="border-radius: 1rem; border-bottom: 5px solid #dc3545 !important;">
            <div class="card-body p-4">
                <div class="bg-light rounded-circle d-inline-flex justify-content-center align-items-center mb-3" style="width: 70px; height: 70px;">
                    <i class="fa-solid fa-burger fa-2x text-danger"></i>
                </div>
                <h5 class="fw-bold text-dark">Meat-Based Meal</h5>
                <p class="text-muted small mb-3">Beef and Lamb production</p>
                <span class="badge bg-danger rounded-pill fs-6 px-3 py-2 w-100">≈ 3.3 kg CO₂</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm border-0 text-center h-100 transition-all hover-lift" style="border-radius: 1rem; border-bottom: 5px solid var(--primary-green) !important;">
            <div class="card-body p-4">
                <div class="bg-light rounded-circle d-inline-flex justify-content-center align-items-center mb-3" style="width: 70px; height: 70px;">
                    <i class="fa-solid fa-bag-shopping fa-2x text-success"></i>
                </div>
                <h5 class="fw-bold text-dark">Reusable Bag</h5>
                <p class="text-muted small mb-3">Avoids plastic waste entirely</p>
                <span class="badge bg-success rounded-pill fs-6 px-3 py-2 w-100">≈ Lower Impact</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-5 pb-5">
    <!-- SECTION 11: MINI CARBON TREND CHART -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h4 class="fw-bold"><i class="fa-solid fa-chart-line text-primary-green me-2"></i>Your Carbon Trend</h4>
                <p class="text-muted small">Tracking your last 6 calculations.</p>
            </div>
            <div class="card-body p-4">
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- SECTION 12: IMPROVED RECENT ACTIVITIES -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 1rem;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                <h4 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-primary-green me-2"></i>Recent Activities</h4>
                <span class="badge bg-success rounded-pill px-3 py-2 fs-6 shadow-sm"><?= count($recentActivities) ?> Total Logged</span>
            </div>
            <div class="card-body p-4 d-flex flex-column">
                <div class="bg-light-green text-primary-green p-4 rounded-4 mb-4 text-center border border-success border-opacity-25 shadow-sm">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-leaf me-2"></i>Total Carbon Saved: <span class="fs-3 ms-2"><?= $totalSaved ?> kg CO₂</span></h5>
                </div>
                
                <?php if(empty($recentActivities)): ?>
                    <div class="text-center py-5 flex-grow-1">
                        <i class="fa-solid fa-seedling fa-4x text-muted opacity-50 mb-3"></i>
                        <h5 class="fw-bold text-muted">No activities logged yet.</h5>
                        <p class="text-muted">Start making a difference today!</p>
                    </div>
                <?php else: ?>
                    <div class="position-relative ps-4 ms-3 border-start border-3 border-success opacity-75 flex-grow-1 mt-2">
                        <?php foreach($recentActivities as $act): ?>
                        <div class="mb-4 position-relative">
                            <div class="position-absolute bg-success rounded-circle shadow" style="width: 16px; height: 16px; left: -33px; top: 5px; border: 3px solid white;"></div>
                            <div class="d-flex justify-content-between align-items-start bg-light p-3 rounded-3 shadow-sm border ms-2 hover-shadow transition-all">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-circle-check text-success me-2"></i><?= htmlspecialchars($act['activity_name']) ?></h6>
                                    <small class="text-muted fw-medium ms-4"><i class="fa-regular fa-clock me-1"></i><?= date('M d, Y', strtotime($act['activity_date'])) ?></small>
                                </div>
                                <div>
                                    <span class="badge bg-success rounded-pill px-3 py-2 fs-6 shadow-sm">+<?= $act['carbon_saved'] ?> kg</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-4 pt-4 border-top">
                    <a href="activities.php" class="btn btn-outline-primary-green rounded-pill px-5 py-2 fw-bold fs-5 shadow-sm w-100"><i class="fa-solid fa-plus me-2"></i>Log New Activity</a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.transition-all { transition: all 0.3s ease; }
.hover-lift:hover { transform: translateY(-5px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important; }
.hover-shadow:hover { box-shadow: 0 .25rem .5rem rgba(0,0,0,.1)!important; }
.tracking-wide { letter-spacing: 1px; }
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Section 2: Breakdown Pie Chart
    const breakdownCtx = document.getElementById('breakdownChart').getContext('2d');
    new Chart(breakdownCtx, {
        type: 'doughnut',
        data: {
            labels: ['Transportation', 'Electricity', 'Food', 'Waste'],
            datasets: [{
                data: [<?= $transport ?>, <?= $electricity ?>, <?= $food ?>, <?= $waste ?>],
                backgroundColor: ['#0d6efd', '#ffc107', '#dc3545', '#0dcaf0'],
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { 
                    position: 'right',
                    labels: { padding: 20, font: { size: 14, family: "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif" } }
                } 
            },
            cutout: '70%',
            layout: { padding: 20 }
        }
    });

    // Section 11: Trend Line Chart
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?= $trendLabels ?>,
            datasets: [{
                label: 'Carbon Emissions (kg CO₂)',
                data: <?= $trendData ?>,
                borderColor: '#198754',
                backgroundColor: 'rgba(25, 135, 84, 0.1)',
                borderWidth: 4,
                pointBackgroundColor: '#198754',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { 
                    beginAtZero: true,
                    grid: { borderDash: [5, 5], color: '#e9ecef' }
                },
                x: {
                    grid: { display: false }
                }
            },
            layout: { padding: 10 }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
