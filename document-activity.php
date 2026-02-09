<?php
/**
 * API endpoint to fetch document activity data based on date range (Optimized)
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDBConnection();
    $range = $_GET['range'] ?? '7days';
    
    // Use cached stored procedure for better performance
    $stmt = $pdo->prepare("CALL GetDocumentActivity(?)");
    $stmt->execute([$range]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && isset($result['cache_data'])) {
        $data = json_decode($result['cache_data'], true);
        
        // Ensure data structure matches expected format
        if (isset($data['success']) && $data['success']) {
            echo json_encode([
                'success' => true,
                'data' => $data['data'] ?? [],
                'description' => $data['description'] ?? 'Data loaded',
                'cached' => true
            ]);
        } else {
            throw new Exception('Invalid data format in cache');
        }
    } else {
        throw new Exception('No cached data available');
    }
    
} catch (Exception $e) {
    // Fallback to direct query if cache fails
    try {
        $pdo = getDBConnection();
        $range = $_GET['range'] ?? '7days';
        
        // Determine the date range and grouping
        switch ($range) {
            case 'today':
                $dateCondition = "DATE(upload_date) = CURDATE()";
                $groupBy = "HOUR(upload_date)";
                $dateFormat = "%H:00";
                $description = "Today's activity";
                break;
                
            case '7days':
                $dateCondition = "upload_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $groupBy = "DATE(upload_date)";
                $dateFormat = "%m/%d";
                $description = "Last 7 days overview";
                break;
                
            case '30days':
                $dateCondition = "upload_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                $groupBy = "DATE(upload_date)";
                $dateFormat = "%m/%d";
                $description = "Last 30 days overview";
                break;
                
            case '12weeks':
                $dateCondition = "upload_date >= DATE_SUB(NOW(), INTERVAL 12 WEEK)";
                $groupBy = "DATE_FORMAT(upload_date, '%Y-%u')"; // Year and week number
                $dateFormat = "Week %u";
                $description = "Last 12 weeks overview";
                break;
                
            case '6months':
                $dateCondition = "upload_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
                $groupBy = "DATE_FORMAT(upload_date, '%Y-%m')";
                $dateFormat = "%b %Y";
                $description = "Last 6 months overview";
                break;
                
            case '12months':
                $dateCondition = "upload_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)";
                $groupBy = "DATE_FORMAT(upload_date, '%Y-%m')";
                $dateFormat = "%b %Y";
                $description = "Last 12 months overview";
                break;
                
            default:
                $dateCondition = "upload_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $groupBy = "DATE(upload_date)";
                $dateFormat = "%m/%d";
                $description = "Last 7 days overview";
        }
        
        // Build the query based on the range
        if ($range === 'today') {
            $query = "SELECT 
                        DATE_FORMAT(upload_date, '$dateFormat') as label,
                        COUNT(*) as count
                     FROM documents 
                     WHERE $dateCondition
                     GROUP BY $groupBy
                     ORDER BY upload_date ASC";
        } elseif ($range === '12weeks') {
            $query = "SELECT 
                        CONCAT('Week ', WEEK(upload_date)) as label,
                        COUNT(*) as count
                     FROM documents 
                     WHERE $dateCondition
                     GROUP BY $groupBy, YEAR(upload_date)
                     ORDER BY MIN(upload_date) ASC";
        } else {
            $query = "SELECT 
                        DATE_FORMAT(upload_date, '$dateFormat') as label,
                        COUNT(*) as count
                     FROM documents 
                     WHERE $dateCondition
                     GROUP BY $groupBy
                     ORDER BY upload_date ASC";
        }
        
        $stmt = $pdo->query($query);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no data, provide empty data with appropriate labels
        if (empty($data)) {
            $data = [];
            // Add some default empty data points based on range
            switch ($range) {
                case 'today':
                    for ($hour = 0; $hour < 24; $hour++) {
                        $data[] = ['label' => sprintf('%02d:00', $hour), 'count' => 0];
                    }
                    break;
                case '7days':
                    for ($i = 6; $i >= 0; $i--) {
                        $data[] = ['label' => date('m/d', strtotime("-$i days")), 'count' => 0];
                    }
                    break;
                case '30days':
                    for ($i = 29; $i >= 0; $i--) {
                        $data[] = ['label' => date('m/d', strtotime("-$i days")), 'count' => 0];
                    }
                    break;
                case '12weeks':
                    for ($i = 11; $i >= 0; $i--) {
                        $data[] = ['label' => "Week " . (date('W') - $i), 'count' => 0];
                    }
                    break;
                case '6months':
                case '12months':
                    $months = $range === '6months' ? 6 : 12;
                    for ($i = $months - 1; $i >= 0; $i--) {
                        $data[] = ['label' => date('M Y', strtotime("-$i months")), 'count' => 0];
                    }
                    break;
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $data,
            'description' => $description,
            'cached' => false
        ]);
        
    } catch (Exception $fallbackError) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'fallback_error' => $fallbackError->getMessage()
        ]);
    }
}
?>
