<?php ob_start(); 
require_once __DIR__ . '/includes/config.php';

?>
 <?php
    function generateRandomString($length = 16) {
    return substr(str_shuffle(str_repeat(
        '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', 
        ceil($length / 62)
    )), 0, $length);
}
$Rand = generateRandomString(20);          ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">
	<meta name="theme-color" content="#2196f3">
	<meta name="author" content="DexignZone" /> 
    <meta name="keywords" content="" /> 
    <meta name="robots" content="" /> 
	<meta name="description" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )"/>
	<meta property="og:title" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )" />
	<meta property="og:description" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )" />
	<meta property="og:image" content="https://makaanlelo.com/tf_products_007/foodia/xhtml/social-image.png"/>
	<meta name="format-detection" content="telephone=no">
	
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Discover</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?b=1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
</head>   
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    
<body>
  
    
 <style>
    h1 { font-size: 1.5rem; margin-bottom: 10px; }
    ul { padding-left: 20px; }
    li { margin-bottom: 8px; }
    .btn {
      display: block;
      width: 100%;
      margin-top: 20px;
      padding: 14px;
      font-size: 1rem;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
    }
    .btn.green { background: #4CAF50; color: white; }
    .btn.grey { background: #ccc; color: #333; }
     
     
   .star-rating {
  display: flex;
  justify-content: center; /* Centers horizontally */
  gap: 30px; /* Space between stars */
  font-size: 2.5rem;
  cursor: pointer;
  margin: 30px 0;
}

    .star {
      color: lightgray;
    }
 .star {
  color: lightgray;
}
.star {
  color: lightgray;
  transition: color 0.2s;
}
.star.selected {
  color: gold;
}
.options {
      display: none;
      margin-top: 10px;
      flex-wrap: wrap;
      gap: 10px;
    }
    .options.visible {
      display: flex;
    }
 .option-button {
  padding: 8px 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
  background: #fff;
  cursor: pointer;
  transition: all 0.2s ease;
}

.option-button.selected {
  background: #ec5e1e;
  color: #fff;
  border-color: #ec5e1e;
  font-weight: bold;
}

    .footer {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: #fff;
      border-top: 1px solid #ddd;
      display: flex;
      justify-content: space-between;
      padding: 10px 20px;
         z-index: 1000;
         background: #fff;
    }
    .steps {
      flex-grow: 1;
      display: flex;
      gap: 30px;
      align-items: center;
        margin-bottom:20px;
    }
   .step {
  height: 6px;
  flex: 1;
  background: #bbb; /* or even #aaa */
  border-radius: 3px;
       width:75px;
}

    .step.active {
      background: #000;
    }
   
    .buttons {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
}
     .buttons button {
      padding: 10px 16px;
      border-radius: 6px;
      border: 1px solid #000;
      background: #fff;
      cursor: pointer;
    }
    .buttons .continue {
      background: #000;
      color: #fff;
    }
     
     
  </style>
    
   
<?php 
  
$Token=$_GET['Token'];
$activity=mysqli_query($db, "SELECT * from user_route_activity where route_token='$Token' order by id desc")or die('Error showing activity!' . mysqli_error());   
$row = mysqli_fetch_array($activity);										 
$time_taken =$row ['time_taken']; 
$start_time =$row ['start_time']; 
$end_time =$row ['end_time']; 
$datetime =$row ['datetime']; 
$time_of_day =$row ['time_of_day']; 
$user_rating =$row ['rating'];
$route_id =$row ['route_id']; 
$activity_id =$row ['id']; 
    
$Started = date("H:i", strtotime($start_time));  
$Ended = date("H:i", strtotime($end_time));  
$datetime = date("d/m/y", strtotime($datetime));  
$Current=date('H:i:s');
//echo"$Started to $Current<br>";
    

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];



$result4022=mysqli_query($db, "SELECT * FROM routes where id='$route_id'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result4022);										 
$walk_name =$row ['name'];
$walk_description =$row ['description'];
$distance =$row ['distance'];
$difficulty=$row['difficulty'];
$rating=$row['rating'];
$preview_image=$row['preview_image'];
$url_to_route=$row['url_to_route'];

$Token=$_GET['Token'];
$distance=$_GET['distance'];
$totaltime=$_GET['totaltime'];
     
    
    
    if($preview_image=='https://goguide.co.uk/admin/routes/'){$preview_image='https://app.local-tourist.co.uk/new/images/awaitingImageWalk.png';}?>
   
    <div class="page-wraper">
       <div class="page-content bottom-content">
        <div class="container">
      <br><br><br><br>
    
        
    
           <div style='background-color:#eee;padding:8px'>
            <div class='row'>
            <div class='col-5'>
                <div style="height:130px;background-image:url(<?php echo $preview_image ?>);background-size:cover;background-repeat:no-repeat;background-position:center center"></div>  
                </div>
                <div class='col-7'>
                    <h4>Your <?php echo $time_of_day ?> walk at <?php echo $walk_name ?></h4>
                    <p><?php echo"$datetime - $Started to $Ended";?></p>
            </div> 
               </div>
            </div>
         <br><br>
        
     
<style>
            <style>
  .form-stage {
    margin-top: 20px;
  }

  
  textarea, input[type="text"] {
    width: 100%;
    margin-top: 10px;
    font-size: 16px;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
  }
.footer {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: #fff;
  padding: 14px 20px 34px; /* bottom padding so it's not hidden by iOS bar */
  border-top: 1px solid #ddd;
  box-shadow: 0 -1px 4px rgba(0, 0, 0, 0.05);
  z-index: 1000;
}

.steps {
  display: flex;
  gap: 20px;
  margin-bottom: 16px;
}

.step {
  height: 3px;
  flex: 1;
  background: #e0e0e0;
  border-radius: 1.5px;
}

.step.active {
  background: #000;
}

.buttons {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.skip-link {
  font-weight: bold;
  text-decoration: underline;
  color: #000;
  font-size: 16px;
}

.continue {
  padding: 10px 18px;
  font-size: 16px;
  border-radius: 10px;
  border: 1px solid #000;
  background: #fff;
  color: #000;
  font-weight: 500;
  cursor: pointer;
}
 .grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);

      gap: 5px;
    }

    .cell {
      border: 1px solid #444;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow: hidden;
      background-color: #fff;
    }

    .cell img {
      max-width: 100%;
      max-height: 100%;
      object-fit: cover;
    }
 input[type="file"] {
      display: none;
    }
.upload-btn {
  font-size: 24px;
  color: #555;
  text-align: center;
  cursor: pointer;
grid-column: 1 / -1;     /* Span full width */
height: 100px;           /* Fixed height */
  display: flex;
  justify-content: center;
  align-items: center;
  flex-direction: column;
}
    
</style>

          
        <form id="walk-feedback-form" action="submit_route_feedback.php" method="POST" enctype="multipart/form-data">

             <input type="hidden" name="ID" value="<?= htmlspecialchars($_GET['ID']) ?>">
        <input type="hidden" name="Token" value="<?= htmlspecialchars($_GET['Token']) ?>">

  <!-- STAGE 1: Rating + Option Buttons (YOUR ORIGINAL BLOCK) -->
  <div class="form-stage" data-stage="1">
    <h3>How did your walk go?</h3>
    <p style="margin:0px;font-size:16px">Share a few helpful thoughts with fellow walkers.</p>
    <div class="star-rating" id="stars"></div>
    <div id="rating-message" style="text-align:left; font-size:16px; margin-top:0px;"></div>

    <!-- ✅ Your untouched block starts here -->
    <div id="option-groups">
      <div class="options" data-rating="5">
        <div class="option-button">Stunning views</div>
        <div class="option-button">Dog Friendly</div>
        <div class="option-button">Family friendly</div>
        <div class="option-button">Easy to park</div>
        <div class="option-button">Well marked</div>
        <div class="option-button">Good facilities</div>
        <div class="option-button">Pub or cafe nearby</div>
        <div class="option-button">Good weather</div>
        <div class="option-button">Would recommend</div>
      </div>

      <div class="options" data-rating="4">
        <div class="option-button">Great in places</div>
        <div class="option-button">Confusing signage</div>
        <div class="option-button">A bit crowded</div>
        <div class="option-button">Some tricky sections</div>
        <div class="option-button">Steep in parts</div>
        <div class="option-button">Muddy or uneven</div>
        <div class="option-button">Parking was difficult</div>
        <div class="option-button">Not as expected</div>
        <div class="option-button">Mixed experience</div>
        <div class="option-button">Poor weather</div>
        <div class="option-button">Wasn’t properly prepared</div>
      </div>

      <div class="options" data-rating="3">
        <div class="option-button">Poorly maintained</div>
        <div class="option-button">Overgrown or blocked</div>
        <div class="option-button">Unsafe path</div>
        <div class="option-button">No signage</div>
        <div class="option-button">Not as described</div>
        <div class="option-button">Extremely crowded</div>
        <div class="option-button">Parking nightmare</div>
        <div class="option-button">Wouldn't recommend</div>
        <div class="option-button">Bad weather</div>
        <div class="option-button">No Facilities</div>
        <div class="option-button">Wasn’t properly prepared</div>
      </div>

      <div class="options" data-rating="2">
        <div class="option-button">Wouldn’t recommend</div>
        <div class="option-button">Overgrown or blocked</div>
        <div class="option-button">Bad weather</div>
        <div class="option-button">No signage</div>
        <div class="option-button">Unsafe path</div>
      </div>

      <div class="options" data-rating="1">
        <div class="option-button">Dangerous</div>
        <div class="option-button">Not worth it</div>
        <div class="option-button">Poorly maintained</div>
        <div class="option-button">Waste of time</div>
      </div>
    </div>
    <!-- ✅ Your untouched block ends here -->

    
  </div>

  <!-- STAGE 2: Comment box -->
  <div class="form-stage" data-stage="2" style="display:none;">
    <h3>Add photos from your walk?</h3>
     <p style="margin:0px;font-size:16px">We may feature them on the route page to help future walkers know what it’s really like.</p><br>
      
      <div class="grid" id="imageGrid">
    <label class="cell upload-btn" for="imageInput">
  <img src='https://cdn-icons-png.flaticon.com/512/262/262038.png' style="width:50px">
  <input type="file" id="imageInput"  multiple>

</label>

    
  </div>
<script>

  let fileBuffer = [];
  const input = document.getElementById('imageInput');
  const grid = document.getElementById('imageGrid');

  input.addEventListener('change', (event) => {
    const newFiles = Array.from(event.target.files);

    newFiles.forEach((file) => {
      fileBuffer.push(file);

      const reader = new FileReader();
      reader.onload = () => {
        const cell = document.createElement('div');
        cell.className = 'cell';

        const fileType = file.type;

        if (fileType.startsWith('video/')) {
          const video = document.createElement('video');
          video.controls = true;
          video.playsInline = true;
          video.style.width = '100%';
          video.style.maxHeight = '200px';

          const source = document.createElement('source');
          source.src = reader.result;
          source.type = fileType;

          video.appendChild(source);
          cell.appendChild(video);
        } else if (fileType.startsWith('image/')) {
          const img = document.createElement('img');
          img.src = reader.result;
          img.style.maxWidth = '100%';
          img.style.maxHeight = '100%';
          img.style.objectFit = 'cover';
          cell.appendChild(img);
        }

        // Insert before the last cell (upload button)
        const uploadBtn = document.querySelector('.upload-btn');
        grid.appendChild(cell);
      };

      reader.readAsDataURL(file);
    });

    // Clear input so same file can be re-selected
    input.value = '';
  });


</script>

   
  </div>
            
            
  <style>
textarea::placeholder {
  color: #888; /* Light grey */
}
      .form-control::placeholder{
  color: #888; /* Light grey */
      }
      .radio-group {
  display: block;
}

.radio-button {
  display: block;
  border: 1px solid #ccc;
  border-radius: 8px;
  padding: 12px;
  margin-bottom: 10px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s ease;
}

.radio-button input[type="radio"] {
  display: none;
}




.radio-button span {
  pointer-events: none;
}

.radio-button input[type="radio"]:checked + span {
  font-weight: bold;
  background-color: #f0f0f0;
}

/* Optional: highlight the selected button visually */
.radio-button:has(input[type="radio"]:checked) {
  border-color: #000;
  background-color: #f0f0f0;
}
 .submit-spinner i {
    font-size: 16px;
    color: white;
  }

  #submitButton:disabled {
    opacity: 0.7;
    pointer-events: none;
  }
            </style>          
            

  <!-- STAGE 3: Upload -->
  <div class="form-stage" data-stage="3" style="display:none;">
    <h3>How challenging did you find this walk?</h3>
        <p style="margin:0px;font-size:16px">Your answer helps other walkers choose routes that suit them.</p><br>
   
    <div class="radio-group">
  <label class="radio-button">
    <input type="radio" name="difficulty" value="easy">
    <span>Easy</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="difficulty" value="moderate">
    <span>Moderate</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="difficulty" value="hard">
    <span>Hard</span>
  </label>
