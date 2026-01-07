<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$customPageTitle = 'My Workshop';
$extraStyles = ['css/my-room.css'];

require_once 'includes/header.php';

$userId = $_SESSION['user_id'];

try {
    $db = Database::getConnection();
    $stmt = $db->prepare("
        SELECT * FROM generated_arts 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userId]);
    $myArts = $stmt->fetchAll();

    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_arts,
            SUM(likes_count) as total_likes,
            AVG(generation_time) as avg_generation_time
        FROM generated_arts 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $stats = $stmt->fetch();

} catch (Exception $e) {
    $myArts = [];
    $stats = ['total_arts' => 0, 'total_likes' => 0, 'avg_generation_time' => 0];
}
?>

    <main class="my-room-container">
        
        <section class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user-astronaut"></i>
            </div>

            <div class="profile-info">
                <h1>Hi, <?php echo htmlspecialchars($userId); ?>!</h1>
                <p class="profile-subtitle">Create, browse and manage your AI generated art.</p>
            </div>

            <div class="profile-actions">
                <a href="../index.php#generate" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create new
                </a>
                <button class="btn btn-secondary" onclick="exportMyArts()">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                    <i class="fas fa-palette"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_arts'] ?? 0; ?></h3>
                    <p>Your images</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_likes'] ?? 0; ?></h3>
                    <p>Total likes</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $userLimits['remaining']; ?></h3>
                    <p>Generations left today</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #ec4899, #db2777);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo round($stats['avg_generation_time'] / 1000 ?? 0); ?>s</h3>
                    <p>Average generation time</p>
                </div>
            </div>
        </section>

        <section class="my-arts-section">
            <div class="section-header">
                <h2><i class="fas fa-images"></i> My art</h2>
                <div class="section-actions">
                    <div class="view-toggle">
                        <button class="view-btn active" data-view="grid">
                            <i class="fas fa-th"></i>
                        </button>
                        <button class="view-btn" data-view="list">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                    <select class="sort-select" onchange="sortArts(this.value)">
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                        <option value="popular">Most popular</option>
                    </select>
                </div>
            </div>

            <?php if (!empty($myArts)): ?>
                <div class="arts-container grid-view" id="arts-container">
                    <?php foreach ($myArts as $art): ?>
                        <div class="my-art-card" data-art-id="<?php echo $art['generation_id']; ?>">
                            <div class="art-image">
                                <?php if (file_exists($art['image_url']) || filter_var($art['image_url'], FILTER_VALIDATE_URL)): ?>
                                    <img src="<?php echo htmlspecialchars($art['image_url']); ?>"
                                        alt="<?php echo htmlspecialchars($art['prompt']); ?>">
                                <?php else: ?>
                                    <img src="assets/placeholder/art_<?php echo rand(1, 8); ?>.jpg" alt="Placeholder">
                                <?php endif; ?>
                                <div class="art-overlay">
                                    <span class="art-date"><?php echo date('d.m.Y', strtotime($art['created_at'])); ?></span>
                                    <span class="art-style"><?php echo htmlspecialchars($art['style']); ?></span>
                                </div>
                            </div>

                            <div class="art-details">
                                <p class="art-prompt"><?php echo htmlspecialchars(substr($art['prompt'], 0, 100)); ?>...</p>

                                <div class="art-meta">
                                    <span class="likes">
                                        <i class="fas fa-heart"></i>
                                        <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                            <?php echo $art['likes_count']; ?>
                                        </span>
                                    </span>
                                    <span class="time">
                                        <i class="fas fa-clock"></i>
                                        <?php echo round($art['generation_time'] / 1000 ?? 0); ?>s
                                    </span>
                                </div>

                                <div class="art-actions">
                                    <button class="btn-like nb" data-art-id="<?php echo $art['generation_id']; ?>">
                                        <i class="far fa-heart"></i> Like
                                    </button>
                                    <button class="btn-view" onclick="openArtModal(<?php echo $art['generation_id']; ?>)">
                                        <i class="fas fa-expand"></i>
                                    </button>
                                    <button class="btn-delete" onclick="deleteArt('<?php echo $art['generation_id']; ?>')"
                                        title="Usuń dzieło">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-robot" style="font-size: 4rem; color: var(--gray); margin-bottom: 1.5rem;"></i>
                    <h3>You don't have anything in your workshop yet.</h3>
                    <p>Create your first art!</p>
                    <a href="../index.php#generate" class="btn btn-primary" style="margin-top: 1.5rem;">
                        <i class="fas fa-magic"></i> Let's generate
                    </a>
                </div>
            <?php endif; ?>
        </section>

        <section class="limit-info">
            <h3><i class="fas fa-chart-line"></i> Your usage limits</h3>
            <div class="limit-progress">
                <div class="progress-bar">
                    <div class="progress-fill"
                        style="width: <?php echo ($userLimits['used_today'] / $userLimits['daily_limit']) * 100; ?>%">
                    </div>
                </div>
                <div class="limit-stats">
                    <span>Used today:
                        <?php echo $userLimits['used_today']; ?>/<?php echo $userLimits['daily_limit']; ?></span>
                    <span>Left today: <?php echo $userLimits['remaining']; ?></span>
                </div>
            </div>

            <?php if ($userLimits['next_generation'] > 0): ?>
                <div class="next-generation">
                    <i class="fas fa-hourglass-half"></i>
                    Next generation availabie in: <strong><?php echo $userLimits['next_generation']; ?> minutes</strong>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                const container = document.getElementById('arts-container');
                container.className = 'arts-container ' + this.dataset.view + '-view';
            });
        });

        function sortArts(sortBy) {
            console.log('Sorting:', sortBy);
        }

        function deleteArt(artId) {
            if (confirm('Are you sure you want to delete this image?')) {
                fetch('../api/delete-art.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ art_id: artId })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + data.error);
                        }
                    });
            }
        }

        function exportMyArts() {
            alert('Export funcionality will soon be available!');
        }

        window.userId = '<?php echo $userId; ?>';
    </script>

</body>
</html>