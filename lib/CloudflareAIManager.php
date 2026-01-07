<?php
class CloudflareAIManager
{
    private $apiToken;
    private $accountId;
    private $db;

    public function __construct()
    {
        $this->apiToken = getenv('CLOUDFLARE_API_TOKEN');
        $this->accountId = getenv('CLOUDFLARE_ACCOUNT_ID');

        if (!$this->apiToken || !$this->accountId) {
            throw new Exception('❌ Cloudflare API credentials not configured. Check your .env file.');
        }
    }

private function getDB()
{
    if (!$this->db) {
        $configPath = dirname(__DIR__) . '/config/database.php';
        
        if (!file_exists($configPath)) {
            $configPath = $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
            
            if (!file_exists($configPath)) {
                throw new Exception('Nie znaleziono config/database.php');
            }
        }
        
        require_once $configPath;
        $this->db = Database::getConnection();
    }
    
    return $this->db;
}   

    /* Generate and save image */
    public function generateAndSaveImage($prompt, $style = 'digital art', $userId = 'anonymous')
    {
        $model = '@cf/stabilityai/stable-diffusion-xl-base-1.0';
        $fullPrompt = $prompt . ', ' . $style . ' style, high quality, detailed';

        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/ai/run/{$model}";
        $data = ['prompt' => $fullPrompt];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: ' . 'application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_TIMEOUT => 90
        ]);

        $imageBinary = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($imageBinary === false) {
            $error = curl_error($ch);
            throw new Exception("Cloudflare API error: {$error}");
        }

        if ($httpCode !== 200) {
            throw new Exception("Cloudflare API HTTP {$httpCode}");
        }

        // Check if the file is PNG
        if (strlen($imageBinary) < 8 || substr($imageBinary, 0, 8) !== "\x89PNG\x0d\x0a\x1a\x0a") {
            throw new Exception('Cloudflare zwrócił nieprawidłowe dane');
        }

        // Save the file
        $artId = 'art_' . time() . '_' . substr(md5($prompt . $userId), 0, 8);
        $filename = $artId . '.png';
        $projectRoot = dirname(__DIR__);
        $assetsDir = $projectRoot . '/assets/generated/';
        $webPath = 'assets/generated/' . $filename;

        if (!is_dir($assetsDir)) {
            if (!mkdir($assetsDir, 0755, true)) {
                throw new Exception('❌ Nie udało się utworzyć katalogu');
            }
        }

        $filepath = $assetsDir . $filename;
        if (file_put_contents($filepath, $imageBinary) === false) {
            throw new Exception('❌ Nie udało się zapisać pliku');
        }

        return [
            'art_id' => $artId,
            'web_path' => $webPath,
            'filepath' => $filepath
        ];
    }

    public function getGlobalStats()
    {
        $db = $this->getDB();
        $today = date('Y-m-d');

        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_today,
                COUNT(DISTINCT user_id) as unique_users_today
            FROM api_usage 
            WHERE DATE(used_at) = ? AND service = 'cloudflare_ai'
        ");
        $stmt->execute([$today]);
        $result = $stmt->fetch();

        $stmt = $db->query("
        SELECT COUNT(DISTINCT user_id) as unique_users_total
        FROM api_usage 
        WHERE service = 'cloudflare_ai'
    ");
        $allResult = $stmt->fetch();

        return [
            'total_today' => $result['total_today'] ?? 0,
            'unique_users_today' => $result['unique_users_today'] ?? 0,
            'unique_users_total' => $allResult['unique_users_total'] ?? 0
        ];
    }

    public function getUserLimits($userId)
    {
        $db = $this->getDB();
        $today = date('Y-m-d');
        $dailyLimit = 10;

        $stmt = $db->prepare("
            SELECT COUNT(*) as used_today,
                   MAX(used_at) as last_used
            FROM api_usage 
            WHERE user_id = ? AND DATE(used_at) = ? AND service = 'cloudflare_ai'
        ");
        $stmt->execute([$userId, $today]);
        $result = $stmt->fetch();

        $usedToday = $result['used_today'] ?? 0;
        $lastUsed = $result['last_used'] ?? null;

        $nextGeneration = 0;
        if ($lastUsed) {
            $lastTime = strtotime($lastUsed);
            $nextAvailable = $lastTime + (10 * 60);
            $nextGeneration = max(0, ceil(($nextAvailable - time()) / 60));
        }

        return [
            'used_today' => $usedToday,
            'daily_limit' => $dailyLimit,
            'remaining' => $dailyLimit - $usedToday,
            'next_generation' => $nextGeneration
        ];
    }

    public function canGenerate($userId)
    {
        $db = $this->getDB();
        $today = date('Y-m-d');

        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM api_usage 
            WHERE user_id = ? AND DATE(used_at) = ? AND service = 'cloudflare_ai'
        ");
        $stmt->execute([$userId, $today]);
        $result = $stmt->fetch();

        $usedToday = $result['count'] ?? 0;
        $dailyLimit = 10;

        return $usedToday < $dailyLimit;
    }

    public function recordApiUsage($userId)
    {
        $db = $this->getDB();
        $stmt = $db->prepare("
            INSERT INTO api_usage (user_id, service, used_at) 
            VALUES (?, 'cloudflare_ai', NOW())
        ");
        return $stmt->execute([$userId]);
    }
}
?>