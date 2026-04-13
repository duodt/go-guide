<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Weather Forecast</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Roboto', sans-serif;
      margin: 0;
      background: #fff;
      color: #000;
      padding: 16px;
    }

    .current-summary {
      text-align: center;
      margin-bottom: 24px;
    }

    .current-summary h1 {
      margin: 0;
      font-size: 48px;
    }

    .current-summary h2 {
      margin: 0;
      font-size: 24px;
      font-weight: 400;
    }

    .current-summary p {
      margin: 4px 0 0;
      font-size: 16px;
      color: #555;
    }

    .hourly-scroll {
      display: flex;
      overflow-x: auto;
      gap: 12px;
      padding: 10px 0;
      margin-bottom: 24px;
      -ms-overflow-style: none;
      scrollbar-width: none;
    }

    .hourly-scroll::-webkit-scrollbar {
      display: none;
    }

    .hour-block {
      flex: 0 0 auto;
      width: 49px;
      text-align: center;
      font-size: 14px;
    }

    .hour-block img {
      width: 28px;
      height: 28px;
    }

    #dailyForecast {
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    .day-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid rgba(0,0,0,0.1);
    }

    .day-name {
      width: 60px;
      font-weight: 500;
    }

    .day-icon {
      width: 30px;
      height: 30px;
      margin-right: 24px;
    }

    .temps {
      display: grid;
      grid-template-columns: auto 1fr auto;
      align-items: center;
      font-size: 14px;
      gap: 16px;
      width: 100%;
    }

    .high {
      font-weight: bold;
    }

    .low {
      opacity: 0.6;
    }

    .temp-bar-container {
      position: relative;
      height: 4px;
      background: #e0e0e0;
      border-radius: 4px;
      width: 100%;
    }

    .temp-bar {
      position: absolute;
      height: 100%;
      border-radius: 4px;
      background: linear-gradient(to right, #4fc3f7, #fbc02d);
    }
  </style>
</head>
<body>
  <div class="current-summary" id="currentSummary"></div>
  <div class="hourly-scroll" id="hourlyStrip"></div>
  <div id="dailyForecast"></div>

  <script>
    const lat = <?php echo json_encode($lat); ?>;
    const lng = <?php echo json_encode($lng); ?>;
    const apiKey = '8a0f30cf05d143f6bad171655251106';

    async function fetchForecast() {
      const res = await fetch(`https://api.weatherapi.com/v1/forecast.json?key=${apiKey}&q=${lat},${lng}&days=7&aqi=no&alerts=no`);
      const data = await res.json();
      const now = new Date();

      // Current summary
      const location = data.location.name + ', ' + data.location.region;
      const temp = Math.round(data.current.temp_c);
      const desc = data.current.condition.text;
      const high = Math.round(data.forecast.forecastday[0].day.maxtemp_c);
      const low = Math.round(data.forecast.forecastday[0].day.mintemp_c);

      const currentSummary = document.getElementById('currentSummary');
      currentSummary.innerHTML = `

        <h1>${temp}°</h1>
        <p>${desc}<br>H:${high}° L:${low}°</p>
      `;

      // Hourly forecast
      const hours = [];
      for (const day of data.forecast.forecastday) {
        for (const hour of day.hour) {
          const time = new Date(hour.time);
          if (time >= now && hours.length < 24) {
            hours.push(hour);
          }
        }
        if (hours.length >= 24) break;
      }

      const hourlyContainer = document.getElementById('hourlyStrip');
      hourlyContainer.innerHTML = hours.map((h, i) => {
        const label = i === 0 ? 'Now' : new Date(h.time).getHours();
        return `<div class="hour-block">
                  <div>${label}</div>
                  <img src="https:${h.condition.icon}" alt="">
                  <div>${Math.round(h.temp_c)}°</div>
                </div>`;
      }).join('');

      const days = data.forecast.forecastday.slice(0, 5);
      const dailyContainer = document.getElementById('dailyForecast');

      const allTemps = days.flatMap(d => [d.day.maxtemp_c, d.day.mintemp_c]);
      const globalMin = Math.min(...allTemps);
      const globalMax = Math.max(...allTemps);
      const range = globalMax - globalMin || 1;

      const today = days.shift();

      let html = days.map((d, index) => {
        const date = new Date(d.date);
        const dayName = date.toLocaleDateString('en-GB', { weekday: 'short' });
        const min = d.day.mintemp_c;
        const max = d.day.maxtemp_c;
        const left = ((min - globalMin) / range) * 100;
        const width = ((max - min) / range) * 100;

        return `<div class='day-row expandable' style='display:none;'>
                  <div class='day-name'>${dayName}</div>
                  <img src='https:${d.day.condition.icon}' class='day-icon'>
                  <div class='temps'>
                    <span class='low'>${Math.round(min)}°</span>
                    <div class='temp-bar-container'>
                      <div class='temp-bar' style='left: ${left}%; width: ${width}%;'></div>
                    </div>
                    <span class='high'>${Math.round(max)}°</span>
                  </div>
                </div>`;
      }).join('');

      const min = today.day.mintemp_c;
      const max = today.day.maxtemp_c;
      const left = ((min - globalMin) / range) * 100;
      const width = ((max - min) / range) * 100;

      const todayHTML = `<div class='day-row'>
        <div class='day-name'>Today</div>
        <img src='https:${today.day.condition.icon}' class='day-icon'>
        <div class='temps'>
          <span class='low'>${Math.round(min)}°</span>
          <div class='temp-bar-container'>
            <div class='temp-bar' style='left: ${left}%; width: ${width}%;'></div>
          </div>
          <span class='high'>${Math.round(max)}°</span>
        </div>
      </div>`;

      const toggleHTML = `<div style='text-align:center; margin-top:10px; cursor:pointer;' onclick="
        document.querySelectorAll('.expandable').forEach(el => el.style.display = 'flex');
        this.style.display='none';">
        <span style='font-size:14px; color:#555;'>Show more <span style='font-size:16px;'>▼</span></span>
      </div>`;

      dailyContainer.innerHTML = todayHTML + html + toggleHTML;
    }

    fetchForecast();
  </script>
</body>
</html>
