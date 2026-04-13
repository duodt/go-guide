<?php
require_once __DIR__ . '/includes/config.php';

if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') {
    http_response_code(401);
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

$result402 = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
if (!$result402) {
    http_response_code(500);
    echo json_encode(["error" => "Token query failed"]);
    exit;
}

$row = mysqli_fetch_assoc($result402);
$userId = $row['user_id'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>View Profile</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
      background: #f5f5f5;
    }
    .header {
      background: #ed5f1e;
      color: white;
      padding: 1rem;
      text-align: center;
      font-size: 1.25rem;
      position: sticky;
      top: 0;
      z-index: 999;
    }
    .profile-header {
      background: white;
      text-align: center;
      padding: 2rem 1rem 1rem;
    }
    .profile-header img {
      width: 100px;
      height: 100px;
      object-fit: cover;
      border-radius: 50%;
      margin-bottom: 0.5rem;
    }
    .profile-header h2 {
      margin: 0.25rem 0 0.5rem;
    }
    .tab-buttons {
      display: flex;
      background: #fff;
      border-bottom: 1px solid #ddd;
    }
    .tab-buttons button {
      flex: 1;
      padding: 0.75rem;
      border: none;
      background: none;
      font-weight: bold;
      cursor: pointer;
        color:black;
        font-size:14px;
    }
    .tab-buttons button.active {
      border-bottom: 3px solid #ed5f1e;
      color: #ed5f1e;
    }
    .tab-content {
      padding: 1rem;
    }
    .post-card {
      background: white;
      margin-bottom: 1rem;
      border-radius: 8px;
      overflow: hidden;
    }
    .route-image {
        margin-top:10px;
      width: 100%;
      max-height: 300px;
      object-fit: cover;
    }
    .post-caption {
      padding: 0.75rem 1rem;
    }
    .follow-btn {
      background: #ed5f1e;
      color: white;
      border: none;
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: bold;
      cursor: pointer;
    }
      .post-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem 1rem 0;
}

.post-header img {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
}
.post-actions {
  padding: 0.5rem 1rem 1rem;
  display: flex;
  gap: 1.5rem;
  align-items: center;
  font-size: 0.95rem;
  color: #555;
}
.post-actions i {
  margin-right: 6px;
}
.post-actions button {
  background: none;
  border: none;
  color: #ed5f1e;
  cursor: pointer;
  font-weight: bold;
}
.comment-list {
  padding: 0 1rem 1rem;
  font-size: 0.9rem;
}
.comment-list p {
  margin: 0.25rem 0;
}
.comment-box {
  display: flex;
  padding: 0 1rem 1rem;
}
.comment-box input {
  flex: 1;
  padding: 6px 10p
      }
