<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['studentname'])) {
    header("Location: index.php");
    exit();
}

// Include database connection
require_once 'database.php';
require_once 'weather_config.php';

// Get user information
$studentname = $_SESSION['studentname'];
$email = $_SESSION['email'];
$registry_date = $_SESSION['registry_date'];

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Get weather data using the configuration
$api_key = WEATHER_API_KEY;
$city = DEFAULT_CITY;
$units = WEATHER_UNITS;

// Get weather data
$current_weather = getWeatherData($city, $api_key, $units);
$forecast_data = getForecastData($city, $api_key, $units);

// Process forecast data
$daily_forecasts = processForecastData($forecast_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weather Widget - IETI College</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="weather.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <a href="dashboard.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
    
    <form method="POST" style="display: inline;">
        <button type="submit" name="logout" class="logout-button">
            <i class="fas fa-sign-out-alt"></i> Logout
        </button>
    </form>
    
    <div class="weather-container">
        <?php if ($current_weather && isset($current_weather['main'])): ?>
            <div class="weather-header">
                <h2><?php echo htmlspecialchars($current_weather['name'] . ', ' . $current_weather['sys']['country']); ?></h2>
            </div>
            
            <?php 
            // Find today's forecast from the daily forecasts
            $today_forecast = null;
            $today_name = date('D'); // Current day name (Mon, Tue, etc.)
            
            if (!empty($daily_forecasts)) {
                foreach ($daily_forecasts as $forecast) {
                    $forecast_day = getDayName($forecast['dt'], $forecast['_tz'] ?? 0);
                    if ($forecast_day === $today_name) {
                        $today_forecast = $forecast;
                        break;
                    }
                }
            }
            
            // Use today's forecast if available, otherwise fall back to current weather
            $display_weather = $today_forecast ?: $current_weather;
            $is_forecast = $today_forecast !== null;
            ?>
            
            <div class="current-weather">
                <div class="weather-main">
                    <div class="weather-icon">
                        <img src="<?php echo getWeatherIconUrl($display_weather['weather'][0]['icon'], '4x'); ?>" alt="icon" width="80" height="80" />
                    </div>
                    <div class="weather-info">
                        <h1><?php echo round($display_weather['main']['temp']); ?>°c</h1>
                        <p><?php echo htmlspecialchars($display_weather['weather'][0]['description']); ?></p>
                        <div class="showing-label" data-mode="<?php echo $is_forecast ? 'forecast' : 'current'; ?>"><?php echo $is_forecast ? $today_name : 'Now'; ?></div>
                    </div>
                </div>
                
                <div class="weather-details">
                    <div><strong>Wind:</strong> <?php echo isset($display_weather['wind']['speed']) ? round($display_weather['wind']['speed'] * 3.6) : 0; ?> kmph</div>
                    <div><strong>Humidity:</strong> <?php echo isset($display_weather['main']['humidity']) ? (int)$display_weather['main']['humidity'] : 0; ?>%</div>
                </div>
            </div>
            
            <div style="text-align:center; padding: 0 20px 10px 20px;">
                <button type="button" class="back-to-current" style="display:none; background: rgba(255,255,255,0.2); color:#000; border:none; padding:6px 12px; border-radius:16px; cursor:pointer;">Back to Today</button>
            </div>
            
            <?php if (!empty($daily_forecasts)): ?>
                <div class="forecast">
                    <div class="forecast-grid">
                        <?php foreach ($daily_forecasts as $forecast): ?>
                            <div class="forecast-day"
                                data-temp="<?php echo round($forecast['main']['temp']); ?>"
                                data-desc="<?php echo htmlspecialchars($forecast['weather'][0]['description']); ?>"
                                data-icon="<?php echo htmlspecialchars($forecast['weather'][0]['icon']); ?>"
                                data-windkmh="<?php echo isset($forecast['wind']['speed']) ? round($forecast['wind']['speed'] * 3.6) : 0; ?>"
                                data-humidity="<?php echo isset($forecast['main']['humidity']) ? (int)$forecast['main']['humidity'] : 0; ?>"
                                data-dayname="<?php echo getDayName($forecast['dt'], $forecast['_tz'] ?? 0); ?>"
                            >
                                <div class="forecast-day-name"><?php echo getDayName($forecast['dt'], $forecast['_tz'] ?? 0); ?></div>
                                <div class="forecast-icon">
                                    <img src="<?php echo getWeatherIconUrl($forecast['weather'][0]['icon']); ?>" alt="icon" width="36" height="36" />
                                </div>
                                <div class="forecast-temp"><?php echo round($forecast['main']['temp']); ?> °c</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Unable to load weather data</h3>
                <p>Please check your API key and internet connection.</p>
                <p><small>Configure your API key in weather_config.php</small></p>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="weather.js?v=<?php echo filemtime('weather.js'); ?>"></script>
</body>
</html>