</div>
      
      <br>
      
      <h3>How busy did it feel?</h3>
      
    <div class="radio-group">
  <label class="radio-button">
    <input type="radio" name="busy" value="Empty - Had it to myself">
    <span>Empty - Had it to myself</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="Very Quiet - barely saw anyone">
    <span>Very Quiet - barely saw anyone</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="A few walkers around">
    <span>A few walkers around</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="A steady flow of people">
    <span>A steady flow of people</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="Popular but enjoyable">
    <span>Popular but enjoyable</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="Felt too crowded">
    <span>Felt too crowded</span>
  </label>
</div>

</div>
   
            

  <!-- STAGE 4: Name + Submit -->
  <div class="form-stage" data-stage="4" style="display:none;">
      <h3> Anything others should know before heading out?</h3>
       <p style="margin:0px;font-size:16px">Share useful details to help fellow walkers feel prepaired.</p><br>
      
      <textarea name='details' class='form-control' rows=5 placeholder="Think about things like terrain, difficulty, facilities, or anything you’d have liked to know in advance."></textarea>
  </div>

</form>


            
            
           <div class="footer">
  <div class="steps">
    <div class="step active"></div>
    <div class="step"></div>
    <div class="step"></div>
    <div class="step"></div>
  </div>
  <div class="buttons">
    <a href='completed-route.php?ID=<?php echo $activity_id; ?>&Rand=<?php echo $Rand?>' class="skip-link">Skip Review</a>
   <button id="continueButton" class="continue next-button" style="background-color:white;border-radius:10px;border:1px solid black;color:black">Continue</button>
