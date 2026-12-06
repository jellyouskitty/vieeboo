
<?php
$pageTitle = 'My Activity';
$activePage = 'activity';
$pageCss = 'activity.css';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$idUser = (int) $_SESSION['id_user'];

// Filter Activity
$filter = $_GET['filter'] ?? 'current-reading';

$allowedFilters = [
    'current-reading',
    'read',
    'want-to-read',
    'favorite'
];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'current-reading';
}

// Sorting Activity
$sort = $_GET['sort'] ?? 'recently_updated';

$sortOptions = [
    'recently_updated' => 'ub.updated_at DESC',
    'recently_added' => 'ub.added_at DESC',
    'recently_read' => 'ub.last_read_at DESC',
    'recently_viewed' => 'ub.last_viewed_at DESC',
    'alphabetical' => 'b.title ASC'
];

if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'recently_updated';
}

$orderBy = $sortOptions[$sort];


// Hitung jumlah buku setiap kategori
$sqlCount = "
    SELECT
        COUNT(*) AS total_books,

        COALESCE(SUM(
            CASE WHEN reading_status = 'Current Reading'
            THEN 1 ELSE 0 END
        ), 0) AS total_current,

        COALESCE(SUM(
            CASE WHEN reading_status = 'Read'
            THEN 1 ELSE 0 END
        ), 0) AS total_read,

        COALESCE(SUM(
            CASE WHEN reading_status = 'Want to Read'
            THEN 1 ELSE 0 END
        ), 0) AS total_want,

        COALESCE(SUM(
            CASE WHEN is_favorite = 1
            THEN 1 ELSE 0 END
        ), 0) AS total_favorite

    FROM user_book
    WHERE id_user = ?
";

$stmtCount = mysqli_prepare($conn, $sqlCount);
mysqli_stmt_bind_param($stmtCount, "i", $idUser);
mysqli_stmt_execute($stmtCount);

$countResult = mysqli_stmt_get_result($stmtCount);
$activityCount = mysqli_fetch_assoc($countResult);

mysqli_stmt_close($stmtCount);


// Kondisi filter
$filterCondition = '';

switch ($filter) {
    case 'current-reading':
        $filterCondition = "AND ub.reading_status = 'Current Reading'";
        break;

    case 'read':
        $filterCondition = "AND ub.reading_status = 'Read'";
        break;

    case 'want-to-read':
        $filterCondition = "AND ub.reading_status = 'Want to Read'";
        break;

    case 'favorite':
        $filterCondition = "AND ub.is_favorite = 1";
        break;
}


// Ambil daftar buku Activity
$sqlBooks = "
    SELECT
        ub.id_userbook,
        ub.reading_status,
        ub.is_favorite,
        ub.rating,
        ub.last_page_read,
        ub.added_at,
        ub.updated_at,
        ub.last_read_at,

        b.title,
        b.author,
        b.cover_image,
        b.total_pages,

        GROUP_CONCAT(
            DISTINCT g.genre_name
            ORDER BY g.genre_name
            SEPARATOR ', '
        ) AS genres

    FROM user_book ub

    INNER JOIN book b
        ON ub.id_book = b.id_book

    LEFT JOIN user_book_genre ubg
        ON ub.id_userbook = ubg.id_userbook

    LEFT JOIN genre g
        ON ubg.id_genre = g.id_genre

    WHERE ub.id_user = ?
    $filterCondition

    GROUP BY
        ub.id_userbook,
        ub.reading_status,
        ub.is_favorite,
        ub.rating,
        ub.last_page_read,
        ub.added_at,
        ub.updated_at,
        ub.last_read_at,
        b.title,
        b.author,
        b.cover_image,
        b.total_pages

    ORDER BY $orderBy
";

$stmtBooks = mysqli_prepare($conn, $sqlBooks);
mysqli_stmt_bind_param($stmtBooks, "i", $idUser);
mysqli_stmt_execute($stmtBooks);

$resultBooks = mysqli_stmt_get_result($stmtBooks);

$books = [];

while ($row = mysqli_fetch_assoc($resultBooks)) {
    $books[] = $row;
}

mysqli_stmt_close($stmtBooks);


// Format cover buku
function getActivityCover($coverImage) {
    if (!empty($coverImage)) {
        return '/book-tracker/' . ltrim($coverImage, '/');
    }

    return null;
}
?>

