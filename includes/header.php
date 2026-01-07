<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 'user_' . substr(md5($_SERVER['REMOTE_ADDR'] . session_id()), 0, 8);
}

if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos(trim($line), '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/CloudflareAIManager.php';

$cfManager = new CloudflareAIManager();
$globalStats = $cfManager->getGlobalStats();
$userLimits = $cfManager->getUserLimits($_SESSION['user_id'] ?? 'anonymous');
$apiAvailable = $userLimits['remaining'] > 0;

try {
    $db = Database::getConnection();
    $stmt = $db->query("SELECT COUNT(*) as total FROM generated_arts");
    $totalArts = $stmt->fetch()['total'];
} catch (Exception $e) {
    $totalArts = 0;
}

$pageTitle = 'AI Generated Art'; // default
if (isset($customPageTitle)) {
    $pageTitle = $customPageTitle;
}
$fullTitle = "Dreamcast | $pageTitle";
$extraCSS = isset($extraStyles) ? $extraStyles : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($fullTitle); ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">

    <?php foreach ($extraCSS as $css): ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>">
    <?php endforeach; ?>
</head>

<body>

<nav class="main-nav">
    <div class="nav-container">
        <a href="index.php" class="logo">
            <i class="fas fa-wand-magic-sparkles"></i>
            <span>Dreamcast</span>
        </a>

        <div class="nav-links">
            <a href="index.php"
                class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="gallery.php"
                class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'gallery.php' ? 'active' : ''; ?>">
                <i class="fas fa-images"></i> Showcase
            </a>
            <a href="my-room.php"
                class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'my-room.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i> My workshop
            </a>
        </div>

        <div class="nav-stats">
            <span class="stat">
                <?php if ($userLimits['next_generation'] > 0): ?>
                    <i class="fas fa-bolt on-hold"></i>
                    <span id="api-status" style="color: #f59e0b">
                        <?php echo 'Available in: ' . $userLimits['next_generation'] . ' min'; ?>
                    </span>
                <?php else: ?>
                    <i class="fas fa-bolt <?php echo !$apiAvailable ? 'unavailable' : ''; ?>"></i>
                    <span id="api-status" style="color: <?php echo $apiAvailable ? '#10b981' : '#ef4444'; ?>">
                        <?php echo $apiAvailable ? 'Available' : 'Unavailable'; ?>
                    </span>
                    <small style="font-size: 0.8rem; margin-left: 5px;">
                        (<?php echo $userLimits['remaining']; ?>/<?php echo $userLimits['daily_limit']; ?>)
                    </small>
                <?php endif; ?>
            </span>
            <a href="#generate"
                class="btn btn-primary <?php echo ($userLimits['next_generation'] > 0 || !$apiAvailable) ? 'disabled' : ''; ?>"
                <?php if ($userLimits['next_generation'] > 0 || !$apiAvailable): ?> onclick="return false;"
                    style="background: #4b5563; border-color: #6b7280; color: #9ca3af; cursor: not-allowed;" <?php endif; ?>>
                <i class="fas fa-bolt"></i> Generate now
            </a>
        </div>
    </div>
</nav>