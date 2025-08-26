<?php
session_start();
include 'db.php';

// Search term
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

// Pagination settings
$limit = 5; // posts per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$like = "%" . $search . "%";

// Count total posts
$count_sql = "
    SELECT COUNT(*) as total 
    FROM posts 
    JOIN users ON posts.user_id = users.id
    WHERE posts.title LIKE ? OR posts.content LIKE ?
";
$stmt = $conn->prepare($count_sql);
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$count_result = $stmt->get_result();
$total_posts = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_posts / $limit);
$stmt->close();

// Fetch posts
$sql = "
    SELECT posts.id, posts.title, posts.content, posts.created_at, posts.user_id, users.username 
    FROM posts 
    JOIN users ON posts.user_id = users.id 
    WHERE posts.title LIKE ? OR posts.content LIKE ?
    ORDER BY posts.created_at DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssii", $like, $like, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Show posts
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<div class="card mb-3 shadow-sm">
                <div class="card-body">
                    <h4>
                        <a href="post.php?id=' . $row['id'] . '" class="text-decoration-none">' . 
                            htmlspecialchars($row['title']) . 
                        '</a>
                    </h4>
                    <p>' . nl2br(htmlspecialchars(substr($row['content'], 0, 150))) . '...</p>
                    <small class="text-muted">
                        Posted by <b>' . htmlspecialchars($row['username']) . '</b> 
                        on ' . $row['created_at'] . '
                    </small>
                </div>
            </div>';
    }
} else {
    echo "<p>No posts found.</p>";
}

// Time filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : "all";
$date_condition = "";
if ($filter === "24h") {
    $date_condition = "AND posts.created_at >= NOW() - INTERVAL 1 DAY";
} elseif ($filter === "7d") {
    $date_condition = "AND posts.created_at >= NOW() - INTERVAL 7 DAY";
} elseif ($filter === "30d") {
    $date_condition = "AND posts.created_at >= NOW() - INTERVAL 30 DAY";
}


// Pagination
if ($total_pages > 1) {
    echo '<nav><ul class="pagination justify-content-center mt-4">';
    
    if ($page > 1) {
        echo '<li class="page-item"><a href="#" class="page-link" data-page="' . ($page-1) . '">Previous</a></li>';
    }

    for ($i = 1; $i <= $total_pages; $i++) {
        $active = ($i == $page) ? "active" : "";
        echo '<li class="page-item ' . $active . '"><a href="#" class="page-link" data-page="' . $i . '">' . $i . '</a></li>';
    }

    if ($page < $total_pages) {
        echo '<li class="page-item"><a href="#" class="page-link" data-page="' . ($page+1) . '">Next</a></li>';
    }

    echo '</ul></nav>';
}
$stmt->close();
?>