.card span {
      font-size: 14px;
      display: block;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .pink { background: #ffb5e8; }
    .yellow { background: #fdfd96; }
    .orange { background: #ffa07a; }
    .blue { background: #add8e6; }
    .green { background: #d0f0c0; }
      .red { background: #ffb6b6;}
    .split {
      display: flex;
      justify-content: space-between;
    }

    .half {
      flex: 1;
      padding: 10px;
    }

    .right-align {
      text-align: right;
    }



.post-actions button {
  background: none;
  border: none;
    color: #555;
}
.comment-list {
  padding: 0 1rem 1rem;
  font-size: 0.9rem;
}
.comment-list p {
  margin: 0.25rem 0;
}
.comment-box {
  display: flex;
  padding: 0 1rem 1rem;
}
.comment-box input {
  flex: 1;
  padding: 6px 10p
      }
.liked {
  font-weight: bold;
  color: #ed5f1e !important;
}
    .comment-box {
  display: flex;
  padding: 0 1rem 1rem;
  gap: 8px;
}

.comment-box input {
  flex: 1;
  padding: 8px 12px;
  border: 1px solid #ccc;
  border-radius: 20px;
  font-size: 0.95rem;
  outline: none;
}

.comment-box button {
  background: #ed5f1e;
  color: white;
  border: none;
  border-radius: 20px;
  padding: 8px 16px;
  font-weight: bold;
  font-size: 0.95rem;
  cursor: pointer;
  transition: background 0.2s ease;
}

.comment-box button:hover {
  background: #d64e10;
}
.comment-list p {
  background: #f0f0f0;
  border-radius: 15px;
  padding: 8px 12px;
  margin: 6px 0;
  max-width: 90%;
}

.comment-list strong {
  display: block;
  font-weight: bold;
  margin-bottom: 3px;
  color: #333;
}
.comment-bubble {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin: 10px 0;
}

.comment-pic {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
  display: block;
}

.comment-content {
  background: #f0f0f0;
  border-radius: 15px;
  padding: 10px 14px;
  max-width: 90%;
}

.comment-meta {
  font-size: 0.85rem;
  color: #555;
  margin-bottom: 4px;
}

.comment-meta strong {
  display: inline-block;
  margin-right: 6px;
  color: #333;
}

.comment-time {
  font-size: 0.75rem;
  color: #999;
}

.comment-text {
  font-size: 0.95rem;
  color: #222;
  word-break: break-word;
}
.total-label {
    color: #fff;
    background: #ffa07a;
    padding: 10px;
    font-weight: bold;
    text-align: center;
}  
  </style>
</head>
<body>
<div class="header" style="padding-top:60px; display: flex; align-items: center;">
  <button onclick="history.back()" style="background: none; border: none; color: white; font-size: 1.2rem; margin-left: 10px; cursor: pointer;">
    <i class="fas fa-chevron-left"></i>
  </button>
  <span id="profileHeaderTitle" style="flex: 1; font-weight:bold;text-align: center; margin-right: 30px;">Profile</span>
</div>



  <div class="profile-header" id="profileHeader">
    <!-- Populated dynamically -->
  </div>

  <div class="tab-buttons">
    <button class="active" onclick="showTab('posts')">Posts</button>
    <button onclick="showTab('about')">Stats</button>
  </div>

  <div class="tab-content" id="tabContent">
    <!-- Posts loaded here -->
  </div>

  <script>
        const loggedInUserId = <?= (int) $userId ?>;
    const userId = new URLSearchParams(window.location.search).get('id');
    let isFollowing = false;

    function showTab(tab) {
      document.querySelectorAll('.tab-buttons button').forEach(btn => btn.classList.remove('active'));
      document.querySelector(`.tab-buttons button[onclick*='${tab}']`).classList.add('active');
      if (tab === 'posts') loadPosts();
      if (tab === 'about') loadAbout();
    }

function loadProfile() {
  return fetch(`api/get_profile.php?id=${userId}`)
    .then(res => res.json())
    .then(data => {
      if (data.public_profile === 0 && parseInt(userId) !== parseInt(loggedInUserId)) {
        // 🔒 Profile is private and viewer is NOT the owner
        document.body.innerHTML = `
          <div style="text-align: center; padding: 4rem 1rem; font-family: sans-serif;">
            <i class="fas fa-lock fa-3x" style="color: #ed5f1e; margin-bottom: 1rem;"></i>
            <h2>This profile is private</h2>
            <p>The user has chosen to keep their activity hidden.</p>
            <br>
            <button onclick="history.back()" style="padding: 10px 20px; background: #ed5f1e; color: white; border: none; border-radius: 20px;">Go Back</button>
          </div>
        `;
        return;
      }

      // 👇 Normal profile rendering continues here
      const header = document.getElementById('profileHeader');
      header.innerHTML = `
        <img src="${data.picture || 'https://app.local-tourist.co.uk/new/uploads/default-profile.png'}"
             onerror="this.src='https://app.local-tourist.co.uk/new/uploads/default-profile.png'">
        <h2>${data.first_name} ${data.last_name}</h2>
        <p>${data.hometown || ''}</p>
        <div style="margin: 1rem 0;">
          <span><strong id="followerCount">0</strong> Followers</span> • 
          <span><strong id="followingCount">0</strong> Following</span>
        </div>
        <button id="followBtn" class="follow-btn" onclick="toggleFollow()">Follow</button>
      `;

      window.profileName = `${data.first_name} ${data.last_name}`;
      window.profilePic = data.picture || 'https://app.local-tourist.co.uk/new/uploads/default-profile.png';

      document.getElementById('profileHeaderTitle').textContent = `${data.first_name} ${data.last_name}`;
      
      if (parseInt(userId) === parseInt(loggedInUserId)) {
  document.getElementById('followBtn').style.display = 'none';
} else {
  document.getElementById('followBtn').style.display = 'inline-block';
}

loadFollowStats(); // ✅ moved outside the if


      showTab('posts');
    });
}


    function loadFollowStats() {
      fetch(`api/get_follow_stats.php?id=${userId}`)
        .then(res => res.json())
        .then(data => {
          document.getElementById('followerCount').textContent = data.followers;
          document.getElementById('followingCount').textContent = data.following;
          isFollowing = data.isFollowing;
          document.getElementById('followBtn').textContent = isFollowing ? 'Unfollow' : 'Follow';
        });
    }


      
function toggleFollow() {
  const btn = document.getElementById('followBtn');
  btn.disabled = true;

  fetch('toggle_follow.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `followed_id=${encodeURIComponent(userId)}`
  })
  .then(res => res.json())
  .then(data => {
    console.log('toggle_follow.php:', data);
    if (data.success) {
      // update state and button immediately
      isFollowing = data.status === 'followed';
      btn.textContent = isFollowing ? 'Unfollow' : 'Follow';

      // ✅ refresh counts & status properly
      return fetch(`api/get_follow_stats.php?id=${userId}&t=${Date.now()}`);
    } else {
      throw new Error(data.error || 'Toggle failed');
    }
  })
  .then(res => res.json())
  .then(stats => {
    console.log('api/get_follow_stats.php:', stats);
    document.getElementById('followerCount').textContent = stats.followers;
    document.getElementById('followingCount').textContent = stats.following;
    isFollowing = stats.isFollowing;
    document.getElementById('followBtn').textContent = isFollowing ? 'Unfollow' : 'Follow';
    btn.disabled = false;
  })
  .catch(err => {
    console.error(err);
    alert('Something went wrong.');
    btn.disabled = false;
  });
}





  function loadPosts() {
  const container = document.getElementById('tabContent');
  container.innerHTML = '';

  fetch(`api/get_user_walked_routes.php?id=${userId}`)
    .then(res => res.json())
    .then(routes => {
      routes.forEach(route => {
        const card = document.createElement('div');
        card.className = 'post-card';
        card.innerHTML = `
          <div class="post-header">
            <img src="${window.profilePic}" />
            <div>
              <strong>${window.profileName}</strong><br>
              <small>${route.completed_at}</small>
            </div>
          </div>

          ${route.image ? `<img src="${route.image}" class="route-image"  />` : ''}

          <div class="post-caption">
            I walked ${route.distance} km on ${route.name} in ${route.time_taken}.<br>
            <a href="route.php?ID=${route.route_id}" style="color:#ed5f1e; font-weight: bold;">View Route</a>
          </div>

          <div class="post-actions" data-id="${route.activity_id}">
            <button 
  class="like-btn ${route.is_liked ? 'liked' : ''}" 
  id="like-btn-${route.activity_id}"
  data-activity-id="${route.activity_id}">
  <i class="fa fa-heart"></i> Like <span class="like-count">${route.like_count}</span>
</button>
          </div>

          <div class="comment-list" id="comments-${route.activity_id}"></div>

          <div class="comment-box">
            <input type="text" id="comment-input-${route.activity_id}" placeholder="Write a comment...">
            <button class="submit-comment-btn" data-activity-id="${route.activity_id}">Post</button>
          </div>
        `;

        container.appendChild(card);
        loadComments(route.activity_id);
      });
    });
}
    
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.like-btn');
  if (btn) {
    const activityId = parseInt(btn.getAttribute('data-activity-id'));
    likePost(activityId);
  }
});
      

      
      function likePost(activityId, btn) {
  fetch('like_post.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `activity_id=${activityId}`
  })
  .then(res => res.json())
  .then(data => {
    const btn = document.getElementById(`like-btn-${activityId}`);
    if (btn && typeof data.likes !== 'undefined') {
      const countSpan = btn.querySelector('.like-count');
      if (countSpan) {
        countSpan.textContent = data.likes;
      }

      btn.classList.toggle('liked', data.status === 'liked');
    }
  })
  .catch(err => {
    console.error('Like failed:', err);
  });
}





function loadComments(activityId) {
  fetch(`api/get_comments.php?activity_id=${activityId}`)
    .then(res => res.json())
    .then(comments => {
      const commentList = document.getElementById(`comments-${activityId}`);
    commentList.innerHTML = comments.map(c => `
  <div class="comment-bubble">
    <img src="${c.picture}" alt="profile" class="comment-pic" />
    <div class="comment-content">
      <div class="comment-meta">
        <strong>${c.name}</strong>
        <span class="comment-time">${c.time}</span>
      </div>
      <div class="comment-text">${c.comment}</div>
    </div>
  </div>
`).join('');

    });
}


function submitComment(activityId) {
  const input = document.getElementById(`comment-input-${activityId}`);
  const comment = input.value.trim();
  if (!comment) return;

  fetch('submit_comment.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `activity_id=${activityId}&comment=${encodeURIComponent(comment)}`
  }).then(() => {
    input.value = '';
    loadComments(activityId);
  });
}


function loadAbout() {
  Promise.all([
    fetch(`api/get_profile.php?id=${userId}`).then(res => res.json()),
    fetch(`api/get_user_stats.php?id=${userId}`).then(res => res.json())
  ]).then(([profile, stats]) => {
    // Existing about content...
    document.getElementById('tabContent').innerHTML = `
      <center><p><strong>Joined Go Guide:</strong> ${new Date(profile.created).toLocaleDateString()}</p></center>
    

<div class="split">
      <div class="half pink" onclick="scrollToChart('routes-chart-anchor')">
        <span style="font-size: 14px;
    display: block;
    font-weight: bold;
    margin-bottom: 5px;">COMPLETED ROUTES</span>
        <h1 id="count-routes">${stats.routes_walked}</h1>
      </div>
      <div class="half orange">
        <span style="font-size: 14px;
    display: block;
    font-weight: bold;
    margin-bottom: 5px;">TIME SPENT WALKING</span>
        <h1 id="count-days">${stats.total_time}</h1>
      </div>
    </div>



<div class="split">
      <div class="half blue">
        <span style="font-size: 14px;
    display: block;
    font-weight: bold;
    margin-bottom: 5px;">DISTANCE WALKED</span>
        <h1 id="count-days">${stats.total_distance}km</h1>
      </div>



<div class="half green" onclick="scrollToChart('routes-chart-anchor')">
        <span style="font-size: 14px;
    display: block;
    font-weight: bold;
    margin-bottom: 5px;">ELEVATION GAINED</span>
      <h1 id="count-routes">${(stats.total_elevation).toFixed(0).toLocaleString()}m</h1>
      </div>
  
    </div>
      <div id="profile-stats-charts" style="padding-top:20px;">

<div id="routes-chart-anchor" class="total-label" style="background: #ffb5e8;">COMPLETED ROUTES</div>
        <canvas id="routesChart" height="200"></canvas>
        <br>
<div class="total-label" id="time-bar-anchor">TIME SPENT</div>
<canvas id="timeBarChart" height="200"></canvas>
<br>
<div class="total-label" id="distance-chart-anchor" style="background: #add8e6;">DISTANCE</div>
<canvas id="distanceChart" height="200"></canvas>
<br>
<div class="total-label" id="elevation-chart-anchor" style="background: #d0f0c0;">ELEVATION</div>
<canvas id="elevationChart" height="200"></canvas>
      </div>
    `;

    drawProfileCharts(stats.monthly);
  });
}
      
      
function loadStats(userId) {
  fetch(`api/get_user_stats.php?id=${userId}`)
    .then(res => res.json())
    .then(data => {
      // Update stat blocks
      document.getElementById('count-routes').textContent = data.routes_walked;
      document.getElementById('count-time').textContent = data.total_time;
      document.getElementById('count-distance').textContent = `${data.total_distance} km`;
      document.getElementById('count-elevation').textContent = `${data.total_elevation} m`;

      // Load charts
      createCharts(data.monthly);
    });
}

      
     function drawProfileCharts(data) {
  const labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  // Bar chart - Routes
  new Chart(document.getElementById('routesChart'), {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Routes',
        data: data.routes,
        backgroundColor: '#ffb5e8'
      }]
    },
    options: {
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true } }
    }
  });

  // Bar chart - Time
  new Chart(document.getElementById('timeBarChart'), {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Time (hrs)',
        data: data.time,
        backgroundColor: '#ffa07a'
      }]
    },
   options: {
    plugins: { legend: { display: false } },
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          callback: function(value) {
            return `${value}h`; // ✅ add meter suffix
          }
        }
      }
    }
  }
  });

  // Line chart - Distance with larger points
  new Chart(document.getElementById('distanceChart'), {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Distance',
        data: data.distance,
        borderColor: '#add8e6',
        fill: true,
        tension: 0.3,
        pointRadius: 6,
        pointHoverRadius: 10,
        pointBackgroundColor: '#add8e6',
        pointBorderColor: '#add8e6'
      }]
    },
    options: {
    plugins: { legend: { display: false } },
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          callback: function(value) {
            return `${value}km`; // ✅ add meter suffix
          }
        }
      }
    }
  }
  });

  // Line chart - Elevation with larger points
// Line chart - Elevation with larger points
new Chart(document.getElementById('elevationChart'), {
  type: 'line',
  data: {
    labels,
    datasets: [{
      label: 'Elevation (m)', // You can change this to 'ft' if it's still in feet
      data: data.elevation,
      borderColor: '#d0f0c0',
      fill: true,
      tension: 0.3,
      pointRadius: 6,
      pointHoverRadius: 10,
      pointBackgroundColor: '#d0f0c0',
      pointBorderColor: '#d0f0c0'
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          callback: function(value) {
            return `${value}m`; // Or 'ft' if the raw data is in feet
          }
        }
      }
    }
  }
});


}


      
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.submit-comment-btn');
  if (btn) {
    const activityId = btn.getAttribute('data-activity-id');
    const input = document.getElementById(`comment-input-${activityId}`);
    const comment = input.value.trim();
    if (!comment) return;

    fetch('submit_comment.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `activity_id=${activityId}&comment=${encodeURIComponent(comment)}`
    }).then(() => {
      input.value = '';
      loadComments(activityId);
    });
  }
});
  
      

   // Initial load
// Initial load
loadProfile();
      
  </script>
</body>
</html>
