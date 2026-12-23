<?php
/*
   header.php  (goes in the includes folder)

   The top of every page. Each page sets these variables BEFORE including this file:
     $page_title  = the text in the browser tab
     $screen      = "player" or "host". This decides the colours, so players and the host
                    can tell at a glance which screen they are on.
     $base        = the path back to the main folder. Pages in the main folder use "".
                    Pages inside the host folder use "../" (go up one folder).
*/

// If a page forgot to set a variable, use a safe default so nothing breaks.
if (!isset($page_title)) { $page_title = "Birthday Quiz"; }
if (!isset($screen))     { $screen = "player"; }
if (!isset($base))       { $base = ""; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <!-- This line makes the page fit phone screens properly -->
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#c9a24a">
  <title><?php echo htmlspecialchars($page_title); ?> - Birthday Quiz</title>

  <!-- Elegant fonts from Google Fonts: Great Vibes (script), Cinzel (capitals), Lora (text) -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Cinzel:wght@400;700&family=Lora:ital,wght@0,400;0,600;0,700;1,400;1,600;1,700&display=swap" rel="stylesheet">

  <!-- Bootstrap (layout and buttons), then OUR css, which loads second so it wins -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <?php
  // Phase 15: the number after ?v= changes every time the file changes, so a browser can never show
  // a NEW page with an OLD copy of the style sheet (or script) it saved earlier.
  $style_version = @filemtime(__DIR__ . "/../assets/css/style.css");
  ?>
  <link href="<?php echo $base; ?>assets/css/style.css?v=<?php echo $style_version; ?>" rel="stylesheet">
</head>

<!-- The class on <body> is "screen-player" or "screen-host". style.css gives each its own look. -->
<body class="screen-<?php echo $screen; ?>">

  <!-- Shown by app.js when the phone cannot reach the server (hidden the rest of the time) -->
  <div id="connection-banner" class="connection-banner d-none" role="alert">
    Connection problem. Trying to reconnect...
  </div>

  <header class="top-bar text-center">
    <span class="brand">&#10022; Birthday Quiz &#10022;</span>
    <?php if ($screen == "host") { ?>
      <span class="badge-host">HOST</span>
    <?php } ?>
  </header>

  <main class="container py-4">
