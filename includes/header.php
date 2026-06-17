<?php
// includes/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ECOfootprint - Carbon Footprint Awareness</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary-green">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-leaf text-light-green me-2"></i>ECOfootprint</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'education.php' ? 'active' : '' ?>" href="education.php">Education</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array(basename($_SERVER['PHP_SELF']), ['calculator.php', 'activities.php', 'challenges.php']) ? 'active' : '' ?>" href="#" id="actionDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Take Action
                    </a>
                    <ul class="dropdown-menu border-0 shadow-sm" aria-labelledby="actionDropdown">
                        <li><a class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'calculator.php' ? 'active text-white bg-primary-green' : '' ?>" href="calculator.php">Calculator</a></li>
                        <li><a class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'activities.php' ? 'active text-white bg-primary-green' : '' ?>" href="activities.php">Log Activities</a></li>
                        <li><a class="dropdown-item <?= basename($_SERVER['PHP_SELF']) == 'challenges.php' ? 'active text-white bg-primary-green' : '' ?>" href="challenges.php">Challenges</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'report.php' ? 'active' : '' ?>" href="report.php">Reports</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'insights.php' ? 'active' : '' ?>" href="insights.php">Insights</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<div class="container mt-4 mb-5 pb-5">
