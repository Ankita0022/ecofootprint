<?php
// insights.php
require_once 'includes/header.php';
require_once 'includes/functions.php'; // already includes config.php

// Fetch the sustainability score
$sustainabilityScore = getSustainabilityScore($pdo);

// Fetch the latest carbon entry for intelligent mock recommendations
$latestEntry = null;
try {
    $stmt = $pdo->query("SELECT * FROM carbon_entries ORDER BY created_at DESC LIMIT 1");
    $latestEntry = $stmt->fetch();
} catch (PDOException $e) {
    // Handle quietly
}

// Generate intelligent mock recommendations
$recommendations = [];
$assessment = "You have not logged any carbon calculations yet. Calculate your footprint first to get personalized AI insights!";

if ($latestEntry) {
    $assessment = "Based on your latest calculation of " . round($latestEntry['total_emission'], 2) . " kg CO₂, here is our AI-driven assessment of your carbon footprint.";
    
    if ($latestEntry['transport_emission'] > 10) {
        $recommendations[] = [
            'title' => 'Optimize Commute',
            'icon' => 'fa-car',
            'desc' => 'Your transport emissions are high. Consider using public transport twice a week or carpooling to significantly reduce this.',
            'impact' => 'High'
        ];
    } else {
        $recommendations[] = [
            'title' => 'Maintain Eco-Commute',
            'icon' => 'fa-bicycle',
            'desc' => 'You are doing great with your transportation habits. Keep walking or biking for short distances!',
            'impact' => 'Low'
        ];
    }
    
    if ($latestEntry['electricity_emission'] > 20) {
        $recommendations[] = [
            'title' => 'Reduce Energy Draw',
            'icon' => 'fa-bolt',
            'desc' => 'Electricity consumption is a major factor for you. Switch to LED bulbs and reduce AC usage by 1 hour daily.',
            'impact' => 'High'
        ];
    }
    
    if ($latestEntry['food_emission'] >= 5) {
        $recommendations[] = [
            'title' => 'Dietary Adjustments',
            'icon' => 'fa-utensils',
            'desc' => 'Meat consumption heavily increases your carbon footprint. Try incorporating more plant-based meals and reduce food waste.',
            'impact' => 'Medium'
        ];
    }
    
    if ($latestEntry['waste_emission'] >= 3) {
        $recommendations[] = [
            'title' => 'Better Waste Management',
            'icon' => 'fa-trash',
            'desc' => 'Increase your recycling activities and start composting organic waste to lower your waste emissions.',
            'impact' => 'Medium'
        ];
    }
}

