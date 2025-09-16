<?php
// Weather API Configuration
// Replace 'YOUR_API_KEY_HERE' with your actual OpenWeatherMap API key

// OpenWeatherMap API Key - Get yours from https://home.openweathermap.org/api_keys
define('WEATHER_API_KEY', '4f4c0bf7b711cdb4cdfee19102edf3c2');

// Default city for weather display
define('DEFAULT_CITY', 'San Pedro, Laguna');

// Units: 'metric' for Celsius, 'imperial' for Fahrenheit, 'kelvin' for Kelvin
define('WEATHER_UNITS', 'metric');

// API endpoints
define('CURRENT_WEATHER_URL', 'http://api.openweathermap.org/data/2.5/weather');
define('FORECAST_URL', 'http://api.openweathermap.org/data/2.5/forecast');

// Cache settings (in seconds)
define('WEATHER_CACHE_TIME', 600); // 10 minutes

// Error messages
define('API_KEY_ERROR', 'Please configure your OpenWeatherMap API key in weather_config.php');
define('NETWORK_ERROR', 'Unable to connect to weather service. Please check your internet connection.');
define('INVALID_CITY_ERROR', 'City not found. Please check the city name.');

// Function to get weather data
function getWeatherData($city, $api_key, $units) {
    $encoded_city = urlencode($city);
    $url = CURRENT_WEATHER_URL . "?q={$encoded_city}&appid={$api_key}&units={$units}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response === false || $http_code !== 200) {
        return null;
    }
    
    return json_decode($response, true);
}

// Function to get 5-day forecast
function getForecastData($city, $api_key, $units) {
    $encoded_city = urlencode($city);
    $url = FORECAST_URL . "?q={$encoded_city}&appid={$api_key}&units={$units}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response === false || $http_code !== 200) {
        return null;
    }
    
    return json_decode($response, true);
}

// Function to get weather icon class
function getWeatherIconClass($weather_code) {
    $icons = [
        '01d' => 'fas fa-sun', // clear sky day
        '01n' => 'fas fa-moon', // clear sky night
        '02d' => 'fas fa-cloud-sun', // few clouds day
        '02n' => 'fas fa-cloud-moon', // few clouds night
        '03d' => 'fas fa-cloud', // scattered clouds
        '03n' => 'fas fa-cloud',
        '04d' => 'fas fa-cloud', // broken clouds
        '04n' => 'fas fa-cloud',
        '09d' => 'fas fa-cloud-rain', // shower rain
        '09n' => 'fas fa-cloud-rain',
        '10d' => 'fas fa-cloud-sun-rain', // rain day
        '10n' => 'fas fa-cloud-moon-rain', // rain night
        '11d' => 'fas fa-bolt', // thunderstorm
        '11n' => 'fas fa-bolt',
        '13d' => 'fas fa-snowflake', // snow
        '13n' => 'fas fa-snowflake',
        '50d' => 'fas fa-smog', // mist
        '50n' => 'fas fa-smog'
    ];
    
    return isset($icons[$weather_code]) ? $icons[$weather_code] : 'fas fa-cloud';
}

// Function to format day name
function getDayName($timestamp) {
    return date('D', $timestamp);
}

// Function to process forecast data for 5 days
function processForecastData($forecast_data) {
    if (!$forecast_data || !isset($forecast_data['list'])) {
        return [];
    }
    
    $daily_forecasts = [];
    $processed_days = [];
    
    foreach ($forecast_data['list'] as $forecast) {
        $date = date('Y-m-d', $forecast['dt']);
        
        // Only take one forecast per day (around noon if available)
        if (!isset($processed_days[$date]) && date('H', $forecast['dt']) >= 12) {
            $daily_forecasts[] = $forecast;
            $processed_days[$date] = true;
            
            if (count($daily_forecasts) >= 5) {
                break;
            }
        }
    }
    
    return $daily_forecasts;
}
?>
