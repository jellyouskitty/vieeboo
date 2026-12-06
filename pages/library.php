
<?php
$pageTitle = 'My Library';
$activePage = 'library';
$pageCss = 'library.css';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$idUser = (int) $_SESSION['id_user'];

// Filter buku
$filter = $_GET['filter'] ?? 'all';

if (!in_array($filter, ['all', 'favorites'], true)) {
    $filter = 'all';
}

// Sorting buku
$sort = $_GET['sort'] ?? 'recently_added';

$sortOptions = [
    'recently_added' => 'ub.added_at DESC',
    'alphabetical' => 'b.title ASC',
    'recently_viewed' => 'ub.last_viewed_at DESC',
    'recently_updated' => 'ub.updated_at DESC',
    'recently_read' => 'ub.last_read_at DESC'
];

if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'recently_added';
}

$orderBy = $sortOptions[$sort];


// Hitung semua buku
$sqlCount = "
    SELECT
        COUNT(*) AS total_books,
        COALESCE(SUM(is_favorite), 0) AS total_favorites
    FROM user_book
    WHERE id_user = ?
";

$stmtCount = mysqli_prepare($conn, $sqlCount);
mysqli_stmt_bind_param($stmtCount, "i", $idUser);
mysqli_stmt_execute($stmtCount);

$countResult = mysqli_stmt_get_result($stmtCount);
$bookCount = mysqli_fetch_assoc($countResult);

mysqli_stmt_close($stmtCount);

$totalBooks = (int) $bookCount['total_books'];
$totalFavorites = (int) $bookCount['total_favorites'];


// Ambil daftar buku
$sqlBooks = "
    SELECT
        ub.id_userbook,
        ub.reading_status,
        ub.is_favorite,
        ub.rating,
        ub.added_at,
        b.title,
        b.author,
        b.cover_image,
        b.total_pages,
        ub.last_page_read
    FROM user_book ub
    INNER JOIN book b ON ub.id_book = b.id_book
    WHERE ub.id_user = ?
";

if ($filter === 'favorites') {
    $sqlBooks .= " AND ub.is_favorite = 1";
}

$sqlBooks .= " ORDER BY $orderBy";

$stmtBooks = mysqli_prepare($conn, $sqlBooks);
mysqli_stmt_bind_param($stmtBooks, "i", $idUser);
mysqli_stmt_execute($stmtBooks);

$resultBooks = mysqli_stmt_get_result($stmtBooks);

$books = [];

while ($row = mysqli_fetch_assoc($resultBooks)) {
    $books[] = $row;
}

mysqli_stmt_close($stmtBooks);


// Fungsi cover buku
function getLibraryCover($coverImage) {
    if (!empty($coverImage)) {
        return '/book-tracker/' . ltrim($coverImage, '/');
    }

    return null;
}
?>

<div class="library-page">

    <!-- Library Header -->
    <section class="library-header">

        <div>
            <h1>My Library</h1>

            <p>
                <?= $totalBooks; ?>
                <?= $totalBooks === 1 ? 'book' : 'books'; ?> in your collection
            </p>
        </div>

        <!-- Sort By -->
        <div class="library-sort">
            <label for="sortBooks">Sort By</label>

            <select id="sortBooks" name="sort">
                <option value="recently_added" <?= $sort === 'recently_added' ? 'selected' : ''; ?>>
                    Recently Added
                </option>

                <option value="alphabetical" <?= $sort === 'alphabetical' ? 'selected' : ''; ?>>
                    Alphabetical
                </option>

                <option value="recently_viewed" <?= $sort === 'recently_viewed' ? 'selected' : ''; ?>>
                    Recently Viewed
                </option>

                <option value="recently_updated" <?= $sort === 'recently_updated' ? 'selected' : ''; ?>>
                    Recently Updated
                </option>

                <option value="recently_read" <?= $sort === 'recently_read' ? 'selected' : ''; ?>>
                    Recently Read
                </option>
            </select>
        </div>

    </section>


    <!-- Library Filter -->
    <section class="library-content">

        <div class="library-tabs">

            <a
                href="?filter=all&sort=<?= urlencode($sort); ?>"
                class="library-tab <?= $filter === 'all' ? 'active' : ''; ?>"
            >
                All
                <span><?= $totalBooks; ?></span>
            </a>

            <a
                href="?filter=favorites&sort=<?= urlencode($sort); ?>"
                class="library-tab <?= $filter === 'favorites' ? 'active' : ''; ?>"
            >
                Favorites
                <span><?= $totalFavorites; ?></span>
            </a>

        </div>


        <!-- Book Grid -->
        <?php if (count($books) > 0): ?>

            <div class="library-grid">

                <?php foreach ($books as $book): ?>

                    <?php $cover = getLibraryCover($book['cover_image']); ?>

                    <a
                        href="book-detail.php?id=<?= (int) $book['id_userbook']; ?>"
                        class="library-book-card"
                    >

                        <div class="library-book-cover">

                            <?php if ($cover): ?>

                                <img
                                    src="<?= htmlspecialchars($cover); ?>"
                                    alt="<?= htmlspecialchars($book['title']); ?>"
                                >

                            <?php else: ?>

                                <div class="library-cover-placeholder">
                                    <span><?= htmlspecialchars($book['title']); ?></span>
                                </div>

                            <?php endif; ?>

                            <?php if ((int) $book['is_favorite'] === 1): ?>
                                <span class="library-favorite-mark">♥</span>
                            <?php endif; ?>

                        </div>


                        <div class="library-book-info">

                            <h3>
                                <?= htmlspecialchars($book['title']); ?>
                            </h3>

                            <p class="library-book-author">
                                <?= htmlspecialchars($book['author'] ?? 'Unknown author'); ?>
                            </p>

                            <span class="library-book-status">
                                <?= htmlspecialchars($book['reading_status']); ?>
                            </span>

                            <?php if ($book['rating'] !== null): ?>
                                <p class="library-book-rating">
                                    ★ <?= number_format((float) $book['rating'], 1); ?>/5
                                </p>
                            <?php endif; ?>

                        </div>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="library-empty-state">

                <?php if ($filter === 'favorites'): ?>

                    <h3>No favorite books yet</h3>
                    <p>Books you mark as favorite will appear here.</p>

                <?php else: ?>

                    <h3>Your library is empty</h3>
                    <p>Start building your collection by adding your first book.</p>

                    <a href="add-book.php" class="library-add-button">
                        Add Your First Book
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

<script src="/book-tracker/js/library.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>