<?php

// Check for AJAX partial request
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    if (isset($_GET['partial']) && $_GET['partial'] === 'recent-arts') {
        require_once 'config/database.php';
        $db = Database::getConnection();

        $stmt = $db->query("SELECT * FROM generated_arts ORDER BY created_at DESC LIMIT 12");
        $allRecent = $stmt->fetchAll();
        $recentArts = array_slice($allRecent, 4, 8);

        foreach ($recentArts as $index => $art): ?>
            <div class="art-card">
                <?php if (file_exists($art['image_url']) || filter_var($art['image_url'], FILTER_VALIDATE_URL)): ?>
                    <img src="<?php echo htmlspecialchars($art['image_url']); ?>" alt="AI Art">
                <?php else: ?>
                    <img src="assets/placeholder/art_<?php echo ($index % 8) + 1; ?>.jpg" alt="AI Art">
                <?php endif; ?>
                <div class="art-card-info">
                    <div class="art-meta">
                        <span><?php echo date('d.m', strtotime($art['created_at'])); ?></span>
                        <?php if ($art['style']): ?>
                            <span class="art-style"><?php echo htmlspecialchars($art['style']); ?></span>
                        <?php endif; ?>
                        <span class="art-likes">
                            <i class="fas fa-heart"></i>
                            <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                <?php echo $art['likes_count'] ?? 0; ?>
                            </span>
                        </span>
                    </div>
                    <p class="art-prompt"><?php echo htmlspecialchars(substr($art['prompt'], 0, 80)); ?>...</p>
                    <button class="btn-like" data-art-id="<?php echo $art['generation_id']; ?>">
                        <i class="far fa-heart"></i> Polub
                        <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                            <?php echo $art['likes_count'] ?? 0; ?>
                        </span>
                    </button>
                </div>
            </div>
        <?php endforeach;
        exit;
    }
}

$customPageTitle = 'AI Generated Art';
$extraStyles = [];

require_once 'includes/header.php';

