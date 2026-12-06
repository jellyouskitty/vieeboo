
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header('Location: /book-tracker/auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$idUser = (int) $_SESSION['id_user'];
$idUserBook = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idUserBook <= 0) {
    exit('Invalid book ID.');
}

$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

// Ambil buku milik user
$sql = "SELECT
            ub.id_userbook,
            ub.id_book,
            ub.reading_status,
            ub.is_favorite,
            ub.rating,
            ub.date_started,
            ub.date_finished,
            ub.last_page_read,
            ub.notes,
            b.title,
            b.author,
            b.isbn,
            b.edition,
            b.synopsis,
            b.cover_image,
            b.publisher,
            b.publication_year,
            b.total_pages
        FROM user_book ub
        INNER JOIN book b ON ub.id_book = b.id_book
        WHERE ub.id_userbook = ? AND ub.id_user = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $idUserBook, $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$book) {
    http_response_code(404);
    exit('Book not found.');
}

// Ambil semua genre
$genres = [];

$resultGenres = mysqli_query(
    $conn,
    "SELECT id_genre, genre_name FROM genre ORDER BY genre_name ASC"
);

while ($genre = mysqli_fetch_assoc($resultGenres)) {
    $genres[] = $genre;
}

// Ambil genre buku
$selectedGenres = [];

$genreStmt = mysqli_prepare(
    $conn,
    "SELECT id_genre FROM user_book_genre WHERE id_userbook = ?"
);

mysqli_stmt_bind_param($genreStmt, "i", $idUserBook);
mysqli_stmt_execute($genreStmt);

$genreResult = mysqli_stmt_get_result($genreStmt);

while ($row = mysqli_fetch_assoc($genreResult)) {
    $selectedGenres[] = (int) $row['id_genre'];
}

mysqli_stmt_close($genreStmt);

$errors = [];

$allowedStatuses = [
    'Want to Read',
    'Current Reading',
    'Read'
];

$form = [
    'title' => $book['title'],
    'author' => $book['author'],
    'isbn' => $book['isbn'],
    'edition' => $book['edition'],
    'publisher' => $book['publisher'],
    'publication_year' => $book['publication_year'],
    'total_pages' => $book['total_pages'],
    'synopsis' => $book['synopsis'],
    'reading_status' => $book['reading_status'],
    'date_started' => $book['date_started'],
    'date_finished' => $book['date_finished'],
    'last_page_read' => $book['last_page_read'],
    'rating' => $book['rating'],
    'notes' => $book['notes']
];

$isFavorite = (int) $book['is_favorite'];
$currentCover = $book['cover_image'];
$newCoverPath = null;
$newGenresInput = '';

