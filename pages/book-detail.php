
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['id_user'])) {
    header('Location: /book-tracker/auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$idUser = (int) $_SESSION['id_user'];
$idUserBook = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$deleteError = '';

if (empty($_SESSION['delete_book_token'])) {
    $_SESSION['delete_book_token'] = bin2hex(random_bytes(32));
}


// ==========================================
// DELETE BOOK
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {

    $token = $_POST['delete_token'] ?? '';

    if (
        empty($_SESSION['delete_book_token']) ||
        !hash_equals($_SESSION['delete_book_token'], $token)
    ) {
        exit('Invalid request.');
    }

    mysqli_begin_transaction($conn);

    try {

        // Make sure this book belongs to the logged-in user.
        // Lock the related book record while processing deletion.
        $checkSql = "
            SELECT ub.id_book
            FROM user_book ub
            INNER JOIN book b ON ub.id_book = b.id_book
            WHERE ub.id_userbook = ?
              AND ub.id_user = ?
            FOR UPDATE
        ";

        $checkStmt = mysqli_prepare($conn, $checkSql);

        mysqli_stmt_bind_param(
            $checkStmt,
            "ii",
            $idUserBook,
            $idUser
        );

        mysqli_stmt_execute($checkStmt);

        $checkResult = mysqli_stmt_get_result($checkStmt);
        $bookRecord = mysqli_fetch_assoc($checkResult);

        mysqli_stmt_close($checkStmt);

        if (!$bookRecord) {
            throw new Exception('Book not found.');
        }

        $idBook = (int) $bookRecord['id_book'];


        // Remove this user's Home Favorite slot.
        $deleteHomeFavorite = mysqli_prepare(
            $conn,
            "DELETE FROM home_favorite
             WHERE id_userbook = ?
               AND id_user = ?"
        );

        mysqli_stmt_bind_param(
            $deleteHomeFavorite,
            "ii",
            $idUserBook,
            $idUser
        );

        mysqli_stmt_execute($deleteHomeFavorite);
        mysqli_stmt_close($deleteHomeFavorite);


        // Remove genre relations.
        $deleteGenre = mysqli_prepare(
            $conn,
            "DELETE FROM user_book_genre
             WHERE id_userbook = ?"
        );

        mysqli_stmt_bind_param(
            $deleteGenre,
            "i",
            $idUserBook
        );

        mysqli_stmt_execute($deleteGenre);
        mysqli_stmt_close($deleteGenre);


        // Remove the user's book collection record.
        $deleteUserBook = mysqli_prepare(
            $conn,
            "DELETE FROM user_book
             WHERE id_userbook = ?
               AND id_user = ?"
        );

        mysqli_stmt_bind_param(
            $deleteUserBook,
            "ii",
            $idUserBook,
            $idUser
        );

        mysqli_stmt_execute($deleteUserBook);

        $deletedRows = mysqli_stmt_affected_rows($deleteUserBook);

        mysqli_stmt_close($deleteUserBook);

        if ($deletedRows !== 1) {
            throw new Exception('Unable to delete book collection.');
        }


        // Check whether the book is still used by another user.
        $countStmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS total
             FROM user_book
             WHERE id_book = ?"
        );

        mysqli_stmt_bind_param(
            $countStmt,
            "i",
            $idBook
        );

        mysqli_stmt_execute($countStmt);

        $countResult = mysqli_stmt_get_result($countStmt);
        $usage = mysqli_fetch_assoc($countResult);

        mysqli_stmt_close($countStmt);


        // If nobody uses this book anymore, delete the master record.
        if ((int) $usage['total'] === 0) {

            $deleteMasterBook = mysqli_prepare(
                $conn,
                "DELETE FROM book
                 WHERE id_book = ?"
            );

            mysqli_stmt_bind_param(
                $deleteMasterBook,
                "i",
                $idBook
            );

            mysqli_stmt_execute($deleteMasterBook);
            mysqli_stmt_close($deleteMasterBook);

        }


        mysqli_commit($conn);

        unset($_SESSION['delete_book_token']);

        header('Location: /book-tracker/pages/activity.php');
        exit();

    } catch (Throwable $error) {

        mysqli_rollback($conn);

        $deleteError = 'Unable to delete this book. Please try again.';

    }
}


// ==========================================
// GET BOOK DETAILS
// ==========================================

$sql = "
    SELECT
        ub.id_userbook,
        ub.reading_status,
        ub.is_favorite,
        ub.rating,
        ub.date_started,
        ub.date_finished,
        ub.last_page_read,
        ub.notes,
        ub.added_at,
        ub.updated_at,

        b.id_book,
        b.title,
        b.author,
        b.isbn,
        b.edition,
        b.synopsis,
        b.cover_image,
        b.publisher,
        b.publication_year,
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

    WHERE ub.id_userbook = ?
      AND ub.id_user = ?

    GROUP BY
        ub.id_userbook,
        ub.reading_status,
        ub.is_favorite,
        ub.rating,
        ub.date_started,
        ub.date_finished,
        ub.last_page_read,
        ub.notes,
        ub.added_at,
        ub.updated_at,
        b.id_book,
        b.title,
        b.author,
        b.isbn,
        b.edition,
        b.synopsis,
        b.cover_image,
        b.publisher,
        b.publication_year,
        b.total_pages

    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $idUserBook,
    $idUser
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$book) {
    http_response_code(404);
    exit('Book review not found.');
}


