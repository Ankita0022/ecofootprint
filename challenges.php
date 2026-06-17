<?php
// challenges.php
require_once 'includes/header.php';
require_once 'includes/config.php';

$successMsg = '';
$errorMsg = '';

// Handle Completion of a Challenge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_challenge_id'])) {
    $challenge_id = (int)$_POST['complete_challenge_id'];
    try {
        $stmt = $pdo->prepare("UPDATE challenges SET status = 'Completed' WHERE id = :id");
        $stmt->bindParam(':id', $challenge_id, PDO::PARAM_INT);
        if ($stmt->execute()) {
            $successMsg = "Challenge completed successfully! Reward points have been added to your profile.";
        } else {
            $errorMsg = "Failed to update challenge status.";
        }
    } catch (PDOException $e) {
        $errorMsg = "Database Error: " . $e->getMessage();
    }
}

// Fetch Challenges Data
$activeChallenges = [];
$completedChallenges = [];
$totalPoints = 0;
$totalChallenges = 0;

try {
    $stmt = $pdo->query("SELECT * FROM challenges ORDER BY id ASC");
    $challenges = $stmt->fetchAll();
    
    foreach ($challenges as $c) {
        $totalChallenges++;
        
        // Dynamically determine Difficulty based on Reward Points (since it's not in the DB)
        $difficulty = 'Easy';
        $difficultyColor = 'success';
        
        if ($c['reward_points'] >= 100) {
            $difficulty = 'Hard';
            $difficultyColor = 'danger';
        } elseif ($c['reward_points'] >= 70) {
            $difficulty = 'Medium';
            $difficultyColor = 'warning text-dark';
        }
        
        $c['difficulty'] = $difficulty;
        $c['difficultyColor'] = $difficultyColor;
        
        if ($c['status'] === 'Completed') {
            $completedChallenges[] = $c;
            $totalPoints += $c['reward_points'];
        } else {
            $activeChallenges[] = $c;
        }
    }
} catch (PDOException $e) {
    $errorMsg = "Database Error: " . $e->getMessage();
}

// Calculate Progress
$completedCount = count($completedChallenges);
$progressPercentage = $totalChallenges > 0 ? round(($completedCount / $totalChallenges) * 100) : 0;
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">Sustainability Challenges</h2>
        <p class="text-muted">Push your limits, adopt new eco-friendly habits, and earn reward points!</p>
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

<!-- Summary Cards & Progress -->
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card shadow-sm h-100 bg-primary-green text-white text-center border-0" style="border-radius: 1rem;">
            <div class="card-body p-4 d-flex flex-column justify-content-center">
                <i class="fa-solid fa-medal fa-3x mb-3 text-warning"></i>
                <h6 class="fw-bold mb-1">Total Points Earned</h6>
                <h2 class="display-5 fw-bold mb-0"><?= $totalPoints ?></h2>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow-sm h-100 border-0" style="border-radius: 1rem;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4"><i class="fa-solid fa-chart-pie text-primary-green me-2"></i>Overall Challenge Progress</h5>
                
                <div class="d-flex justify-content-between mb-2">
                    <span class="fw-medium text-muted">Completed: <?= $completedCount ?> / <?= $totalChallenges ?> Challenges</span>
                    <span class="fw-bold text-primary-green"><?= $progressPercentage ?>%</span>
                </div>
                
                <div class="progress" style="height: 25px; border-radius: 1rem; background-color: var(--light-green);">
                    <div class="progress-bar bg-primary-green progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $progressPercentage ?>%;" aria-valuenow="<?= $progressPercentage ?>" aria-valuemin="0" aria-valuemax="100">
                        <?php if($progressPercentage > 5) echo $progressPercentage . '%'; ?>
                    </div>
                </div>
                
                <div class="row text-center mt-4 pt-4 border-top">
                    <div class="col-6 border-end">
                        <h3 class="fw-bold text-dark mb-0"><?= count($activeChallenges) ?></h3>
                        <span class="text-muted small text-uppercase fw-medium">Active</span>
                    </div>
                    <div class="col-6">
                        <h3 class="fw-bold text-success mb-0"><?= count($completedChallenges) ?></h3>
                        <span class="text-muted small text-uppercase fw-medium">Completed</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Active Challenges -->
<h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-fire text-danger me-2"></i>Active Challenges</h4>
<div class="row g-4 mb-5">
    <?php if (empty($activeChallenges)): ?>
        <div class="col-12">
            <div class="alert bg-light-green text-dark border-0 py-4 text-center" style="border-radius: 1rem;">
                <i class="fa-solid fa-hands-clapping fa-3x text-primary-green mb-3"></i>
                <h5 class="fw-bold">Amazing Job!</h5>
                <p class="mb-0">You have completed all active challenges. Check back later for more.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($activeChallenges as $c): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 border-0 position-relative transition-all" style="border-radius: 1rem; overflow: hidden; top: 0; transition: top 0.3s ease, box-shadow 0.3s ease;">
                <!-- Difficulty Ribbon -->
                <div class="position-absolute top-0 end-0 bg-<?= $c['difficultyColor'] ?> text-white px-3 py-1 shadow-sm" style="border-bottom-left-radius: 1rem; font-size: 0.85rem; font-weight: 600; z-index: 1;">
                    <?= $c['difficulty'] ?>
                </div>
                
                <div class="card-body p-4 pt-5 d-flex flex-column">
                    <h5 class="fw-bold mb-3"><?= htmlspecialchars($c['title']) ?></h5>
                    <p class="text-muted mb-4 flex-grow-1"><?= htmlspecialchars($c['description']) ?></p>
                    
                    <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded">
                        <span class="text-muted small fw-medium text-uppercase">Reward</span>
                        <div class="d-flex align-items-center">
                            <i class="fa-solid fa-star text-warning me-2"></i>
                            <span class="fw-bold fs-5"><?= $c['reward_points'] ?> <small class="fw-normal fs-6 text-muted">pts</small></span>
                        </div>
                    </div>
                    
                    <form method="POST" action="challenges.php" class="mt-auto">
                        <input type="hidden" name="complete_challenge_id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-outline-primary-green w-100 rounded-pill fw-medium py-2">
                            <i class="fa-solid fa-check me-2"></i>Complete Challenge
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Completed Challenges -->
<h4 class="fw-bold mb-4 border-bottom pb-2"><i class="fa-solid fa-trophy text-warning me-2"></i>Completed Challenges</h4>
<div class="row g-4 mb-5 pb-5">
    <?php if (empty($completedChallenges)): ?>
        <div class="col-12">
            <div class="text-muted text-center py-5 bg-light rounded" style="border: 2px dashed #dee2e6;">
                <p class="mb-0 fs-5">No challenges completed yet. Start working on your active ones!</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($completedChallenges as $c): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 border-0 bg-light-green" style="border-radius: 1rem; opacity: 0.85;">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h5 class="fw-bold text-success mb-0 text-decoration-line-through"><?= htmlspecialchars($c['title']) ?></h5>
                        <i class="fa-solid fa-circle-check text-success fa-xl mt-1"></i>
                    </div>
                    <p class="text-muted small mb-4 flex-grow-1"><?= htmlspecialchars($c['description']) ?></p>
                    
                    <div class="mt-auto">
                        <span class="badge bg-success rounded-pill px-3 py-2 fs-6 shadow-sm"><i class="fa-solid fa-plus me-1"></i><?= $c['reward_points'] ?> Points Earned</span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>