<div class="activity-page">

    <!-- Activity Header -->
    <section class="activity-header">

        <div>
            <h1>My Activity</h1>
            <p>Keep track of your reading journey.</p>
        </div>

        <!-- Sort By -->
        <div class="activity-sort">

            <label for="sortActivity">Sort By</label>

            <select id="sortActivity" name="sort">

                <option value="recently_updated"
                    <?= $sort === 'recently_updated' ? 'selected' : ''; ?>>
                    Recently Updated
                </option>

                <option value="recently_added"
                    <?= $sort === 'recently_added' ? 'selected' : ''; ?>>
                    Recently Added
                </option>

                <option value="recently_read"
                    <?= $sort === 'recently_read' ? 'selected' : ''; ?>>
                    Recently Read
                </option>

                <option value="recently_viewed"
                    <?= $sort === 'recently_viewed' ? 'selected' : ''; ?>>
                    Recently Viewed
                </option>

                <option value="alphabetical"
                    <?= $sort === 'alphabetical' ? 'selected' : ''; ?>>
                    Alphabetical
                </option>

            </select>

        </div>

    </section>


    <!-- Activity Filters -->
    <section class="activity-content">

        <div class="activity-tabs">

            <a
                href="?filter=current-reading&sort=<?= urlencode($sort); ?>"
                class="activity-tab <?= $filter === 'current-reading' ? 'active' : ''; ?>"
            >
                Current Reading
                <span><?= (int) $activityCount['total_current']; ?></span>
            </a>

            <a
                href="?filter=read&sort=<?= urlencode($sort); ?>"
                class="activity-tab <?= $filter === 'read' ? 'active' : ''; ?>"
            >
                Read
                <span><?= (int) $activityCount['total_read']; ?></span>
            </a>

            <a
                href="?filter=want-to-read&sort=<?= urlencode($sort); ?>"
                class="activity-tab <?= $filter === 'want-to-read' ? 'active' : ''; ?>"
            >
                Want to Read
                <span><?= (int) $activityCount['total_want']; ?></span>
            </a>

            <a
                href="?filter=favorite&sort=<?= urlencode($sort); ?>"
                class="activity-tab <?= $filter === 'favorite' ? 'active' : ''; ?>"
            >
                Favorite
                <span><?= (int) $activityCount['total_favorite']; ?></span>
            </a>

        </div>


        <!-- Activity Book List -->
        <?php if (count($books) > 0): ?>

            <div class="activity-list">

                <?php foreach ($books as $book): ?>

                    <?php
                    $cover = getActivityCover($book['cover_image']);

                    $totalPages = (int) ($book['total_pages'] ?? 0);
                    $lastPage = (int) ($book['last_page_read'] ?? 0);

                    $progress = 0;

                    if ($totalPages > 0) {
                        $progress = min(
                            100,
                            max(0, round(($lastPage / $totalPages) * 100))
                        );
                    }
                    ?>

                    <a
                        href="book-detail.php?id=<?= (int) $book['id_userbook']; ?>"
                        class="activity-book-card"
                    >

                        <!-- Book Cover -->
                        <div class="activity-book-cover">

                            <?php if ($cover): ?>

                                <img
                                    src="<?= htmlspecialchars($cover); ?>"
                                    alt="<?= htmlspecialchars($book['title']); ?>"
                                >

                            <?php else: ?>

                                <div class="activity-cover-placeholder">
                                    <?= htmlspecialchars($book['title']); ?>
                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- Book Information -->
                        <div class="activity-book-info">

                            <div class="activity-book-heading">

                                <h3>
                                    <?= htmlspecialchars($book['title']); ?>
                                </h3>

                                <?php if ((int) $book['is_favorite'] === 1): ?>
                                    <span class="activity-favorite-icon">
                                        <img
                                            src="/book-tracker/assets/icons/heart-full.svg"
                                            alt="Favorite"
                                        >
                                    </span>
                                <?php endif; ?>

                            </div>

                            <p class="activity-book-author">
                                <?= htmlspecialchars($book['author'] ?? 'Unknown author'); ?>
                            </p>

                            <?php if (!empty($book['genres'])): ?>
                                <p class="activity-book-genre">
                                    <?= htmlspecialchars($book['genres']); ?>
                                </p>
                            <?php endif; ?>

                            <span class="activity-book-status">
                                <?= htmlspecialchars($book['reading_status']); ?>
                            </span>


                            <!-- Reading Progress -->
                            <?php if (
                                $book['reading_status'] === 'Current Reading'
                                && $totalPages > 0
                            ): ?>

                                <div class="activity-progress">

                                    <div class="activity-progress-info">
                                        <span>Reading Progress</span>
                                        <span><?= $progress; ?>%</span>
                                    </div>

                                    <div class="activity-progress-track">
                                        <div
                                            class="activity-progress-fill"
                                            style="width: <?= $progress; ?>%;"
                                        ></div>
                                    </div>

                                    <small>
                                        <?= $lastPage; ?> / <?= $totalPages; ?> pages
                                    </small>

                                </div>

                            <?php endif; ?>


                            <!-- Rating -->
                            <?php if ($book['rating'] !== null): ?>

                                <div class="activity-book-rating">

                                    <?php for ($star = 1; $star <= 5; $star++): ?>

                                        <?php
                                        $ratingPart = (float) $book['rating'] - ($star - 1);

                                        $ratingIcon = $ratingPart >= 1
                                            ? 'star-full.svg'
                                            : ($ratingPart >= 0.5
                                                ? 'star-half.svg'
                                                : 'star.svg');
                                        ?>

                                        <img
                                            src="/book-tracker/assets/icons/<?= $ratingIcon; ?>"
                                            alt=""
                                            width="17"
                                            height="17"
                                            style="width: 17px !important; height: 17px !important; max-width: 17px !important; max-height: 17px !important; min-width: 17px !important; min-height: 17px !important; display: block !important; flex: 0 0 17px !important; object-fit: contain;"
                                        >

                                    <?php endfor; ?>

                                    <span>
                                        <?= number_format((float) $book['rating'], 1); ?>/5
                                    </span>

                                </div>

                            <?php endif; ?>

                        </div>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="activity-empty-state">

                <?php if ($filter === 'current-reading'): ?>

                    <h3>No books currently reading</h3>
                    <p>Books you are currently reading will appear here.</p>

                <?php elseif ($filter === 'read'): ?>

                    <h3>No finished books yet</h3>
                    <p>Books you have finished reading will appear here.</p>

                <?php elseif ($filter === 'want-to-read'): ?>

                    <h3>No books in your reading list</h3>
                    <p>Books you want to read will appear here.</p>

                <?php else: ?>

                    <h3>No favorite books yet</h3>
                    <p>Books you mark with a heart will appear here.</p>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

<script src="/book-tracker/js/activity.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>