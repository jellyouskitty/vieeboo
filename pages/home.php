<?php
// ==========================================
// SESSION AND DATABASE
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Home';
$activePage = 'home';
$pageCss = 'home.css';

require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['id_user'])) {
    header('Location: ../auth/login.php');
    exit();
}

$idUser = (int) $_SESSION['id_user'];

$userName = $_SESSION['name']
    ?? $_SESSION['username']
    ?? 'Reader';


// ==========================================
// SAVE OR UPDATE HOME FAVORITE
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['favorite_slot'], $_POST['favorite_book'])
) {
    $slot = (int) $_POST['favorite_slot'];
    $selectedBook = (int) $_POST['favorite_book'];

    if ($slot >= 1 && $slot <= 5 && $selectedBook > 0) {

        $checkSql = "
            SELECT id_userbook
            FROM user_book
            WHERE id_userbook = ?
              AND id_user = ?
              AND is_favorite = 1
            LIMIT 1
        ";

        $checkStmt = mysqli_prepare($conn, $checkSql);

        mysqli_stmt_bind_param(
            $checkStmt,
            "ii",
            $selectedBook,
            $idUser
        );

        mysqli_stmt_execute($checkStmt);

        $checkResult = mysqli_stmt_get_result($checkStmt);
        $validBook = mysqli_fetch_assoc($checkResult);

        mysqli_stmt_close($checkStmt);

        if ($validBook) {

            $saveSql = "
                INSERT INTO home_favorite
                    (id_user, id_userbook, slot_number)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    id_userbook = VALUES(id_userbook)
            ";

            $saveStmt = mysqli_prepare($conn, $saveSql);

            mysqli_stmt_bind_param(
                $saveStmt,
                "iii",
                $idUser,
                $selectedBook,
                $slot
            );

            mysqli_stmt_execute($saveStmt);
            mysqli_stmt_close($saveStmt);
        }
    }

    header('Location: home.php');
    exit();
}


// ==========================================
// INITIALIZE FAVORITE SLOTS
// ==========================================

$favoriteSlots = [];

for ($i = 1; $i <= 5; $i++) {
    $favoriteSlots[$i] = null;
}


// ==========================================
// GET SAVED HOME FAVORITES
// ==========================================

$sqlFavorites = "
    SELECT
        hf.slot_number,
        ub.id_userbook,
        b.title,
        b.author,
        b.cover_image
    FROM home_favorite hf
    INNER JOIN user_book ub
        ON hf.id_userbook = ub.id_userbook
        AND hf.id_user = ub.id_user
    INNER JOIN book b
        ON ub.id_book = b.id_book
    WHERE hf.id_user = ?
      AND ub.is_favorite = 1
    ORDER BY hf.slot_number ASC
";

$stmtFavorites = mysqli_prepare($conn, $sqlFavorites);

mysqli_stmt_bind_param($stmtFavorites, "i", $idUser);
mysqli_stmt_execute($stmtFavorites);

$resultFavorites = mysqli_stmt_get_result($stmtFavorites);

while ($row = mysqli_fetch_assoc($resultFavorites)) {
    $slotNumber = (int) $row['slot_number'];

    if ($slotNumber >= 1 && $slotNumber <= 5) {
        $favoriteSlots[$slotNumber] = $row;
    }
}

mysqli_stmt_close($stmtFavorites);


// ==========================================
// GET AVAILABLE FAVORITE BOOKS
// ==========================================

$availableFavorites = [];

$availableSql = "
    SELECT
        ub.id_userbook,
        b.title,
        b.author
    FROM user_book ub
    INNER JOIN book b
        ON ub.id_book = b.id_book
    WHERE ub.id_user = ?
      AND ub.is_favorite = 1
    ORDER BY b.title ASC
";

$availableStmt = mysqli_prepare($conn, $availableSql);

mysqli_stmt_bind_param($availableStmt, "i", $idUser);
mysqli_stmt_execute($availableStmt);

$availableResult = mysqli_stmt_get_result($availableStmt);

while ($availableRow = mysqli_fetch_assoc($availableResult)) {
    $availableFavorites[] = $availableRow;
}

mysqli_stmt_close($availableStmt);


// ==========================================
// GET RECENT ACTIVITY
// ==========================================

$sqlActivity = "
    SELECT
        ub.id_userbook,
        ub.reading_status,
        ub.last_read_at,
        ub.last_viewed_at,
        ub.added_at,
        ub.rating,
        ub.notes,
        b.title,
        b.author,
        b.cover_image,

        GREATEST(
            COALESCE(ub.last_read_at, '1000-01-01 00:00:00'),
            COALESCE(ub.last_viewed_at, '1000-01-01 00:00:00'),
            COALESCE(ub.updated_at, '1000-01-01 00:00:00'),
            ub.added_at
        ) AS activity_date

    FROM user_book ub
    INNER JOIN book b
        ON ub.id_book = b.id_book

    WHERE ub.id_user = ?

    ORDER BY activity_date DESC
    LIMIT 4
