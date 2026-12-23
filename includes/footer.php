<?php
/*
   footer.php  (goes in the includes folder)

   The bottom of every page: it closes <main> and loads the JavaScript.
   Uses the same $base variable as header.php.
*/
if (!isset($base)) { $base = ""; }
?>

  </main>

  <footer class="text-center py-3 small">
    Who Knows the Birthday Person Best?
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Our own JavaScript (empty for now) -->
  <?php
  // Phase 15: ?v= followed by the file's last-changed time. It changes whenever the file changes, so a
  // browser can never run a NEW page script together with an OLD saved copy of app.js (or the other way round).
  $app_version = @filemtime(__DIR__ . "/../assets/js/app.js");
  ?>
  <script src="<?php echo $base; ?>assets/js/app.js?v=<?php echo $app_version; ?>"></script>
  <?php
  // A page can set $page_script (for example "assets/js/lobby.js") to load one extra script,
  // so each live page only loads the code it needs.
  if (isset($page_script)) {
      $page_version = @filemtime(__DIR__ . "/../" . $page_script);
      echo '<script src="' . $base . $page_script . '?v=' . $page_version . '"></script>';
  }
  ?>

</body>
</html>