if (empty($_SESSION['edit_book_token'])) {
    $_SESSION['edit_book_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['edit_token']) ||
        !hash_equals($_SESSION['edit_book_token'], $_POST['edit_token'])
    ) {
        exit('Invalid request.');
    }

    foreach ($form as $key => $value) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $isFavorite = isset($_POST['is_favorite']) ? 1 : 0;

    $selectedGenres = $_POST['genres'] ?? [];

    if (!is_array($selectedGenres)) {
        $selectedGenres = [];
    }

    $newGenresInput = trim($_POST['new_genres'] ?? '');

    $newGenres = [];

    if ($newGenresInput !== '') {
        $newGenres = array_filter(
            array_map('trim', explode(',', $newGenresInput))
        );

        foreach ($newGenres as $genreName) {
            if (mb_strlen($genreName) > 100) {
                $errors[] = 'Genre name cannot exceed 100 characters.';
                break;
            }
        }
    }

    // Validasi
    if ($form['title'] === '') {
        $errors[] = 'Book title is required.';
    }

    if (!in_array($form['reading_status'], $allowedStatuses, true)) {
        $errors[] = 'Invalid reading status.';
    }

    if (
        $form['total_pages'] !== '' &&
        (!ctype_digit($form['total_pages']) || (int) $form['total_pages'] < 1)
    ) {
        $errors[] = 'Total pages must be a positive number.';
    }

    if (
        $form['last_page_read'] !== '' &&
        (!ctype_digit($form['last_page_read']) || (int) $form['last_page_read'] < 0)
    ) {
        $errors[] = 'Reading progress must be a valid page number.';
    }

    if (
        $form['rating'] !== '' &&
        (
            !is_numeric($form['rating']) ||
            (float) $form['rating'] < 0 ||
            (float) $form['rating'] > 5 ||
            fmod((float) $form['rating'] * 2, 1) != 0
        )
    ) {
        $errors[] = 'Rating must be between 0 and 5, in half-star increments.';
    }

    if (
        $form['publication_year'] !== '' &&
        (
            !ctype_digit($form['publication_year']) ||
            (int) $form['publication_year'] < 1000 ||
            (int) $form['publication_year'] > 2155
        )
    ) {
        $errors[] = 'Please enter a valid publication year.';
    }

    if (
        $form['reading_status'] === 'Current Reading' &&
        $form['date_started'] === ''
    ) {
        $errors[] = 'Start date is required for Current Reading.';
    }

    if (
        $form['reading_status'] === 'Read' &&
        $form['date_finished'] === ''
    ) {
        $errors[] = 'Finish date is required for Read books.';
    }

    if (
        $form['total_pages'] !== '' &&
        $form['last_page_read'] !== '' &&
        (int) $form['last_page_read'] > (int) $form['total_pages']
    ) {
        $errors[] = 'Reading progress cannot exceed total pages.';
    }

    if (
        $form['date_started'] !== '' &&
        $form['date_finished'] !== '' &&
        $form['date_finished'] < $form['date_started']
    ) {
        $errors[] = 'Finish date cannot be earlier than start date.';
    }

    foreach ($selectedGenres as $genreId) {
        if (!ctype_digit((string) $genreId)) {
            $errors[] = 'Invalid genre selected.';
            break;
        }
    }

    // Upload cover baru
    if (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Cover upload failed.';
        } else {
            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $fileType = mime_content_type($_FILES['cover_image']['tmp_name']);

            if (!isset($allowedTypes[$fileType])) {
                $errors[] = 'Cover must be JPG, PNG, or WEBP.';
            } elseif ($_FILES['cover_image']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Cover size must not exceed 2 MB.';
            } else {
                $extension = $allowedTypes[$fileType];
                $fileName = uniqid('cover_', true) . '.' . $extension;

                $uploadDirectory = __DIR__ . '/../uploads/covers/';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }

                if (
                    move_uploaded_file(
                        $_FILES['cover_image']['tmp_name'],
                        $uploadDirectory . $fileName
                    )
                ) {
                    $newCoverPath = 'uploads/covers/' . $fileName;
                } else {
                    $errors[] = 'Unable to save cover image.';
                }
            }
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);

        try {
            // Ambil ulang buku dan pastikan masih milik user
            $checkStmt = mysqli_prepare(
                $conn,
                "SELECT ub.id_book, b.cover_image
                 FROM user_book ub
                 INNER JOIN book b ON ub.id_book = b.id_book
                 WHERE ub.id_userbook = ? AND ub.id_user = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($checkStmt, "ii", $idUserBook, $idUser);
            mysqli_stmt_execute($checkStmt);

            $checkResult = mysqli_stmt_get_result($checkStmt);
            $currentBook = mysqli_fetch_assoc($checkResult);

            mysqli_stmt_close($checkStmt);

            if (!$currentBook) {
                throw new Exception('Book not found.');
            }

            $idBook = (int) $currentBook['id_book'];

            $finalCover = $newCoverPath !== null
                ? $newCoverPath
                : $currentBook['cover_image'];

            // UPDATE data buku pada baris yang sama
            $updateBook = mysqli_prepare(
                $conn,
                "UPDATE book SET
                    title = ?,
                    author = ?,
                    isbn = NULLIF(?, ''),
                    edition = ?,
                    synopsis = ?,
                    cover_image = ?,
                    publisher = ?,
                    publication_year = NULLIF(?, ''),
                    total_pages = NULLIF(?, '')
                 WHERE id_book = ?"
            );

            mysqli_stmt_bind_param(
                $updateBook,
                "sssssssssi",
                $form['title'],
                $form['author'],
                $form['isbn'],
                $form['edition'],
                $form['synopsis'],
                $finalCover,
                $form['publisher'],
                $form['publication_year'],
                $form['total_pages'],
                $idBook
            );

            mysqli_stmt_execute($updateBook);
            mysqli_stmt_close($updateBook);

            // Update informasi membaca milik user
            $updateUserBook = mysqli_prepare(
                $conn,
                "UPDATE user_book SET
                    reading_status = ?,
                    is_favorite = ?,
                    rating = NULLIF(?, ''),
                    date_started = NULLIF(?, ''),
                    date_finished = NULLIF(?, ''),
                    last_page_read = NULLIF(?, ''),
                    notes = NULLIF(?, '')
                 WHERE id_userbook = ? AND id_user = ?"
            );

            mysqli_stmt_bind_param(
                $updateUserBook,
                "sisssssii",
                $form['reading_status'],
                $isFavorite,
                $form['rating'],
                $form['date_started'],
                $form['date_finished'],
                $form['last_page_read'],
                $form['notes'],
                $idUserBook,
                $idUser
            );

            mysqli_stmt_execute($updateUserBook);
            mysqli_stmt_close($updateUserBook);

            // Validasi dan kumpulkan genre terpilih
            $genreIds = [];

            foreach ($selectedGenres as $genreId) {
                $genreId = (int) $genreId;

                $checkGenre = mysqli_prepare(
                    $conn,
                    "SELECT id_genre FROM genre WHERE id_genre = ?"
                );

                mysqli_stmt_bind_param($checkGenre, "i", $genreId);
                mysqli_stmt_execute($checkGenre);

                $genreResult = mysqli_stmt_get_result($checkGenre);
                $existingGenre = mysqli_fetch_assoc($genreResult);

                mysqli_stmt_close($checkGenre);

                if ($existingGenre) {
                    $genreIds[] = $genreId;
                }
            }

            // Tambahkan genre baru
            foreach ($newGenres as $genreName) {
                $findGenre = mysqli_prepare(
                    $conn,
                    "SELECT id_genre FROM genre
                     WHERE genre_name = ? LIMIT 1"
                );

                mysqli_stmt_bind_param($findGenre, "s", $genreName);
                mysqli_stmt_execute($findGenre);

                $findResult = mysqli_stmt_get_result($findGenre);
                $existingGenre = mysqli_fetch_assoc($findResult);

                mysqli_stmt_close($findGenre);

                if ($existingGenre) {
                    $genreIds[] = (int) $existingGenre['id_genre'];
                } else {
                    $insertGenre = mysqli_prepare(
                        $conn,
                        "INSERT INTO genre (id_user, genre_name)
                         VALUES (?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $insertGenre,
                        "is",
                        $idUser,
                        $genreName
                    );

                    mysqli_stmt_execute($insertGenre);
                    $genreIds[] = mysqli_insert_id($conn);
                    mysqli_stmt_close($insertGenre);
                }
            }

            $genreIds = array_unique($genreIds);

            // Hapus relasi genre lama
            $deleteGenres = mysqli_prepare(
                $conn,
                "DELETE FROM user_book_genre WHERE id_userbook = ?"
            );

            mysqli_stmt_bind_param($deleteGenres, "i", $idUserBook);
            mysqli_stmt_execute($deleteGenres);
            mysqli_stmt_close($deleteGenres);

            // Simpan relasi genre baru
            foreach ($genreIds as $genreId) {
                $insertRelation = mysqli_prepare(
                    $conn,
                    "INSERT INTO user_book_genre (id_userbook, id_genre)
                     VALUES (?, ?)"
                );

                mysqli_stmt_bind_param(
                    $insertRelation,
                    "ii",
                    $idUserBook,
                    $genreId
                );

                mysqli_stmt_execute($insertRelation);
                mysqli_stmt_close($insertRelation);
            }

            mysqli_commit($conn);

            unset($_SESSION['edit_book_token']);

            header('Location: book-detail.php?id=' . $idUserBook . '&updated=1');
            exit();

        } catch (Throwable $error) {
            mysqli_rollback($conn);

            if (
                $newCoverPath !== null &&
                file_exists(__DIR__ . '/../' . $newCoverPath)
            ) {
                unlink(__DIR__ . '/../' . $newCoverPath);
            }

            $errors[] = $error->getMessage();
        }
    }
}