";

$stmtActivity = mysqli_prepare($conn, $sqlActivity);

mysqli_stmt_bind_param($stmtActivity, "i", $idUser);
mysqli_stmt_execute($stmtActivity);

$resultActivities = mysqli_stmt_get_result($stmtActivity);

$activities = [];

while ($row = mysqli_fetch_assoc($resultActivities)) {
    $activities[] = $row;
}

mysqli_stmt_close($stmtActivity);


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function getBookCover($coverImage)
{
    if (!empty($coverImage)) {
        return '/book-tracker/' . ltrim($coverImage, '/');
    }

    return null;
}

function escapeHome($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


// ==========================================
// LOAD LAYOUT
// ==========================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="home-page">

    <!-- HOME HEADER -->
    <section class="home-header">

        <div>
            <h1 class="home-greeting">
                Hello, <?= escapeHome($userName); ?>!
            </h1>

            <p class="home-subtitle">
                Ready to continue your reading journey?
            </p>
        </div>

        <div class="home-logo">
            Vieboo
        </div>

    </section>


    <!-- FAVORITES -->
    <section class="home-section">

        <div class="home-section-header">
            <div>
                <h2>Favorites</h2>
            </div>
        </div>

        <div class="home-favorites">

            <?php foreach ($favoriteSlots as $slotNumber => $book): ?>

                <?php if ($book): ?>

                    <?php $cover = getBookCover($book['cover_image']); ?>

                    <button
                        type="button"
                        class="favorite-card favorite-filled favorite-slot-button"
                        data-favorite-slot="<?= (int) $slotNumber; ?>"
                        data-favorite-book="<?= (int) $book['id_userbook']; ?>"
                        aria-label="Change favorite book in slot <?= (int) $slotNumber; ?>"
                    >

                        <span class="favorite-cover">

                            <?php if ($cover): ?>

                                <img
                                    src="<?= escapeHome($cover); ?>"
                                    alt="<?= escapeHome($book['title']); ?>"
                                >

                            <?php else: ?>

                                <span class="cover-placeholder">
                                    <?= escapeHome($book['title']); ?>
                                </span>

                            <?php endif; ?>

                        </span>

                        <span class="favorite-title">
                            <?= escapeHome($book['title']); ?>
                        </span>

                        <span class="favorite-author">
                            <?= escapeHome($book['author'] ?? 'Unknown author'); ?>
                        </span>

                    </button>

                <?php else: ?>

                    <button
                        type="button"
                        class="favorite-card favorite-empty favorite-slot-button"
                        data-favorite-slot="<?= (int) $slotNumber; ?>"
                        aria-label="Add a favorite book to slot <?= (int) $slotNumber; ?>"
                    >

                        <span class="favorite-cover">
                            <span class="favorite-plus">+</span>
                        </span>

                        <span class="favorite-title">
                            Empty Slot
                        </span>

                        <span class="favorite-author">
                            Add a favorite book
                        </span>

                    </button>

                <?php endif; ?>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- ADD / CHANGE FAVORITE MODAL -->
    <div
        class="favorite-modal"
        id="favoriteModal"
        aria-hidden="true"
    >

        <div
            class="favorite-modal-content"
            role="dialog"
            aria-modal="true"
            aria-labelledby="favoriteModalTitle"
        >

            <button
                type="button"
                class="favorite-modal-close"
                id="closeFavoriteModal"
                aria-label="Close"
            >
                &times;
            </button>

            <div class="favorite-modal-heading">

                <h3 id="favoriteModalTitle">
                    Add a Favorite Book
                </h3>

                <p id="favoriteModalDescription">
                    Choose a book from your favorite collection
                    to display on your Home page.
                </p>

            </div>

            <?php if (count($availableFavorites) > 0): ?>

                <form method="POST" action="home.php">

                    <input
                        type="hidden"
                        name="favorite_slot"
                        id="favoriteSlotInput"
                    >

                    <div class="favorite-modal-form-group">

                        <label for="favoriteBookSelect">
                            Choose from your library
                        </label>

                        <select
                            name="favorite_book"
                            id="favoriteBookSelect"
                            required
                        >

                            <option value="" selected disabled>
                                Select a favorite book
                            </option>

                            <?php foreach ($availableFavorites as $favoriteOption): ?>

                                <option
                                    value="<?= (int) $favoriteOption['id_userbook']; ?>"
                                >
                                    <?= escapeHome($favoriteOption['title']); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <button
                        type="submit"
                        class="favorite-modal-save"
                        id="favoriteModalSave"
                    >
                        Add to Home
                    </button>

                </form>

            <?php else: ?>

                <div class="favorite-modal-empty">
                    <p>No favorite books available yet.</p>

                    <span>
                        Mark a book as favorite in your Library
                        or Activity before adding it here.
                    </span>
                </div>

            <?php endif; ?>

        </div>

    </div>


    <!-- RECENT ACTIVITY -->
    <section class="home-section">

        <div class="home-section-header">

            <div>
                <h2>Recent Activity</h2>
            </div>

            <a
                href="/book-tracker/pages/activity.php"
                class="see-all-link"
            >
                See all
            </a>

        </div>


        <?php if (count($activities) > 0): ?>

            <div class="recent-activity-list">

                <?php foreach ($activities as $activity): ?>

                    <?php
                    $cover = getBookCover($activity['cover_image']);

                    if (!empty($activity['last_read_at'])) {
                        $activityLabel = 'Last Read';
                    } elseif (!empty($activity['last_viewed_at'])) {
                        $activityLabel = 'Recently Viewed';
                    } else {
                        $activityLabel = 'Added to Library';
                    }

                    $rating = $activity['rating'] !== null
                        ? number_format((float) $activity['rating'], 1)
                        : '';
                    ?>

                    <button
                        type="button"
                        class="activity-card"

                        data-activity-title="<?= escapeHome($activity['title']); ?>"
                        data-activity-author="<?= escapeHome($activity['author'] ?? 'Unknown author'); ?>"
                        data-activity-cover="<?= escapeHome($cover ?? ''); ?>"
                        data-activity-rating="<?= escapeHome($rating); ?>"
                        data-activity-notes="<?= escapeHome($activity['notes'] ?? ''); ?>"
                        data-activity-status="<?= escapeHome($activity['reading_status']); ?>"
                        data-activity-edit="edit-book.php?id=<?= (int) $activity['id_userbook']; ?>"
                    >

                        <div class="activity-cover">

                            <?php if ($cover): ?>

                                <img
                                    src="<?= escapeHome($cover); ?>"
                                    alt="<?= escapeHome($activity['title']); ?>"
                                >

                            <?php else: ?>

                                <div class="cover-placeholder">
                                    <span>
                                        <?= escapeHome($activity['title']); ?>
                                    </span>
                                </div>

                            <?php endif; ?>

                        </div>


                        <div class="activity-info">

                            <span class="activity-label">
                                <?= escapeHome($activityLabel); ?>
                            </span>

                            <h3>
                                <?= escapeHome($activity['title']); ?>
                            </h3>

                            <p class="activity-author">
                                <?= escapeHome($activity['author'] ?? 'Unknown author'); ?>
                            </p>

                            <span class="activity-status">
                                <?= escapeHome($activity['reading_status']); ?>
                            </span>

                        </div>

                    </button>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="home-empty-state">

                <p>No recent activity yet.</p>

                <span>
                    Your reading activity will appear here.
                </span>

            </div>

        <?php endif; ?>

    </section>

</div>


<!-- RECENT ACTIVITY DETAIL MODAL -->
<div
    class="activity-modal"
    id="activityModal"
    aria-hidden="true"
>

    <div
        class="activity-modal-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="activityModalTitle"
    >

        <button
            type="button"
            class="activity-modal-close"
            id="closeActivityModal"
            aria-label="Close"
        >
            &times;
        </button>


        <div class="activity-modal-book">

            <div class="activity-modal-cover" id="activityModalCover">
                <img
                    src=""
                    alt=""
                    id="activityModalImage"
                >

                <div
                    class="activity-modal-cover-placeholder"
                    id="activityModalPlaceholder"
                >
                    Book Cover
                </div>
            </div>


            <div class="activity-modal-info">

                <span
                    class="activity-modal-status"
                    id="activityModalStatus"
                ></span>

                <h3 id="activityModalTitle"></h3>

                <p
                    class="activity-modal-author"
                    id="activityModalAuthor"
                ></p>

                <div class="activity-modal-rating" id="activityModalRating"></div>

            </div>

        </div>


        <div class="activity-modal-review">

            <h4>Review</h4>

            <p id="activityModalNotes">
                No reading review yet.
            </p>

        </div>


        <div class="activity-modal-actions">

            <button
                type="button"
                class="activity-modal-edit"
                id="activityModalEdit"
            >
                Edit Book
            </button>

        </div>

    </div>

</div>


<script src="/book-tracker/js/home.js"></script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>