// ==========================================
// UPDATE LAST VIEWED
// ==========================================

$updateStmt = mysqli_prepare(
    $conn,
    "UPDATE user_book
     SET last_viewed_at = NOW()
     WHERE id_userbook = ?
       AND id_user = ?"
);

mysqli_stmt_bind_param(
    $updateStmt,
    "ii",
    $idUserBook,
    $idUser
);

mysqli_stmt_execute($updateStmt);
mysqli_stmt_close($updateStmt);


// ==========================================
// PAGE SETTINGS
// ==========================================

$pageTitle = 'Book Review';
$activePage = 'library';
$pageCss = 'book-detail.css';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';


// ==========================================
// HELPER
// ==========================================

function escapeDetail($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$cover = !empty($book['cover_image'])
    ? '/book-tracker/' . ltrim($book['cover_image'], '/')
    : null;

$rating = $book['rating'] !== null
    ? (float) $book['rating']
    : 0;
?>

<div class="book-detail-page">

    <a href="javascript:history.back()"
       class="detail-back-link"
       aria-label="Go back">

        <img
            src="/book-tracker/assets/icons/chevron-left.svg"
            class="back-desktop"
            alt=""
        >

        <img
            src="/book-tracker/assets/icons/arrow-left.svg"
            class="back-mobile"
            alt=""
        >

    </a>


    <?php if ($deleteError): ?>
        <div class="detail-delete-error">
            <?= escapeDetail($deleteError); ?>
        </div>
    <?php endif; ?>


    <section class="book-detail-card">

        <div class="detail-book-main">

            <div class="detail-cover">

                <?php if ($cover): ?>

                    <img
                        src="<?= escapeDetail($cover); ?>"
                        alt="<?= escapeDetail($book['title']); ?>"
                    >

                <?php else: ?>

                    <div class="detail-cover-placeholder">
                        <?= escapeDetail($book['title']); ?>
                    </div>

                <?php endif; ?>

            </div>


            <div class="detail-book-info">

                <span class="detail-status">
                    <?= escapeDetail($book['reading_status']); ?>
                </span>

                <h1>
                    <?= escapeDetail($book['title']); ?>
                </h1>

                <p class="detail-author">
                    <?= escapeDetail($book['author'] ?: 'Unknown author'); ?>
                </p>


                <?php if (!empty($book['genres'])): ?>

                    <p class="detail-genres">
                        <?= escapeDetail($book['genres']); ?>
                    </p>

                <?php endif; ?>


                <?php if (!empty($book['publisher']) || !empty($book['publication_year'])): ?>

                    <p class="detail-meta">
                        <?= escapeDetail($book['publisher'] ?? ''); ?>

                        <?= !empty($book['publication_year'])
                            ? ' · ' . (int) $book['publication_year']
                            : ''; ?>
                    </p>

                <?php endif; ?>


                <?php if (!empty($book['total_pages'])): ?>

                    <p class="detail-meta">
                        <?= (int) $book['total_pages']; ?> pages
                    </p>

                <?php endif; ?>


                <div class="detail-actions">

                    <a
                        href="edit-book.php?id=<?= (int) $book['id_userbook']; ?>"
                        class="detail-edit-button"
                    >
                        Edit
                    </a>


                    <!-- OPEN CUSTOM DELETE MODAL -->
                    <button
                        type="button"
                        class="detail-delete-button"
                        id="openDeleteModal"
                    >
                        Delete
                    </button>

                </div>

            </div>

        </div>


        <?php if (!empty($book['synopsis'])): ?>

            <section class="detail-section">

                <h2>Synopsis</h2>

                <p>
                    <?= nl2br(escapeDetail($book['synopsis'])); ?>
                </p>

            </section>

        <?php endif; ?>


        <section class="detail-section review-section">

            <h2>My Review</h2>


            <?php if ($rating > 0): ?>

                <div class="detail-rating">

                    <?php for ($i = 1; $i <= 5; $i++): ?>

                        <?php
                        $fraction = $rating - ($i - 1);

                        $starIcon = $fraction >= 1
                            ? 'star-full.svg'
                            : ($fraction >= 0.5
                                ? 'star-half.svg'
                                : 'star.svg');
                        ?>

                        <img
                            src="/book-tracker/assets/icons/<?= $starIcon; ?>"
                            alt=""
                        >

                    <?php endfor; ?>

                    <span>
                        <?= number_format($rating, 1); ?>/5
                    </span>

                </div>

            <?php else: ?>

                <p class="detail-muted">
                    No rating added yet.
                </p>

            <?php endif; ?>


            <?php if (!empty($book['notes'])): ?>

                <div class="detail-comment">

                    <h3>Comment</h3>

                    <p>
                        <?= nl2br(escapeDetail($book['notes'])); ?>
                    </p>

                </div>

            <?php else: ?>

                <p class="detail-muted">
                    No comment added yet.
                </p>

            <?php endif; ?>

        </section>

    </section>

</div>


<!-- ======================================
     CUSTOM DELETE CONFIRMATION MODAL
====================================== -->

<div
    class="delete-confirm-modal"
    id="deleteConfirmModal"
    aria-hidden="true"
>

    <div
        class="delete-confirm-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteModalTitle"
    >

        <div class="delete-modal-icon">
            !
        </div>


        <h2 id="deleteModalTitle">
            Delete this book?
        </h2>


        <p>
            Are you sure you want to delete
            <strong><?= escapeDetail($book['title']); ?></strong>
            from your library?
        </p>

        <span class="delete-modal-note">
            This action cannot be undone.
        </span>


        <div class="delete-modal-actions">

            <button
                type="button"
                class="delete-modal-cancel"
                id="cancelDelete"
            >
                Cancel
            </button>


            <form method="POST" action="book-detail.php?id=<?= (int) $idUserBook; ?>">

                <input
                    type="hidden"
                    name="delete_token"
                    value="<?= escapeDetail($_SESSION['delete_book_token']); ?>"
                >

                <button
                    type="submit"
                    name="delete_book"
                    value="1"
                    class="delete-modal-confirm"
                >
                    Delete
                </button>

            </form>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('deleteConfirmModal');
    const openButton = document.getElementById('openDeleteModal');
    const cancelButton = document.getElementById('cancelDelete');

    if (!modal || !openButton || !cancelButton) {
        return;
    }

    function openModal() {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        cancelButton.focus();
    }

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

        openButton.focus();
    }

    openButton.addEventListener('click', openModal);

    cancelButton.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            modal.classList.contains('is-open')
        ) {
            closeModal();
        }
    });

});
</script>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
