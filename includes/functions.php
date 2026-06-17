<?php
// includes/functions.php
require_once 'config.php';

/**
 * Get the total carbon footprint from the sum of all entries.
 */
function getTotalCarbonFootprint($pdo) {
    try {
        $stmt = $pdo->query("SELECT SUM(total_emission) as total FROM carbon_entries");
        $row = $stmt->fetch();
        return $row['total'] ? round($row['total'], 2) : 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Get the latest carbon calculation.
 */
function getLatestCarbonCalculation($pdo) {
    try {
        $stmt = $pdo->query("SELECT total_emission FROM carbon_entries ORDER BY created_at DESC LIMIT 1");
        $row = $stmt->fetch();
        return $row ? round($row['total_emission'], 2) : 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Get total carbon saved from activities.
 */
function getTotalCarbonSaved($pdo) {
    try {
        $stmt = $pdo->query("SELECT SUM(carbon_saved) as total FROM activities");
        $row = $stmt->fetch();
        return $row['total'] ? round($row['total'], 2) : 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Calculate sustainability score (0-100).
 */
function getSustainabilityScore($pdo) {
    $totalEmission = getTotalCarbonFootprint($pdo);
    $totalSaved = getTotalCarbonSaved($pdo);
    
    // Formula: 100 - (emissions * factor) + (saved * factor)
    $score = 100 - ($totalEmission * 0.1) + ($totalSaved * 2);
    
    if ($score > 100) return 100;
    if ($score < 0) return 0;
    return round($score);
}

/**
 * Get count of active challenges.
 */
function getActiveChallengesCount($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM challenges WHERE status = 'Active'");
        $stmt->execute();
        $row = $stmt->fetch();
        return $row['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Get recent activities.
 */
function getRecentActivities($pdo, $limit = 5) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM activities ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Get a random daily eco tip.
 */
function getDailyEcoTip($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM eco_tips ORDER BY RAND() LIMIT 1");
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}
