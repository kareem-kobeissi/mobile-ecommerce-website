<?php
include 'config.php';

if (isset($_POST['keyword']) && !empty(trim($_POST['keyword']))) {
  $keyword = $conn->real_escape_string(trim($_POST['keyword']));

  $stmt = $conn->prepare("SELECT id, name FROM products WHERE name LIKE CONCAT(?, '%') ORDER BY name ASC LIMIT 5");
  $stmt->bind_param("s", $keyword);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
      echo '<div class="autocomplete-suggestion" data-id="' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</div>';
    }
  } else {
    echo '<div class="autocomplete-suggestion">No matches found</div>';
  }
}
?>