<button id="submitButton" class="continue" style="display:none; background-color:black; border-radius:10px; border:1px solid black; color:white; position:relative;">
  <span class="submit-text">Submit</span>
  <span class="submit-spinner" style="display:none; position:absolute; right:12px; top:50%; transform:translateY(-50%);">
    <i class="fa fa-spinner fa-spin"></i>
  </span>
</button>

  </div>
</div>

<script>
  let currentStage = 1;


document.querySelectorAll('.next-button').forEach(button => {
  button.addEventListener('click', () => {
    document.querySelector(`.form-stage[data-stage="${currentStage}"]`).style.display = 'none';
    currentStage++;

    // Show next stage
    const nextStage = document.querySelector(`.form-stage[data-stage="${currentStage}"]`);
    if (nextStage) {
      nextStage.style.display = 'block';
    }

    // Update step indicators
    const steps = document.querySelectorAll('.step');
    steps.forEach((step, index) => {
      step.classList.toggle('active', index === currentStage - 1);
    });

    // 🟨 If last stage, show submit instead of continue
    if (currentStage === 4) {
      document.getElementById('continueButton').style.display = 'none';
      document.getElementById('submitButton').style.display = 'inline-block';
    }
  });
});




document.getElementById('submitButton').addEventListener('click', function () {
  const submitBtn = document.getElementById('submitButton');
  const form = document.getElementById('walk-feedback-form');
  const formData = new FormData(form);

  // ✅ Prevent multiple taps
  submitBtn.disabled = true;
  document.querySelector('.submit-text').textContent = "Submitting...";
  document.querySelector('.submit-spinner').style.display = "inline-block";

  // Collect tags
  const selectedTags = [];
  document.querySelectorAll('.option-button.selected').forEach(btn => {
    selectedTags.push(btn.textContent.trim());
  });

  // Append form data
  formData.append('rating', selectedRating);
  formData.append('tags', selectedTags.join(','));
  formData.append('route_id', "<?php echo $routeId; ?>");
  formData.append('token', "<?php echo htmlspecialchars($_GET['Token']); ?>");

  // Append files
  fileBuffer.forEach((file) => {
    formData.append('images[]', file);
  });

  // Submit
  fetch('submit_route_feedback.php', {
    method: 'POST',
    body: formData
  })
    .then(response => response.text())
    .then(data => {
      console.log("Server response:", data);
      alert("Thanks for your feedback!");
    window.location.href = "completed-route.php?ID=<?php echo $activity_id; ?>&rand=<?php echo $Rand ?>";
    })
    .catch(error => {
      console.error("Error:", error);
      alert("Something went wrong. Please try again.");
      submitBtn.disabled = false;
      document.querySelector('.submit-text').textContent = "Submit";
      document.querySelector('.submit-spinner').style.display = "none";
    });
});

