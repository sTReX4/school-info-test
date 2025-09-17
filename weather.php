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
    <a href="announcement.php" class="announcements-button">
        <i class="fas fa-bullhorn"></i> Announcements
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
            
            <div class="current-weather">
                <div class="weather-main">
                    <div class="weather-icon">
                        <i class="<?php echo getWeatherIconClass($current_weather['weather'][0]['icon']); ?>"></i>
                    </div>
                    <div class="weather-info">
                        <h1><?php echo round($current_weather['main']['temp']); ?>°c</h1>
                        <p><?php echo htmlspecialchars($current_weather['weather'][0]['description']); ?></p>
                    </div>
                </div>
                
                <div class="weather-details">
                    <div><strong>Wind:</strong> <?php echo round($current_weather['wind']['speed'] * 3.6); ?> kmph</div>
                    <div><strong>Precip:</strong> <?php echo isset($current_weather['rain']['1h']) ? $current_weather['rain']['1h'] : '0'; ?> mm</div>
                    <div><strong>Pressure:</strong> <?php echo $current_weather['main']['pressure']; ?> mb</div>
                </div>
            </div>
            
            <?php if (!empty($daily_forecasts)): ?>
                <div class="forecast">
                    <div class="forecast-grid">
                        <?php foreach ($daily_forecasts as $forecast): ?>
                            <div class="forecast-day">
                                <div class="forecast-day-name"><?php echo getDayName($forecast['dt']); ?></div>
                                <div class="forecast-icon">
                                    <i class="<?php echo getWeatherIconClass($forecast['weather'][0]['icon']); ?>"></i>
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
    
    <script src="weather.js"></script>
</body>
</html>