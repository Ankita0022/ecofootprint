<?php
// activities.php
require_once 'includes/header.php';
require_once 'includes/config.php';

$successMsg = '';
$errorMsg = '';

// Available Activities and their carbon saved values
$activityOptions = [
    'Walked Instead of Driving' => 2,
    'Used Bicycle' => 3,
    'Used Public Transport' => 4,
    'Recycled Waste' => 2,
    'Used Reusable Bag' => 1,
    'Planted Tree' => 10
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_name = $_POST['activity_name'] ?? '';
    
    if (array_key_exists($activity_name, $activityOptions)) {
        $carbon_saved = $activityOptions[$activity_name];
        $activity_date = date('Y-m-d');
        
        try {
            $stmt = $pdo->prepare("INSERT INTO activities (activity_name, carbon_saved, activity_date) VALUES (:name, :saved, :date)");
            $stmt->bindParam(':name', $activity_name);
            $stmt->bindParam(':saved', $carbon_saved);
            $stmt->bindParam(':date', $activity_date);
            
            if ($stmt->execute()) {
                $successMsg = "Activity logged successfully! You saved {$carbon_saved} kg of CO₂.";
            } else {
                $errorMsg = "Failed to log activity. Please try again.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database Error: " . $e->getMessage();
        }
    } else {
        $errorMsg = "Invalid activity selected. Please choose from the list.";
    }
}

// Fetch Summary Data
$totalActivities = 0;
$totalCarbonSaved = 0;
$recentActivityName = 'None yet';
$history = [];

try {
    // Total Activities
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM activities");
    $totalActivities = $stmt->fetch()['count'] ?? 0;
    
    // Total Carbon Saved
    $stmt = $pdo->query("SELECT SUM(carbon_saved) as total FROM activities");
    $totalCarbonSaved = $stmt->fetch()['total'] ?? 0;
    
    // Most Recent Activity
    $stmt = $pdo->query("SELECT activity_name FROM activities ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch();
    if ($row) {
        $recentActivityName = $row['activity_name'];
    }
    
    // Fetch History
    $historyStmt = $pdo->query("SELECT * FROM activities ORDER BY id DESC");
    $history = $historyStmt->fetchAll();
} catch (PDOException $e) {
    $errorMsg = "Database Error: " . $e->getMessage();
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">Activity Tracker</h2>
        <p class="text-muted">Log your eco-friendly actions and see how much carbon you're saving.</p>
    </div>
</div>

<?php if (!empty($successMsg)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($successMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($errorMsg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100" style="border-left-color: #0dcaf0;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Total Activities</h6>
                    <h3 class="fw-bold mb-0"><?= $totalActivities ?></h3>
                </div>
                <div class="stat-icon" style="color: #0dcaf0;">
                    <i class="fa-solid fa-list-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Total Carbon Saved</h6>
                    <h3 class="fw-bold mb-0"><?= round($totalCarbonSaved, 2) ?> <small class="fs-6 fw-normal">kg CO₂</small></h3>
                </div>
                <div class="stat-icon">
                    <i class="fa-solid fa-leaf"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100" style="border-left-color: #ffc107;">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="card-title text-muted mb-2">Most Recent Activity</h6>
                    <h5 class="fw-bold mb-0 text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($recentActivityName) ?>">
                        <?= htmlspecialchars($recentActivityName) ?>
                    </h5>
                </div>
                <div class="stat-icon" style="color: #ffc107;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Log Activity Form -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Log New Activity</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="activities.php">
                    <div class="mb-4">
                        <label for="activity_name" class="form-label">Select Activity</label>
                        <select class="form-select" id="activity_name" name="activity_name" required>
                            <option value="" disabled selected>Choose an eco-friendly action...</option>
                            <?php foreach ($activityOptions as $name => $saved): ?>
                                <option value="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars($name) ?> (+<?= $saved ?> kg)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary-green w-100 py-2"><i class="fa-solid fa-plus me-2"></i>Save Activity</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Activity History Table -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold mb-0">Activity History</h5>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Activity Name</th>
                                <th>Carbon Saved</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted border-bottom-0">
                                        <i class="fa-solid fa-seedling fa-3x mb-3 text-light-green"></i>
                                        <p class="mb-0">No activities logged yet. Start saving carbon today!</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($history as $row): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($row['activity_date'])) ?></td>
                                        <td class="fw-medium">
                                            <i class="fa-solid fa-check-circle text-primary-green me-2"></i>
                                            <?= htmlspecialchars($row['activity_name']) ?>
                                        </td>
                                        <td><span class="badge bg-success rounded-pill px-3 py-2">+<?= $row['carbon_saved'] ?> kg</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
