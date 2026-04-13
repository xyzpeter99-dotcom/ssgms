<?php
require_once('config/db.php');
$interest = sanitize($_GET['interest'] ?? '');
?>
<div class="card">
    <h3>Program Recommender</h3>
    <form method="GET">
        <select name="interest" onchange="this.form.submit()">
            <option>Select your favorite subject</option>
            <option value="math">Mathematics/Physics</option>
            <option value="lang">Chichewa/English</option>
        </select>
    </form>
    <?php
    if($interest == 'math') echo "<p style='color:green;'>Recommended: <strong>Science Program</strong> (BEd Science)</p>";
    if($interest == 'lang') echo "<p style='color:green;'>Recommended: <strong>Language Program</strong> (BEd Humanities)</p>";
    ?>
</div>
