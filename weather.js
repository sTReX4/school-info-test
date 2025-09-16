// Weather Widget JavaScript

document.addEventListener('DOMContentLoaded', function() {
    initializeWeatherWidget();
});

function initializeWeatherWidget() {
    // Auto-refresh weather data every 10 minutes
    setInterval(function() {
        refreshWeatherData();
    }, 600000); // 10 minutes
    
    // Add interactive animations
    addWeatherAnimations();
    
    // Add click handlers for forecast days
    addForecastInteractions();
    
    // Initialize loading state if needed
    handleLoadingState();
}

function addWeatherAnimations() {
    const forecastDays = document.querySelectorAll('.forecast-day');
    
    forecastDays.forEach(day => {
        day.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.2)';
        });
        
        day.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
    
    // Add hover effect to weather icon
    const weatherIcon = document.querySelector('.weather-icon i');
    if (weatherIcon) {
        weatherIcon.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        
        weatherIcon.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    }
}

function addForecastInteractions() {
    const forecastDays = document.querySelectorAll('.forecast-day');
    
    forecastDays.forEach(day => {
        day.addEventListener('click', function() {
            // Add visual feedback for click
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'translateY(-5px)';
            }, 150);
            
            // You can add more detailed forecast view here
            showForecastDetails(this);
        });
    });
}

function showForecastDetails(forecastElement) {
    // Extract forecast data from the element
    const dayName = forecastElement.querySelector('.forecast-day-name').textContent;
    const temperature = forecastElement.querySelector('.forecast-temp').textContent;
    const icon = forecastElement.querySelector('.forecast-icon i').className;
    
    // Create a simple tooltip or modal (you can enhance this)
    const tooltip = document.createElement('div');
    tooltip.className = 'forecast-tooltip';
    tooltip.innerHTML = `
        <div class="tooltip-content">
            <h4>${dayName}</h4>
            <p>Temperature: ${temperature}</p>
            <i class="${icon}"></i>
        </div>
    `;
    
    // Style the tooltip
    tooltip.style.cssText = `
        position: absolute;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 10px;
        border-radius: 8px;
        z-index: 1000;
        font-size: 12px;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.3s ease;
    `;
    
    document.body.appendChild(tooltip);
    
    // Position tooltip
    const rect = forecastElement.getBoundingClientRect();
    tooltip.style.left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
    
    // Show tooltip
    setTimeout(() => {
        tooltip.style.opacity = '1';
    }, 10);
    
    // Remove tooltip after 3 seconds
    setTimeout(() => {
        tooltip.style.opacity = '0';
        setTimeout(() => {
            if (tooltip.parentNode) {
                tooltip.parentNode.removeChild(tooltip);
            }
        }, 300);
    }, 3000);
}

function refreshWeatherData() {
    // Show loading indicator
    showLoadingIndicator();
    
    // Reload the page to get fresh data
    setTimeout(() => {
        window.location.reload();
    }, 1000);
}

function showLoadingIndicator() {
    const container = document.querySelector('.weather-container');
    if (container) {
        const loadingOverlay = document.createElement('div');
        loadingOverlay.className = 'loading-overlay';
        loadingOverlay.innerHTML = `
            <div class="loading">
                <i class="fas fa-spinner"></i>
                <p>Updating weather data...</p>
            </div>
        `;
        container.style.position = 'relative';
        container.appendChild(loadingOverlay);
    }
}

function handleLoadingState() {
    // Check if we're in a loading state and handle accordingly
    const loadingElements = document.querySelectorAll('.loading');
    loadingElements.forEach(element => {
        // Add pulsing animation
        element.style.animation = 'pulse 2s infinite';
    });
}

// Add CSS for pulse animation
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
    
    .forecast-tooltip {
        position: absolute;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 10px;
        border-radius: 8px;
        z-index: 1000;
        font-size: 12px;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .tooltip-content {
        text-align: center;
    }
    
    .tooltip-content h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
    }
    
    .tooltip-content p {
        margin: 0 0 5px 0;
        font-size: 12px;
    }
    
    .tooltip-content i {
        font-size: 16px;
        color: #87CEEB;
    }
`;
document.head.appendChild(style);

// Error handling
window.addEventListener('error', function(e) {
    console.error('Weather widget error:', e.error);
    // You can add user-friendly error messages here
});

// Handle network errors
window.addEventListener('online', function() {
    console.log('Network connection restored');
    // Optionally refresh weather data when connection is restored
});

window.addEventListener('offline', function() {
    console.log('Network connection lost');
    // Show offline message
    showOfflineMessage();
});

function showOfflineMessage() {
    const container = document.querySelector('.weather-container');
    if (container && !document.querySelector('.offline-message')) {
        const offlineMessage = document.createElement('div');
        offlineMessage.className = 'offline-message';
        offlineMessage.innerHTML = `
            <div style="text-align: center; padding: 10px; background: rgba(255, 107, 107, 0.2); border-radius: 8px; margin: 10px;">
                <i class="fas fa-wifi" style="margin-right: 5px;"></i>
                <span>No internet connection</span>
            </div>
        `;
        container.appendChild(offlineMessage);
    }
}

// Utility functions
function formatTemperature(temp) {
    return Math.round(temp) + '°c';
}

function formatWindSpeed(speed) {
    return Math.round(speed * 3.6) + ' kmph';
}

function formatPressure(pressure) {
    return pressure + ' mb';
}

// Export functions for potential use in other scripts
window.WeatherWidget = {
    refreshWeatherData,
    showForecastDetails,
    formatTemperature,
    formatWindSpeed,
    formatPressure
};
