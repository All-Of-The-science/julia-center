<?php
// Step 1: Include the header
require_once 'includes/header.php';
?>

<main class="container my-5" style="min-height: 60vh;">
    <h1>Testing the Full Page Template</h1>
    <p>This content is on a page that now includes both the header and the footer.</p>
    
    <div class="alert alert-primary mt-4" role="alert">
      <h4 class="alert-heading">✅ Functional Test</h4>
      <p>The most important test for this phase is to check if the Bootstrap JavaScript is working. To do this, view this page on a mobile screen size (using your browser's developer tools) and click the "hamburger" menu icon (☰) in the top-right corner.</p>
      <hr>
      <p class="mb-0">If the navigation menu slides down and opens, it means the JavaScript from the footer was loaded correctly. Congratulations!</p>
    </div>
</main>

<?php
// Step 2: Include the footer
require_once 'includes/footer.php';
?>