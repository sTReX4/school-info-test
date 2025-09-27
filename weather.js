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
    const backBtn = document.querySelector('.back-to-current');
    const showingLabel = document.querySelector('.showing-label');
    
    console.log('Found forecast days:', forecastDays.length);
    console.log('Found back button:', !!backBtn);
    console.log('Found showing label:', !!showingLabel);
    
    forecastDays.forEach((day, index) => {
        console.log(`Setting up click handler for day ${index}`);
        day.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Day clicked:', this.getAttribute('data-dayname'));
            
            // Add visual feedback for click
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'translateY(-5px)';
            }, 150);

            // Update main panel with this day's forecast
            updateMainWeatherFromForecast(this);

            // Highlight selection
            document.querySelectorAll('.forecast-day.selected').forEach(d => d.classList.remove('selected'));
            this.classList.add('selected');

            // UI state: show back button, update label
            if (backBtn) {
                backBtn.style.display = 'inline-block';
                console.log('Showing back button');
            }
            if (showingLabel) {
                showingLabel.textContent = this.getAttribute('data-dayname');
                showingLabel.setAttribute('data-mode', 'forecast');
                console.log('Updated showing label to:', this.getAttribute('data-dayname'));
            }
        });
    });

    if (backBtn) {
        backBtn.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Back to current clicked');
            restoreCurrentWeather();
            // Clear selection and hide button
            document.querySelectorAll('.forecast-day.selected').forEach(d => d.classList.remove('selected'));
            backBtn.style.display = 'none';
            if (showingLabel) {
                // Get today's name
                const today = new Date().toLocaleDateString('en-US', { weekday: 'short' });
                showingLabel.textContent = today;
                showingLabel.setAttribute('data-mode', 'forecast');
            }
        });
    }
}

function showForecastDetails(forecastElement) {
    // Extract forecast data from the element
    const dayName = forecastElement.querySelector('.forecast-day-name').textContent;
    const temperature = forecastElement.querySelector('.forecast-temp').textContent;
    const iconImg = forecastElement.querySelector('.forecast-icon img');
    const iconI = forecastElement.querySelector('.forecast-icon i');
    const iconMarkup = iconImg
        ? `<img src="${iconImg.src}" alt="icon" style="width:16px;height:16px;" />`
        : (iconI ? `<i class="${iconI.className}"></i>` : '');
    
    // Create a simple tooltip or modal (you can enhance this)
    const tooltip = document.createElement('div');
    tooltip.className = 'forecast-tooltip';
    tooltip.innerHTML = `
        <div class="tooltip-content">
            <h4>${dayName}</h4>
            <p>Temperature: ${temperature}</p>
            ${iconMarkup}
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

function updateMainWeatherFromForecast(el) {
    const temp = el.getAttribute('data-temp');
    const desc = el.getAttribute('data-desc');
    const icon = el.getAttribute('data-icon');
    const wind = el.getAttribute('data-windkmh');
    const humidity = el.getAttribute('data-humidity');

    console.log('Updating weather with:', { temp, desc, icon, wind, humidity });

    const tempEl = document.querySelector('.weather-info h1');
    const descEl = document.querySelector('.weather-info p');
    const iconEl = document.querySelector('.weather-icon img');
    const windEl = document.querySelector('.weather-details div:nth-child(1)');
    const humidityEl = document.querySelector('.weather-details div:nth-child(2)');

    console.log('Found elements:', { tempEl: !!tempEl, descEl: !!descEl, iconEl: !!iconEl, windEl: !!windEl, humidityEl: !!humidityEl });

    if (tempEl) {
        tempEl.textContent = `${temp}°c`;
        console.log('Updated temp to:', tempEl.textContent);
    }
    if (descEl) {
        descEl.textContent = desc;
        console.log('Updated desc to:', descEl.textContent);
    }
    if (iconEl) {
        iconEl.src = `https://openweathermap.org/img/wn/${icon}@4x.png`;
        console.log('Updated icon to:', iconEl.src);
    }
    if (windEl) {
        windEl.innerHTML = `<strong>Wind:</strong> ${wind} kmph`;
        console.log('Updated wind to:', windEl.innerHTML);
    }
    if (humidityEl) {
        humidityEl.innerHTML = `<strong>Humidity:</strong> ${humidity}%`;
        console.log('Updated humidity to:', humidityEl.innerHTML);
    }
}

// Cache the initial current values to allow restoring
const __initialWeatherCache = (() => {
    const tempEl = document.querySelector('.weather-info h1');
    const descEl = document.querySelector('.weather-info p');
    const iconEl = document.querySelector('.weather-icon img');
    const windEl = document.querySelector('.weather-details div:nth-child(1)');
    const humidityEl = document.querySelector('.weather-details div:nth-child(2)');
    return tempEl && descEl && iconEl && windEl && humidityEl ? {
        temp: tempEl.textContent.replace(/[^0-9\-]+/g, ''),
        desc: descEl.textContent,
        iconSrc: iconEl.src,
        windText: windEl.innerHTML,
        humidityText: humidityEl.innerHTML,
    } : null;
})();

function restoreCurrentWeather() {
    if (!__initialWeatherCache) return;
    const tempEl = document.querySelector('.weather-info h1');
    const descEl = document.querySelector('.weather-info p');
    const iconEl = document.querySelector('.weather-icon img');
    const windEl = document.querySelector('.weather-details div:nth-child(1)');
    const humidityEl = document.querySelector('.weather-details div:nth-child(2)');
    if (tempEl) tempEl.textContent = `${__initialWeatherCache.temp}°c`;
    if (descEl) descEl.textContent = __initialWeatherCache.desc;
    if (iconEl) iconEl.src = __initialWeatherCache.iconSrc;
    if (windEl) windEl.innerHTML = __initialWeatherCache.windText;
    if (humidityEl) humidityEl.innerHTML = __initialWeatherCache.humidityText;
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
