<?php
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    die("Not logged in");
}
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{
  margin:0;
  font-family:-apple-system,system-ui;
  background:#f6f6f6;
}

.wrap{
  padding:24px;
  padding-top:100px;
  padding-bottom:60px;
}

h1{
  font-size:28px;
  font-weight:800;
  margin-bottom:30px;
}

h2{
  font-size:20px;
  font-weight:800;
  margin-top:35px;
  margin-bottom:15px;
}

.card{
  background:#fff;
  padding:20px;
  border-radius:20px;
  margin-bottom:20px;
  box-shadow:0 4px 12px rgba(0,0,0,.04);
}

p{
  font-size:15px;
  line-height:1.6;
  color:#444;
}

ul{
  padding-left:20px;
}

a{
  color:#ed5f1e;
  text-decoration:none;
  font-weight:600;
}

a:hover{
  text-decoration:underline;
}
</style>
</head>
<body>

<div class="wrap">

<h1>Terms of Use</h1>

<div class="card">
<h2>Introduction</h2>
<p>
By downloading or using the app, these terms automatically apply to you.
Please read them carefully before using the app.
You’re not allowed to copy or modify the app, any part of it, or our trademarks in any way.
The app and all related intellectual property rights belong to Go Guide UK.
</p>

<p>
We may update the app or introduce charges for certain services at any time.
We will always make it clear what you are paying for.
</p>

<p>
The app stores and processes personal data you provide in order to deliver our service.
It is your responsibility to keep your device secure.
We recommend that you do not jailbreak or root your device.
</p>

<p>
The app uses third-party services whose terms can be found below:
</p>

<ul>
<li><a target="_blank" href="https://policies.google.com/terms">Google Play Services</a></li>
<li><a target="_blank" href="https://www.facebook.com/legal/terms/plain_text_terms">Facebook</a></li>
<li><a target="_blank" href="https://onesignal.com/tos">One Signal</a></li>
</ul>




<h2>Privacy</h2>
<p>
By agreeing to these Terms, you also agree to our Privacy Policy,
which can be found <a href="https://goguide.uk/privacy" target="_blank">here</a>.
</p>

<h2>Changes to These Terms</h2>
<p>
We may update our Terms from time to time.
We encourage you to review this page periodically for any changes.
Updated terms will be posted on this page.
</p>

<p>
Effective date: 14 February 2023
</p>

<h2>Contact Us</h2>
<p>
If you have any questions about these Terms,
please contact us at
<a href="mailto:info@goguide.co.uk">info@goguide.co.uk</a>.
</p>
</div>

</div>

</body>
</html>