// If no specific recommendations were generated, add some general ones
if (empty($recommendations)) {
    $recommendations = [
        ['title' => 'Switch to LED bulbs', 'icon' => 'fa-lightbulb', 'desc' => 'LEDs use 75% less energy and last 25 times longer than incandescent lighting.', 'impact' => 'Medium'],
        ['title' => 'Use Reusable Bags', 'icon' => 'fa-bag-shopping', 'desc' => 'Keep reusable bags in your car so you never forget them at the grocery store.', 'impact' => 'Low'],
        ['title' => 'Unplug Electronics', 'icon' => 'fa-plug', 'desc' => 'Prevent phantom energy draw by unplugging devices you are not using.', 'impact' => 'Medium']
    ];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">AI Sustainability Insights</h2>
        <p class="text-muted">Personalized AI-powered recommendations to help you reduce your carbon footprint.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- 1. Sustainability Score Card -->
    <div class="col-lg-4">
        <div class="card shadow-sm h-100 bg-primary-green text-white text-center border-0" style="border-radius: 1rem;">
            <div class="card-body p-5 d-flex flex-column justify-content-center">
                <i class="fa-solid fa-ranking-star fa-3x mb-3 text-warning"></i>
                <h5 class="fw-bold mb-1">Sustainability Score</h5>
                <h1 class="display-3 fw-bold mb-3"><?= $sustainabilityScore ?></h1>
                <p class="mb-0">
                    <?php if ($sustainabilityScore >= 80): ?>
                        Excellent work! You are leading a highly sustainable lifestyle.
                    <?php elseif ($sustainabilityScore >= 50): ?>
                        Good effort! There's still some room for improvement.
                    <?php else: ?>
                        Let's work together to improve your eco-friendly habits.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
    
    <!-- 2. Carbon Footprint Assessment & 4. Improvement Opportunities -->
    <div class="col-lg-8">
        <div class="card shadow-sm h-100 border-0" style="border-radius: 1rem;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Current Assessment</h5>
            </div>
            <div class="card-body p-4">
                <div class="alert bg-light-green text-dark border-0 d-flex align-items-center mb-4" style="border-radius: 0.75rem;">
                    <i class="fa-solid fa-robot fa-2x text-primary-green me-3"></i>
                    <div>
                        <strong>AI Assistant says:</strong><br>
                        <?= $assessment ?>
                    </div>
                </div>
                
                <h6 class="fw-bold mb-3 mt-5">Improvement Opportunities (Priority Matrix)</h6>
                <div class="progress-stacked mb-2" style="height: 15px;">
                  <div class="progress" role="progressbar" style="width: 25%">
                    <div class="progress-bar bg-success">Low Effort</div>
                  </div>
                  <div class="progress" role="progressbar" style="width: 45%">
                    <div class="progress-bar bg-warning">Medium Effort</div>
                  </div>
                  <div class="progress" role="progressbar" style="width: 30%">
                    <div class="progress-bar bg-danger">High Effort</div>
                  </div>
                </div>
                <p class="text-muted small">Focus on high impact, low effort tasks first for maximum efficiency in reducing your footprint.</p>
            </div>
        </div>
    </div>
</div>

<!-- 3. AI Recommendation Cards -->
<h5 class="fw-bold mb-3 mt-4">Personalized AI Recommendations</h5>
<div class="row g-4 mb-5">
    <?php foreach($recommendations as $rec): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100 border-0" style="border-radius: 1rem; transition: transform 0.3s ease;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="p-3 bg-light-green rounded-circle text-primary-green" style="width: 55px; height: 55px; display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid <?= $rec['icon'] ?> fa-xl"></i>
                    </div>
                    <?php if($rec['impact'] == 'High'): ?>
                        <span class="badge bg-danger rounded-pill px-3 py-2">High Impact</span>
                    <?php elseif($rec['impact'] == 'Medium'): ?>
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-2">Medium Impact</span>
                    <?php else: ?>
                        <span class="badge bg-success rounded-pill px-3 py-2">Low Impact</span>
                    <?php endif; ?>
                </div>
                <h5 class="fw-bold mt-4"><?= $rec['title'] ?></h5>
                <p class="text-muted mb-0"><?= $rec['desc'] ?></p>
            </div>
            <div class="card-footer bg-white border-0 px-4 pb-4 pt-0 text-end">
                <a href="activities.php" class="btn btn-sm btn-outline-primary-green rounded-pill px-3">Log Activity</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- 5. Eco-Friendly Habits Checklist -->
<div class="row mb-5 pb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0" style="border-radius: 1rem;">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-list-check text-primary-green me-2"></i>Daily Habits Checklist</h5>
                <p class="text-muted small mt-1">Check these off daily to build a sustainable lifestyle.</p>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="" id="check1" style="transform: scale(1.2); margin-top: 0.3em;">
                            <label class="form-check-label ms-2" for="check1">
                                Unplugged devices before leaving the house
                            </label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="" id="check2" style="transform: scale(1.2); margin-top: 0.3em;">
                            <label class="form-check-label ms-2" for="check2">
                                Used a reusable water bottle
                            </label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="" id="check3" style="transform: scale(1.2); margin-top: 0.3em;">
                            <label class="form-check-label ms-2" for="check3">
                                Separated recyclables from trash
                            </label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="" id="check4" style="transform: scale(1.2); margin-top: 0.3em;">
                            <label class="form-check-label ms-2" for="check4">
                                Turned off lights in empty rooms
                            </label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="" id="check5" style="transform: scale(1.2); margin-top: 0.3em;">
                            <label class="form-check-label ms-2" for="check5">
                                Walked or biked instead of driving
                            </label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="" id="check6" style="transform: scale(1.2); margin-top: 0.3em;">
                            <label class="form-check-label ms-2" for="check6">
                                Avoided single-use plastics today
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
