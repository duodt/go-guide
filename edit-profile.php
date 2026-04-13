<?php ob_start();
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];
$email =$row ['email'];
$mobile =$row ['mobile'];
$password =$row ['password'];
$hometown =$row ['hometown'];
$dob =$row ['dob'];
$gender =$row ['gender'];
$referred_code =$row ['referred_code'];
$profile_pic_approved=$row['profile_pic_approved'];
if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';} else {
if($profile_pic_approved==0){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';} }


$result302 = mysqli_query($db, "SELECT * FROM user_profile_pics WHERE user_id='$user_logged_in' and image_deleted is null ORDER BY id DESC") or die('Error' . mysqli_error());     
$row = mysqli_fetch_array($result302);										 
$picture = $row['file_url'];
$approved = $row ['approved'];




/* -----------------------------
   Profile pic from user_profile_pics (unchanged)
----------------------------- */
$result3021 = mysqli_query($db, "
  SELECT * FROM user_profile_pics
  WHERE user_id = '$user_logged_in'
    AND (image_deleted IS NULL OR image_deleted = 0)
  ORDER BY id DESC
") or die('Error: ' . mysqli_error($db));
$p = mysqli_fetch_array($result3021);

$file_url = $p['file_url'] ?? $picture;
$approved = (int)($p['approved'] ?? 1);

if (!preg_match('/^https?:\/\//', $file_url)) {
    $file_url = 'https://app.local-tourist.co.uk/new/' . $file_url;
}

?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
<title>Edit Profile</title>
</head>

<body style="margin:0;font-family:-apple-system,system-ui;background:#f6f6f6;">

<div style="padding:20px;padding-top:100px;padding-bottom:160px;max-width:720px;margin:auto;">

<h1 style="font-size:28px;margin-bottom:6px;">Edit Profile</h1>
<div style="color:#777;font-size:14px;margin-bottom:24px;">
Update your details and profile photo.
</div>

<?php if($_GET['Update']=='True'): ?>
<div style="
margin-bottom:22px;
padding:14px 16px;
border-radius:18px;
background:rgba(236,95,30,0.08);
color:#111;
font-weight:600;
font-size:15px;
display:flex;
align-items:center;
gap:10px;
border:1px solid rgba(236,95,30,0.15);
">
<i class="fa-solid fa-check-circle" style="color:#ec5f1e;font-size:16px;"></i>
Your profile has been updated
</div>
<?php endif; ?>

<?php if(($_GET['complete'] ?? '') === '1'): ?>
<div style="
margin-bottom:22px;
padding:14px 16px;
border-radius:18px;
background:rgba(236,95,30,0.08);
color:#111;
font-weight:600;
font-size:15px;
display:flex;
align-items:flex-start;
gap:10px;
border:1px solid rgba(236,95,30,0.15);
">
<i class="fa-solid fa-circle-exclamation" style="color:#ec5f1e;font-size:16px;margin-top:2px;"></i>
Please complete your profile before continuing. Your first name, last name, email address, and mobile number are required.
</div>
<?php endif; ?>
    
    
<?php if($_GET['ProfPic']=='True'): ?>
<div style="
margin-bottom:22px;
padding:14px 16px;
border-radius:18px;
background:rgba(236,95,30,0.08);
color:#111;
font-weight:600;
font-size:15px;
display:flex;
align-items:center;
gap:10px;
border:1px solid rgba(236,95,30,0.15);
">
<i class="fa-solid fa-check-circle" style="color:#ec5f1e;font-size:16px;"></i>
Your profile picture has been updated
</div>
<?php endif; ?>


<!-- PROFILE IMAGE CARD -->
<div style="background:#fff;border-radius:22px;padding:28px;margin-bottom:20px;text-align:center;box-shadow:0 4px 12px rgba(0,0,0,.04);">

<div style="position:relative;width:120px;height:120px;margin:0 auto 18px;border-radius:50%;overflow:hidden;">

<img src="<?php echo htmlspecialchars($file_url); ?>"
     style="width:100%;height:100%;object-fit:cover;border-radius:50%;
     <?php if(!$approved): ?>filter:blur(4px);<?php endif; ?>">

<?php if(!$approved): ?>
<div style="
position:absolute;
inset:0;
background:rgba(0,0,0,.45);
color:#fff;
display:flex;
align-items:center;
justify-content:center;
font-weight:700;
font-size:13px;
text-align:center;
padding:10px;">
Under Review
</div>
<?php endif; ?>

</div>

<form method="post" action="upload-profile-pic.php" enctype="multipart/form-data">
<label style="
display:inline-block;
background:#f6f6f6;
padding:10px 18px;
border-radius:999px;
font-weight:700;
font-size:14px;
cursor:pointer;">
<i class="fa fa-camera"></i> Change Photo
<input type="file" name="fileToUpload" accept="image/*"
       onchange="this.form.submit()"
       style="display:none;">
</label>
</form>

</div>


<!-- DETAILS CARD -->
<div style="background:#fff;border-radius:22px;padding:24px;box-shadow:0 4px 12px rgba(0,0,0,.04);">

<form id="editProfileForm" method="post" action="updateProfile.php" style="margin:0;">

<input type="hidden" name="id" value="<?php echo $user_logged_in; ?>">
<input type="hidden" name="complete_flow" value="<?php echo (($_GET['complete'] ?? '') === '1') ? '1' : '0'; ?>">

<!-- ROW 1 -->
<div style="display:flex;gap:14px;margin-bottom:18px;flex-wrap:wrap;">

  <div style="flex:1;min-width:0;">
    <label style="font-weight:700;font-size:13px;color:#555;">First Name</label>
    <input type="text"
           name="fname"
           required
           value="<?php echo htmlspecialchars($first_name); ?>"
           style="width:100%;
                  padding:14px;
                  border-radius:14px;
                  border:1px solid #e5e5e5;
                  margin-top:6px;
                  box-sizing:border-box;
                  font-family:-apple-system,system-ui;
                  font-size:16px;">
  </div>

  <div style="flex:1;min-width:0;">
    <label style="font-weight:700;font-size:13px;color:#555;">Last Name</label>
    <input type="text"
           name="sname"
           required
           value="<?php echo htmlspecialchars($last_name); ?>"
           style="width:100%;
                  padding:14px;
                  border-radius:14px;
                  border:1px solid #e5e5e5;
                  margin-top:6px;
                  box-sizing:border-box;
                  font-family:-apple-system,system-ui;
                  font-size:16px;">
  </div>

</div>


<!-- MOBILE -->
<div style="margin-bottom:18px;">
  <label style="font-weight:700;font-size:13px;color:#555;">Mobile</label>
  <input type="text"
         name="mobile"
         required
         value="<?php echo htmlspecialchars($mobile); ?>"
         style="width:100%;
                padding:14px;
                border-radius:14px;
                border:1px solid #e5e5e5;
                margin-top:6px;
                box-sizing:border-box;
                font-family:-apple-system,system-ui;
                font-size:16px;">
</div>


<!-- EMAIL -->
<div style="margin-bottom:18px;">
  <label style="font-weight:700;font-size:13px;color:#555;">Email Address</label>
  <input type="email"
         name="email"
         required
         value="<?php echo htmlspecialchars($email); ?>"
         style="width:100%;
                padding:14px;
                border-radius:14px;
                border:1px solid #e5e5e5;
                margin-top:6px;
                box-sizing:border-box;
                font-family:-apple-system,system-ui;
                font-size:16px;">
</div>


<!-- ROW 2 -->
<div style="display:flex;gap:14px;margin-bottom:18px;flex-wrap:wrap;">

  <div style="flex:1;min-width:0;">
    <label style="font-weight:700;font-size:13px;color:#555;">Gender</label>
    <select name="gender"
            required
            style="width:100%;
                   padding:14px;
                   border-radius:14px;
                   border:1px solid #e5e5e5;
                   margin-top:6px;
                   box-sizing:border-box;
                   font-family:-apple-system,system-ui;
                   font-size:16px;background-color:white;color:black;">
      <option value="">--Please Select--</option>
      <option value="Male" <?php if($gender=='Male') echo 'selected'; ?>>Male</option>
      <option value="Female" <?php if($gender=='Female') echo 'selected'; ?>>Female</option>
      <option value="Other" <?php if($gender=='Other') echo 'selected'; ?>>Other</option>
    </select>
  </div>

  <div style="flex:1;min-width:0;">
    <label style="font-weight:700;font-size:13px;color:#555;">Date of Birth</label>
    <input type="date"
       name="dob"
       required
       value="<?php echo htmlspecialchars($dob); ?>"
       style="
           width:100%;
           height:52px;
           padding:0 14px;
           border-radius:14px;
           border:1px solid #e5e5e5;
           margin-top:6px;
           box-sizing:border-box;
           font-family:-apple-system,system-ui;
           font-size:16px;
           line-height:1;
           -webkit-appearance:none; background-color:white;color:black;
           appearance:none;
       ">
  </div>

</div>


<!-- HOMETOWN -->
<div style="margin-bottom:10px;">
  <label style="font-weight:700;font-size:13px;color:#555;">Hometown</label>
  <input type="text"
         name="hometown"
         required
         value="<?php echo htmlspecialchars($hometown); ?>"
         style="width:100%;
                padding:14px;
                border-radius:14px;
                border:1px solid #e5e5e5;
                margin-top:6px;
                box-sizing:border-box;
                font-family:-apple-system,system-ui;
                font-size:16px;">
</div>

</form>

</div>
</div>


<!-- FIXED SAVE BAR -->
<div style="
position:fixed;
left:0;
right:0;
bottom:0;
background:#fff;
padding:20px;
border-top:1px solid #eee;">

<button onclick="document.forms[1].submit();"
style="
width:100%;
background:#ec5f1e;
color:#fff;
padding:16px;
border-radius:16px;
font-weight:700;
font-size:17px;
border:none;">
Save Profile
</button>

</div>

</body>
</html>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const params = new URLSearchParams(window.location.search);
  if (params.get("Update") === "True") {
    // Mark iframe as updated (persist through redirects)
    window.name = "profile-updated";
  }
});
</script>