// Get homepage data from database
try {
    $db = Database::getConnection();
    $heroIds = [1, 2, 3, 4];
    $placeholders = str_repeat('?,', count($heroIds) - 1) . '?';
    $stmt = $db->prepare("SELECT * FROM generated_arts WHERE generation_id IN ($placeholders) ORDER BY FIELD(generation_id, $placeholders)");
    $stmt->execute(array_merge($heroIds, $heroIds));
    $heroArts = $stmt->fetchAll();

    if (empty($heroArts)) {
        $stmt = $db->query("SELECT * FROM generated_arts ORDER BY RAND() LIMIT 4");
        $heroArts = $stmt->fetchAll();
    }

    $stmt = $db->query("SELECT * FROM generated_arts ORDER BY likes_count DESC LIMIT 6");
    $popularArts = $stmt->fetchAll();

    $stmt = $db->query("SELECT * FROM generated_arts ORDER BY created_at DESC LIMIT 6");
    $recentArts = $stmt->fetchAll();

    $stmt = $db->query("SELECT COUNT(*) as total FROM generated_arts");
    $totalArts = $stmt->fetch()['total'];

} catch (Exception $e) {
    $heroArts = $popularArts = $recentArts = [];
    $totalArts = 0;
}
?>
    
    <section class="hero">
        <div class="hero-content">
            <h1><span class="gradient-text">Imagine.</span> Describe. Materialize.</h1>
            <p class="hero-subtitle">Every great masterpiece begins as a whisper in the mind. Awake your inner artist
                with Dreamcast.</p>
            <div class="hero-actions">
                <a href="#generate" class="btn btn-primary">
                    <i class="fas fa-bolt"></i> Generate an image
                </a>
                <a href="gallery.php" class="btn btn-secondary">
                    <i class="fas fa-compass"></i> Get inspired
                </a>
            </div>
        </div>

        <div class="hero-preview">
            <div class="art-grid">
                <?php if (!empty($heroArts)): ?>
                    <?php foreach ($heroArts as $art): ?>
                        <div class="art-preview" data-art-id="<?php echo $art['generation_id']; ?>">
                            <?php if (file_exists($art['image_url']) || filter_var($art['image_url'], FILTER_VALIDATE_URL)): ?>
                                <img src="<?php echo htmlspecialchars($art['image_url']); ?>" alt="AI Art">
                            <?php else: ?>
                                <img src="assets/placeholder/art_<?php echo rand(1, 8); ?>.jpg" alt="AI Art">
                            <?php endif; ?>
                            <div class="art-overlay">
                                <button class="btn-like" data-art-id="<?php echo $art['generation_id']; ?>">
                                    <i class="far fa-heart"></i>
                                    <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                        <?php echo $art['likes_count'] ?? 0; ?>
                                    </span>
                                </button>
                                <button class="btn-view" onclick="openArtModal(<?php echo $art['generation_id']; ?>)">
                                    <i class="fas fa-expand"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                        <div class="art-preview" data-art-id="hero-placeholder-<?php echo $i; ?>">
                            <img src="assets/placeholder/art_<?php echo $i; ?>.jpg" alt="AI Art Preview">
                            <div class="art-overlay">
                                <button class="btn-like" data-art-id="hero-placeholder-<?php echo $i; ?>">
                                    <i class="far fa-heart"></i>
                                    <span class="like-count" data-art-id="hero-placeholder-<?php echo $i; ?>">
                                        <?php echo rand(10, 40); ?>
                                    </span>
                                </button>
                                <button class="btn-view" onclick="openArtModal(<?php echo $art['generation_id']; ?>)">
                                    <i class="fas fa-expand"></i>
                                </button>
                            </div>
                        </div>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section style="max-width: 1200px; margin: 4rem auto;">
        <blockquote style="text-align: center; font-size: 36px; text-wrap: balance; font-weight: 600; font-family: Inter; color: rgba(255,255,255,0.2)">
            “<span>Imagination</span> is more important than knowledge. Knowledge is limited. Imagination encircles the world.”
        </blockquote>
    </section>

    <section class="popular-arts">
        <div class="section-header">
            <h2><i class="fas fa-fire"></i> Most popular images</h2>
            <a href="gallery.php?sort=popular" class="see-all">
                See more <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="art-grid-expanded">
            <?php if (!empty($popularArts)): ?>
                <?php foreach ($popularArts as $index => $art): ?>
                    <div class="art-card">
                        <div class="popular-badge">
                            <i class="fas fa-fire"></i> Top <?php echo $index + 1; ?>
                        </div>
                        <?php if (file_exists($art['image_url']) || filter_var($art['image_url'], FILTER_VALIDATE_URL)): ?>
                            <img src="<?php echo htmlspecialchars($art['image_url']); ?>" alt="AI Art">
                        <?php else: ?>
                            <img src="assets/placeholder/art_<?php echo ($index % 6) + 1; ?>.jpg" alt="Popular AI Art">
                        <?php endif; ?>
                        <div class="art-card-info">
                            <div class="art-meta">
                                <span><?php echo date('d.m', strtotime($art['created_at'])); ?></span>
                                <?php if ($art['style']): ?>
                                    <span class="art-style"><?php echo htmlspecialchars($art['style']); ?></span>
                                <?php endif; ?>
                                <span class="art-likes">
                                    <i class="fas fa-heart"></i>
                                    <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                        <?php echo $art['likes_count'] ?? 0; ?>
                                    </span>
                                </span>
                            </div>
                            <p class="art-prompt">
                                <?php echo htmlspecialchars(substr($art['prompt'] ?? 'AI Generated Art', 0, 80)); ?>...
                            </p>
                            <button class="btn-like" data-art-id="<?php echo $art['generation_id']; ?>">
                                <i class="far fa-heart"></i> Like
                                <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                    <?php echo $art['likes_count'] ?? 0; ?>
                                </span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div class="art-card">
                        <div class="popular-badge">
                            <i class="fas fa-fire"></i> Top <?php echo $i; ?>
                        </div>
                        <img src="assets/placeholder/art_<?php echo $i; ?>.jpg" alt="AI Art generated by Dreamcast">
                        <div class="art-card-info">
                            <div class="art-meta">
                                <span><?php echo date('d.m'); ?></span>
                                <span
                                    class="art-style"><?php echo ['Photorealism', 'Fantastic', 'Illustration', '3D Render', 'Cinematic', 'Cyberpunk', 'Cartoon', 'Painting', 'Pixel art', 'Pop Art', 'Abstract'][$i - 1]; ?></span>
                                <span class="art-likes">
                                    <i class="fas fa-heart"></i>
                                    <span class="like-count" data-art-id="popular-placeholder-<?php echo $i; ?>">
                                        <?php echo rand(20, 85); ?>
                                    </span>
                                </span>
                            </div>
                            <p class="art-prompt">Example #<?php echo $i; ?></p>
                            <button class="btn-like" data-art-id="popular-placeholder-<?php echo $i; ?>">
                                <i class="far fa-heart"></i> Like
                                <span class="like-count" data-art-id="popular-placeholder-<?php echo $i; ?>">
                                    <?php echo rand(20, 85); ?>
                                </span>
                            </button>
                        </div>
                    </div>
                <?php endfor; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="recent-arts">
        <div class="section-header">
            <h2><i class="fas fa-clock"></i> Newest community images</h2>
            <a href="gallery.php" class="see-all">
                See all <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="art-grid-expanded">
            <?php if (!empty($recentArts)):
                foreach ($recentArts as $index => $art):
                    ?>
                    <div class="art-card">
                        <?php if (file_exists($art['image_url']) || filter_var($art['image_url'], FILTER_VALIDATE_URL)): ?>
                            <img src="<?php echo htmlspecialchars($art['image_url']); ?>" alt="AI Art">
                        <?php else: ?>
                            <img src="assets/placeholder/art_<?php echo ($index % 8) + 1; ?>.jpg" alt="AI Art">
                        <?php endif; ?>
                        <div class="art-card-info">
                            <div class="art-meta">
                                <span><?php echo date('d.m', strtotime($art['created_at'])); ?></span>
                                <?php if ($art['style']): ?>
                                    <span class="art-style"><?php echo htmlspecialchars($art['style']); ?></span>
                                <?php endif; ?>
                                <span class="art-likes">
                                    <i class="fas fa-heart"></i>
                                    <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                        <?php echo $art['likes_count'] ?? 0; ?>
                                    </span>
                                </span>
                            </div>
                            <p class="art-prompt"><?php echo htmlspecialchars(substr($art['prompt'], 0, 80)); ?>...</p>
                            <button class="btn-like" data-art-id="<?php echo $art['generation_id']; ?>">
                                <i class="far fa-heart"></i> Like
                                <span class="like-count" data-art-id="<?php echo $art['generation_id']; ?>">
                                    <?php echo $art['likes_count'] ?? 0; ?>
                                </span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; else: ?>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <div class="art-card">
                        <img src="assets/placeholder/art_<?php echo $i; ?>.jpg" alt="AI Art">
                        <div class="art-card-info">
                            <div class="art-meta">
                                <span><?php echo date('d.m'); ?></span>
                                <span
                                    class="art-style"><?php echo ['Photorealism', 'Fantastic', 'Illustration', '3D Render', 'Cinematic', 'Cyberpunk', 'Cartoon', 'Painting', 'Pixel art', 'Pop Art', 'Abstract'][$i - 1]; ?></span>
                                <span class="art-likes">
                                    <i class="fas fa-heart"></i>
                                    <span class="like-count" data-art-id="recent-placeholder-<?php echo $i; ?>">
                                        <?php echo rand(5, 45); ?>
                                    </span>
                                </span>
                            </div>
                            <p class="art-prompt">Example #<?php echo $i; ?></p>
                            <button class="btn-like" data-art-id="recent-placeholder-<?php echo $i; ?>">
                                <i class="far fa-heart"></i> Like
                                <span class="like-count" data-art-id="recent-placeholder-<?php echo $i; ?>">
                                    <?php echo rand(5, 45); ?>
                                </span>
                            </button>
                        </div>
                    </div>
                <?php endfor; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="generator" id="generate">
        <div class="section-header col">
            <h2><i class="fas fa-bolt"></i> Generate your image</h2>
            <p>Type in the description, choose style & create your unique masterpiece.</p>
        </div>

        <?php
        $cfManager = new CloudflareAIManager();
        $userLimits = $cfManager->getUserLimits($_SESSION['user_id'] ?? 'anonymous');
        if ($userLimits['next_generation'] > 0): ?>
            <div class="next-generation-info">
                <i class="fas fa-clock"></i>
                <span>Due to API limits, free accounts are limited to 1 generation every 10 minutes. Next generation will be
                    available in: <strong><?php echo $userLimits['next_generation']; ?>
                        minutes</strong></span>
            </div>
        <?php else: ?>

            <div class="generator-container">
                <div class="prompt-input">
                    <textarea id="art-prompt" placeholder="Describe what you're thinking of..." rows="4"></textarea>

                    <div class="style-options">
                        <h4>Choose style:</h4>
                        <div class="style-buttons">
                            <?php
                            $styles = ['Photorealism', 'Fantastic', 'Illustration', '3D Render', 'Cinematic', 'Cyberpunk', 'Cartoon', 'Painting', 'Pixel art', 'Pop Art', 'Abstract'];
                            foreach ($styles as $style):
                                ?>
                                <button class="style-btn" data-style="<?php echo strtolower($style); ?>">
                                    <?php echo $style; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="generator-limit-info">
                        <div class="limit-header">
                            <h4><i class="fas fa-hourglass-half"></i> Your daily limit</h4>
                            <div class="limit-badge">
                                <?php echo $userLimits['remaining']; ?>/<?php echo $userLimits['daily_limit']; ?> left
                            </div>
                        </div>
                        <div class="limit-progress">
                            <div class="progress-bar">
                                <div class="progress-fill"
                                    style="width: <?php echo ($userLimits['used_today'] / $userLimits['daily_limit']) * 100; ?>%">
                                </div>
                            </div>
                            <div class="limit-stats">
                                <span>Used:
                                    <?php echo $userLimits['used_today']; ?>/<?php echo $userLimits['daily_limit']; ?></span>
                                <span>Left: <strong><?php echo $userLimits['remaining']; ?></strong></span>
                            </div>
                        </div>

                        <div class="prompt-actions">
                            <button class="btn btn-secondary" id="random-prompt">
                                <i class="fas fa-dice"></i> Random inspiration
                            </button>
                            <button class="btn btn-primary" id="submit-prompt">
                                <i class="fas fa-magic"></i> Generate now
                            </button>
                        </div>
                    </div>
                </div>

                <div id="generation-result">
                    <div class="result-placeholder">
                        <i class="fas fa-robot"></i>
                        <p>Your art will appear here.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="how-it-works">
        <div class="section-header">
            <h2><i class="fas fa-question-circle"></i> How it works?</h2>
        </div>
        
        <div class="steps-grid">
            <div class="step">
                <div class="step-number">1</div>
                <h3>Describe your art</h3>
                <p>Type in detailed description using natural language.</p>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <h3>AI will generate it</h3>
                <p>System is using AI model to create your art within 15-30 seconds.</p>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <h3>Save or share</h3>
                <p>You can download the image or share it with your friends.</p>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script>
        window.userId = '<?php echo $_SESSION["user_id"] ?? "anonymous"; ?>';
    </script>
    <script src="js/generator.js"></script>

</body>
</html>