$pageTitle = 'Edit Book';
$activePage = 'library';
$pageCss = 'edit-book.css';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$coverToShow = $newCoverPath ?? $currentCover;

$coverUrl = !empty($coverToShow)
    ? '/book-tracker/' . ltrim($coverToShow, '/')
    : '';
?>

<div class="edit-book-page">

    <form method="POST" enctype="multipart/form-data" class="edit-book-form">

        <input
            type="hidden"
            name="edit_token"
            value="<?= $escape($_SESSION['edit_book_token']); ?>"
        >

        <div class="edit-book-topbar">

            <a href="book-detail.php?id=<?= $idUserBook; ?>"
               class="edit-back-link"
               aria-label="Back to book detail">

                <img
                    src="/book-tracker/assets/icons/chevron-left.svg"
                    class="desktop-back-icon"
                    alt=""
                >

                <img
                    src="/book-tracker/assets/icons/arrow-left.svg"
                    class="mobile-back-icon"
                    alt=""
                >
            </a>

            <div>
                <h1>Edit Book</h1>
                <p>Update your book information.</p>
            </div>

            <button type="submit" class="mobile-save-button" aria-label="Save changes">
                <img src="/book-tracker/assets/icons/check.svg" alt="">
            </button>

        </div>

        <?php if (!empty($errors)): ?>
            <div class="edit-book-errors">
                <?php foreach ($errors as $error): ?>
                    <p><?= $escape($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="edit-form-section">
            <h2>Book Cover</h2>

            <div class="edit-cover-layout">
                <label for="cover_image" class="edit-cover-picker">

                    <span
                        class="edit-cover-placeholder"
                        id="editCoverPlaceholder"
                        style="<?= $coverUrl ? 'display:none;' : ''; ?>"
                    >
                        <span>+</span>
                        <small>Change Cover</small>
                    </span>

                    <img
                        src="<?= $escape($coverUrl); ?>"
                        alt="Book cover preview"
                        id="editCoverPreview"
                        class="edit-cover-preview"
                        style="<?= $coverUrl ? 'display:block;' : 'display:none;'; ?>"
                    >

                </label>

                <input
                    type="file"
                    name="cover_image"
                    id="cover_image"
                    class="edit-cover-input"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>

            <small class="edit-cover-help">
                JPG, PNG, or WEBP. Maximum 2 MB.
            </small>
        </section>

        <section class="edit-form-section">
            <h2>Book Information</h2>

            <div class="edit-form-grid">

                <div class="edit-form-group full-width">
                    <label for="title">Book Title *</label>
                    <input type="text" id="title" name="title" required
                        value="<?= $escape($form['title']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="author">Author</label>
                    <input type="text" id="author" name="author"
                        value="<?= $escape($form['author']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="isbn">ISBN</label>
                    <input type="text" id="isbn" name="isbn"
                        value="<?= $escape($form['isbn']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="edition">Edition</label>
                    <input type="text" id="edition" name="edition"
                        value="<?= $escape($form['edition']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="publisher">Publisher</label>
                    <input type="text" id="publisher" name="publisher"
                        value="<?= $escape($form['publisher']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="publication_year">Publication Year</label>
                    <input type="number" id="publication_year"
                        name="publication_year" min="1000" max="2155"
                        value="<?= $escape($form['publication_year']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="total_pages">Total Pages</label>
                    <input type="number" id="total_pages" name="total_pages"
                        min="1"
                        value="<?= $escape($form['total_pages']); ?>">
                </div>

                <div class="edit-form-group full-width">
                    <label for="synopsis">Synopsis</label>
                    <textarea id="synopsis" name="synopsis" rows="5"><?= $escape($form['synopsis']); ?></textarea>
                </div>

            </div>
        </section>

        <section class="edit-form-section">
            <h2>Reading Information</h2>

            <div class="edit-form-grid">

                <div class="edit-form-group">
                    <label for="reading_status">Reading Status *</label>

                    <select name="reading_status" id="reading_status">
                        <?php foreach ($allowedStatuses as $status): ?>
                            <option value="<?= $escape($status); ?>"
                                <?= $form['reading_status'] === $status ? 'selected' : ''; ?>>
                                <?= $escape($status); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="edit-form-group">
                    <label>Rating</label>

                    <div class="edit-rating-picker" id="editRatingPicker"
                         data-rating="<?= $escape($form['rating']); ?>">

                        <div class="edit-rating-stars"></div>

                        <span id="editRatingValue">
                            <?= $form['rating'] !== null && $form['rating'] !== ''
                                ? number_format((float) $form['rating'], 1) . ' / 5'
                                : '0 / 5'; ?>
                        </span>
                    </div>

                    <select name="rating" id="rating" class="edit-rating-select">
                        <option value="">No rating</option>

                        <?php for ($i = 0.5; $i <= 5; $i += 0.5): ?>
                            <option value="<?= number_format($i, 1); ?>"
                                <?= (string) $form['rating'] === number_format($i, 1) ? 'selected' : ''; ?>>
                                <?= number_format($i, 1); ?> / 5
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="edit-form-group">
                    <label for="date_started">Start Date</label>
                    <input type="date" name="date_started" id="date_started"
                        value="<?= $escape($form['date_started']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="date_finished">Finish Date</label>
                    <input type="date" name="date_finished" id="date_finished"
                        value="<?= $escape($form['date_finished']); ?>">
                </div>

                <div class="edit-form-group">
                    <label for="last_page_read">Last Page Read</label>
                    <input type="number" name="last_page_read" id="last_page_read"
                        min="0"
                        value="<?= $escape($form['last_page_read']); ?>">
                </div>

                <div class="edit-form-group full-width">
                    <label for="notes">Comment / Reading Review</label>
                    <textarea name="notes" id="notes" rows="4"
                        placeholder="Write your thoughts about this book..."><?= $escape($form['notes']); ?></textarea>
                </div>

                <div class="edit-form-group full-width">
                    <label class="edit-favorite-label">
                        <input type="checkbox" name="is_favorite" value="1"
                            <?= $isFavorite ? 'checked' : ''; ?>>
                        <span>Mark as Favorite</span>
                    </label>
                </div>

            </div>
        </section>

        <section class="edit-form-section">
            <h2>Genres</h2>

            <p class="edit-section-description">
                Select one or more genres.
            </p>

            <div class="edit-genre-options">

                <?php foreach ($genres as $genre): ?>
                    <label class="edit-genre-option">
                        <input
                            type="checkbox"
                            name="genres[]"
                            value="<?= (int) $genre['id_genre']; ?>"
                            <?= in_array(
                                (int) $genre['id_genre'],
                                array_map('intval', $selectedGenres),
                                true
                            ) ? 'checked' : ''; ?>
                        >

                        <span><?= $escape($genre['genre_name']); ?></span>
                    </label>
                <?php endforeach; ?>

            </div>

            <div class="edit-new-genre">
                <label for="new_genres">Add New Genre</label>

                <input
                    type="text"
                    name="new_genres"
                    id="new_genres"
                    placeholder="Example: Mystery, Thriller, Fantasy"
                    value="<?= $escape($newGenresInput); ?>"
                >

                <small>Separate multiple genres with commas.</small>
            </div>
        </section>

        <div class="edit-book-actions">
            <a href="book-detail.php?id=<?= $idUserBook; ?>"
               class="edit-cancel-button">
                Cancel
            </a>

            <button type="submit" class="edit-save-button">
                Save Changes
            </button>
        </div>

    </form>
</div>

<script src="/book-tracker/js/edit-book.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
