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
  <script src="<?php echo $base; ?>assets/js/app.js"></script>
  <?php
  // A page can set $page_script (for example "assets/js/lobby.js") to load one extra script,
  // so each live page only loads the code it needs.
  if (isset($page_script)) {
      echo '<script src="' . $base . $page_script . '"></script>';
  }
  ?>

</body>
</html>