</script>


<script>
  const starsContainer = document.getElementById("stars");
  const optionGroups = document.querySelectorAll(".options");
  const ratingMessage = document.getElementById("rating-message");

  let selectedRating = 0;

  for (let i = 1; i <= 5; i++) {
    const star = document.createElement("span");
    star.textContent = "\u2605"; // Unicode star character
    star.classList.add("star");
    star.dataset.value = i;

 star.addEventListener("click", () => {
  selectedRating = i;
  updateStars();
  showOptionsForRating(i);

  // 👇 Hide stats section
  const stats = document.getElementById('statsSection');
  if (stats) {
    stats.style.display = 'none';
  }
});


    starsContainer.appendChild(star);
  }

  function updateStars() {
    const stars = starsContainer.querySelectorAll(".star");
    stars.forEach(star => {
      const value = parseInt(star.dataset.value);
      star.classList.remove("selected");
      if (value <= selectedRating) {
        star.classList.add("selected");
      }
    });
  }

  function showOptionsForRating(rating) {
    optionGroups.forEach(group => {
      const groupRating = parseInt(group.dataset.rating);
      group.classList.toggle("visible", groupRating === rating);
    });

    // Show a message based on selected star rating
    switch (rating) {
      case 5:
        ratingMessage.textContent = "Awesome! What made this walk special?";
        break;
      case 4:
        ratingMessage.textContent = "Great! What did you enjoy about this walk?";
        break;
      case 3:
        ratingMessage.textContent = "What should others know?";
        break;
      case 2:
        ratingMessage.textContent = "What could've been better?";
        break;
      case 1:
        ratingMessage.textContent = "What went wrong?";
        break;
      default:
        ratingMessage.textContent = "";
    }
  }
    
    // Allow toggling selected option buttons
document.querySelectorAll('.option-button').forEach(button => {
  button.addEventListener('click', () => {
    button.classList.toggle('selected');
  });
});
</script>

      
    
            
            
            
        
            
            
        
             
           </div>
        </div>
    </div>
    </body>
</html>
        
     
   
        
        <!--<br><br><br><br><br>
        <!--<div id='continue' style="display:none">
            <a href='end-route.php?ID=<?php echo $_GET['ID'] ?>&Token=<?php echo $_GET['Token'] ?>&totaltime=<?php echo $_GET['totaltime']?>'>
      <button class='btn btn-primary' style="width:100%;background-color:white;border:1px solid black;border-radius:20px;color:black;">Continue &nbsp;&nbsp;&nbsp; <i class='fa fa-chevron-right'></i></button>
            </a>
        </div>
        -->
            
        
    
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>   
<?php $Token=$_GET['Token'];?>              
 
         
 