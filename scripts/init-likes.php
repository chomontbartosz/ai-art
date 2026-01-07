<?php
require_once '../config/database.php';

echo "<h1>Inicjalizacja systemu like'ów</h1>";
echo "<p>Ten skrypt dodaje placeholdery do bazy i ustawia losowe like'i.</p>";

try {
    $db = Database::getConnection();
    
    // 1. Sprawdź czy tabele istnieją
    $tables = ['generated_arts', 'art_likes'];
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->fetch()) {
            echo "<p>✅ Tabela <strong>$table</strong> istnieje</p>";
        } else {
            echo "<p style='color: red;'>❌ Tabela <strong>$table</strong> NIE istnieje!</p>";
            echo "<p>Uruchom plik SQL z folderu scripts/</p>";
            exit;
        }
    }
    
    // 2. Dodaj placeholdery jeśli nie istnieją
    echo "<h3>Dodawanie placeholderów do bazy...</h3>";
    
    $placeholders = [
        [
            'prompt' => 'Cyberpunk city at night with neon lights',
            'style' => 'Cyberpunk',
            'image_url' => 'assets/placeholder/art_1.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Fantasy dragon flying over mountains',
            'style' => 'Fantasy',
            'image_url' => 'assets/placeholder/art_2.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Surreal landscape with floating islands',
            'style' => 'Surrealizm',
            'image_url' => 'assets/placeholder/art_3.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Renaissance portrait of a noblewoman',
            'style' => 'Renesans',
            'image_url' => 'assets/placeholder/art_4.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Impressionist sunset over lake',
            'style' => 'Impressionizm',
            'image_url' => 'assets/placeholder/art_5.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Minimalist geometric composition',
            'style' => 'Minimalizm',
            'image_url' => 'assets/placeholder/art_6.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Steampunk airship in the clouds',
            'style' => 'Steampunk',
            'image_url' => 'assets/placeholder/art_7.jpg',
            'likes' => rand(20, 80)
        ],
        [
            'prompt' => 'Anime character in futuristic city',
            'style' => 'Anime',
            'image_url' => 'assets/placeholder/art_8.jpg',
            'likes' => rand(20, 80)
        ]
    ];
    
    $added = 0;
    foreach ($placeholders as $index => $placeholder) {
        // Sprawdź czy już istnieje
        $stmt = $db->prepare("SELECT generation_id FROM generated_arts WHERE image_url = ?");
        $stmt->execute([$placeholder['image_url']]);
        
        if (!$stmt->fetch()) {
            $stmt = $db->prepare("
                INSERT INTO generated_arts 
                (prompt, style, image_url, likes_count, created_at, model_used) 
                VALUES (?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY), 'placeholder')
            ");
            
            $daysAgo = 7 - $index; // Różne daty dla różnorodności
            $stmt->execute([
                $placeholder['prompt'],
                $placeholder['style'],
                $placeholder['image_url'],
                $placeholder['likes'],
                $daysAgo
            ]);
            
            $added++;
            echo "<p>✅ Dodano placeholder #" . ($index + 1) . " z " . $placeholder['likes'] . " like'ami</p>";
        } else {
            echo "<p>⏭️ Placeholder #" . ($index + 1) . " już istnieje</p>";
        }
    }
    
    // 3. Ustaw losowe like'i dla wszystkich dzieł
    echo "<h3>Aktualizacja like'ów...</h3>";
    
    $stmt = $db->prepare("
        UPDATE generated_arts 
        SET likes_count = FLOOR(RAND() * 60) + 20 
        WHERE likes_count < 20 OR likes_count > 80
    ");
    $stmt->execute();
    $updated = $stmt->rowCount();
    
    echo "<p>✅ Zaktualizowano $updated dzieł</p>";
    
    // 4. Wyświetl podsumowanie
    $stmt = $db->query("SELECT COUNT(*) as total, SUM(likes_count) as total_likes FROM generated_arts");
    $stats = $stmt->fetch();
    
    $stmt = $db->query("SELECT COUNT(*) as likes FROM art_likes");
    $likeStats = $stmt->fetch();
    
    echo "<h2 style='color: green; margin-top: 2rem;'>✅ Inicjalizacja zakończona!</h2>";
    echo "<div style='background: #1e293b; padding: 1.5rem; border-radius: 10px; margin-top: 1rem;'>";
    echo "<p><strong>Podsumowanie:</strong></p>";
    echo "<ul>";
    echo "<li>Łącznie dzieł: {$stats['total']}</li>";
    echo "<li>Łącznie like'ów: {$stats['total_likes']}</li>";
    echo "<li>Średnio na dzieło: " . round($stats['total_likes'] / max(1, $stats['total']), 1) . "</li>";
    echo "<li>Polubień w tabeli art_likes: {$likeStats['likes']}</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p style='margin-top: 2rem;'><a href='../index.php' class='btn'>🏠 Wróć do strony głównej</a></p>";
    
} catch (Exception $e) {
    echo "<div style='background: #fee; padding: 1.5rem; border-radius: 10px; border: 2px solid #f00; margin-top: 1rem;'>";
    echo "<h3 style='color: red;'>❌ Błąd:</h3>";
    echo "<pre style='background: #fff; padding: 1rem; border-radius: 5px;'>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "</div>";
}
?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #0f172a;
    color: #e2e8f0;
    padding: 2rem;
    max-width: 800px;
    margin: 0 auto;
}

h1, h2, h3 {
    color: #fff;
    margin-top: 2rem;
}

.btn {
    display: inline-block;
    padding: 0.75rem 1.5rem;
    background: #6366f1;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: all 0.3s ease;
}

.btn:hover {
    background: #4f46e5;
    transform: translateY(-2px);
}
</style>