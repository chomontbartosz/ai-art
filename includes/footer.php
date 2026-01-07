<footer>
    <div class="footer-content">
        <div class="footer-section">
            <a href="index.php" class="logo">
                <i class="fas fa-wand-magic-sparkles"></i>
                <span>Dreamcast</span>
            </a>
            <p>Awake your inner artist with AI.</p>
        </div>

        <div class="footer-section">
            <h4>Browse</h4>
            <div class="footer-links">
                <a href="index.php">Home</a>
                <a href="gallery.php">Showcase</a>
                <a href="my-room.php">My Workshop</a>
            </div>
        </div>

        <div class="footer-section">
            <h4>Your daily generation limit</h4>
            <div class="footer-stats">
                <?php
                $cfManager = new CloudflareAIManager();
                $globalStats = $cfManager->getGlobalStats();
                $userLimits = $cfManager->getUserLimits($_SESSION['user_id'] ?? 'anonymous');
                ?>
                <div class="footer-stat">
                    <span class="stat-label">Used today:</span>
                    <span class="stat-value">
                        <?php echo $userLimits['used_today']; ?>/<?php echo $userLimits['daily_limit']; ?>
                    </span>
                </div>
                <?php if ($userLimits['next_generation'] > 0): ?>
                    <div class="footer-stat">
                        <span class="stat-label">Available in:</span>
                        <span class="stat-value"><?php echo $userLimits['next_generation']; ?> min</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>© <?php echo date('Y'); ?> Dreamcast - All right reserved by <a href="https://bartosz.space" style="color: rgb(140, 125, 175);">bartosz.space</a></p>
    </div>
</footer>

<?php include 'includes/modal.php'; ?>

<script src="js/likes.js"></script>