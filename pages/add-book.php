<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header('Location: /book-tracker/auth/login.php');
    exit();
}

$pageTitle = 'Add Book';
$activePage = 'add-book';
$pageCss = 'add-book.css';

require_once __DIR__ . '/../config/database.php';

$idUser = (int) $_SESSION['id_user'];

// Ambil daftar genre
$genres = [];

$sqlGenres = "SELECT id_genre, genre_name FROM genre ORDER BY genre_name ASC";
$resultGenres = mysqli_query($conn, $sqlGenres);

while ($genre = mysqli_fetch_assoc($resultGenres)) {
    $genres[] = $genre;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $edition = trim($_POST['edition'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $publicationYear = trim($_POST['publication_year'] ?? '');
    $totalPages = trim($_POST['total_pages'] ?? '');
    $synopsis = trim($_POST['synopsis'] ?? '');

    $readingStatus = $_POST['reading_status'] ?? 'Want to Read';
    $dateStarted = $_POST['date_started'] ?? '';
    $dateFinished = $_POST['date_finished'] ?? '';
    $lastPageRead = trim($_POST['last_page_read'] ?? '');
    $rating = trim($_POST['rating'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $isFavorite = isset($_POST['is_favorite']) ? 1 : 0;

    $selectedGenres = $_POST['genres'] ?? [];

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
    if ($title === '') {
        $errors[] = 'Book title is required.';
    }

    $allowedStatuses = ['Want to Read', 'Current Reading', 'Read'];

    if (!in_array($readingStatus, $allowedStatuses, true)) {
        $errors[] = 'Invalid reading status.';
    }

    if ($totalPages !== '' && (!ctype_digit($totalPages) || (int) $totalPages < 1)) {
        $errors[] = 'Total pages must be a positive number.';
    }

    if ($lastPageRead !== '' && (!ctype_digit($lastPageRead) || (int) $lastPageRead < 0)) {
        $errors[] = 'Reading progress must be a valid page number.';
    }

    if ($rating !== '' && (!is_numeric($rating) || (float) $rating < 0 || (float) $rating > 5)) {
        $errors[] = 'Rating must be between 0 and 5.';
    }

    if ($publicationYear !== '' && (!ctype_digit($publicationYear) || (int) $publicationYear < 1000 || (int) $publicationYear > 2155)) {
        $errors[] = 'Please enter a valid publication year.';
    }

    if ($readingStatus === 'Current Reading' && $dateStarted === '') {
        $errors[] = 'Start date is required for Current Reading.';
    }

    if ($readingStatus === 'Read' && $dateFinished === '') {
        $errors[] = 'Finish date is required for Read books.';
    }

    if ($totalPages !== '' && $lastPageRead !== '' && (int) $lastPageRead > (int) $totalPages) {
        $errors[] = 'Reading progress cannot exceed total pages.';
    }

    if ($dateStarted !== '' && $dateFinished !== '' && $dateFinished < $dateStarted) {
        $errors[] = 'Finish date cannot be earlier than start date.';
    }

    // Validasi genre
    foreach ($selectedGenres as $genreId) {
        if (!ctype_digit((string) $genreId)) {
            $errors[] = 'Invalid genre selected.';
            break;
        }
    }

    // Cover upload
    $coverPath = null;

    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {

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

                if (move_uploaded_file(
                    $_FILES['cover_image']['tmp_name'],
                    $uploadDirectory . $fileName
                )) {
                    $coverPath = 'uploads/covers/' . $fileName;
                } else {
                    $errors[] = 'Unable to save cover image.';
                }
            }
        }
    }

    if (empty($errors)) {

        mysqli_begin_transaction($conn);

        try {

            // Cari buku berdasarkan ISBN jika ISBN diisi
            $idBook = null;

            if ($isbn !== '') {
                $stmt = mysqli_prepare($conn, "SELECT id_book FROM book WHERE isbn = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "s", $isbn);
                mysqli_stmt_execute($stmt);

                $existingBook = mysqli_stmt_get_result($stmt);
                $existingRow = mysqli_fetch_assoc($existingBook);

                if ($existingRow) {
                    $idBook = (int) $existingRow['id_book'];
                }

                mysqli_stmt_close($stmt);
            }

            // Jika belum ada, buat data buku baru
            if ($idBook === null) {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO book
                    (title, author, isbn, edition, synopsis, cover_image, publisher, publication_year, total_pages)
                   VALUES (?, ?, NULLIF(?, ''), ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))"
                );

                $yearValue = $publicationYear;
                $pagesValue = $totalPages;

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssssss",
                    $title,
                    $author,
                    $isbn,
                    $edition,
                    $synopsis,
                    $coverPath,
                    $publisher,
                    $yearValue,
                    $pagesValue
                );

                mysqli_stmt_execute($stmt);
                $idBook = mysqli_insert_id($conn);

                mysqli_stmt_close($stmt);
            }

            // Cek apakah buku sudah ada di koleksi pengguna
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id_userbook FROM user_book WHERE id_user = ? AND id_book = ?"
            );

            mysqli_stmt_bind_param($stmt, "ii", $idUser, $idBook);
            mysqli_stmt_execute($stmt);

            $duplicateResult = mysqli_stmt_get_result($stmt);
            $duplicate = mysqli_fetch_assoc($duplicateResult);

            mysqli_stmt_close($stmt);

            if ($duplicate) {
                throw new Exception('This book is already in your library.');
            }

            // Tambahkan ke koleksi pengguna
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO user_book
                (id_user, id_book, reading_status, is_favorite, rating,
                 date_started, date_finished, last_page_read, notes)
                VALUES (?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''))"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iisisssss",
                $idUser,
                $idBook,
                $readingStatus,
                $isFavorite,
                $rating,
                $dateStarted,
                $dateFinished,
                $lastPageRead,
                $notes
            );

            mysqli_stmt_execute($stmt);
            $idUserBook = mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);

            // Simpan genre yang dipilih
            $genreIds = [];

            foreach ($selectedGenres as $genreId) {

                $genreId = (int) $genreId;

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id_genre FROM genre WHERE id_genre = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $genreId);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $existingGenre = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if ($existingGenre) {
                    $genreIds[] = $genreId;
                }
            }

            // Simpan genre baru yang diketik
            foreach ($newGenres as $genreName) {

                // Cek apakah genre sudah tersedia
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id_genre FROM genre
                    WHERE genre_name = ?
                    LIMIT 1"
                );

                mysqli_stmt_bind_param($stmt, "s", $genreName);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $existingGenre = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if ($existingGenre) {

                    $genreIds[] = (int) $existingGenre['id_genre'];

                } else {

                    // Buat genre baru dengan ID pengguna sebagai pembuat
                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO genre (id_user, genre_name)
                        VALUES (?, ?)"
                    );

                    mysqli_stmt_bind_param($stmt, "is", $idUser, $genreName);
                    mysqli_stmt_execute($stmt);

                    $genreIds[] = mysqli_insert_id($conn);

                    mysqli_stmt_close($stmt);
                }
            }

            // Hilangkan genre duplikat
            $genreIds = array_unique($genreIds);

            // Hubungkan genre dengan buku
            foreach ($genreIds as $genreId) {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO user_book_genre (id_userbook, id_genre)
                    VALUES (?, ?)"
                );

                mysqli_stmt_bind_param($stmt, "ii", $idUserBook, $genreId);
                mysqli_stmt_execute($stmt);

                mysqli_stmt_close($stmt);
            }

            mysqli_commit($conn);

            header('Location: book-detail.php?id=' . $idUserBook . '&added=1');
            exit();

        } catch (Throwable $error) {

            mysqli_rollback($conn);

            if ($coverPath !== null && file_exists(__DIR__ . '/../' . $coverPath)) {
                unlink(__DIR__ . '/../' . $coverPath);
            }

            $errors[] = $error->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="add-book-page">

    <form method="POST" enctype="multipart/form-data" class="add-book-form">

        <!-- Top Navigation -->
        <div class="add-book-topbar">

            <a href="#" class="back-button" data-back-button aria-label="Go back">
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

            <div class="add-book-heading">
                <h1>Add Book</h1>
                <p>Add a new book to your personal library.</p>
            </div>

            <!-- Mobile Save -->
            <button
                type="submit"
                class="mobile-save-button"
                aria-label="Save Book"
            >
                <img
                    src="/book-tracker/assets/icons/check.svg"
                    alt=""
                >
            </button>

        </div>

        <?php if (!empty($errors)): ?>
            <div class="add-book-errors">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Book Cover -->
        <section class="form-section cover-section">

            <h2>Book Cover</h2>

            <div class="cover-upload-layout">

                <label class="cover-picker" for="cover_image" aria-label="Choose book cover">

                    <span class="cover-placeholder" id="coverPlaceholder">
                        <span class="cover-plus">+</span>
                        <span>Add Cover</span>
                    </span>

                    <span class="cover-preview" id="coverPreview">
                        <img src="" alt="Cover preview" id="previewImage">
                    </span>

                </label>

                <label class="favorite-icon-button" aria-label="Mark as favorite">

                    <input
                        type="checkbox"
                        name="is_favorite"
                        value="1"
                        <?= isset($_POST['is_favorite']) ? 'checked' : ''; ?>
                    >

                    <img
                        src="/book-tracker/assets/icons/heart.svg"
                        class="heart-outline"
                        alt=""
                    >

                    <img
                        src="/book-tracker/assets/icons/heart-full.svg"
                        class="heart-filled"
                        alt=""
                    >

                </label>

                <input
                    type="file"
                    id="cover_image"
                    name="cover_image"
                    accept=".jpg,.jpeg,.png,.webp"
                    class="cover-file-input"
                >

            </div>

            <small class="cover-help">
                JPG, PNG, or WEBP. Maximum 2 MB.
            </small>

        </section>

        <!-- Book Information -->
        <section class="form-section">
            <h2>Book Information</h2>

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="title">Book Title *</label>
                    <input type="text" id="title" name="title" required
                        value="<?= htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="author">Author</label>
                    <input type="text" id="author" name="author"
                        value="<?= htmlspecialchars($_POST['author'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="isbn">ISBN</label>
                    <input type="text" id="isbn" name="isbn"
                        value="<?= htmlspecialchars($_POST['isbn'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="edition">Edition</label>
                    <input type="text" id="edition" name="edition"
                        value="<?= htmlspecialchars($_POST['edition'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="publisher">Publisher</label>
                    <input type="text" id="publisher" name="publisher"
                        value="<?= htmlspecialchars($_POST['publisher'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="publication_year">Publication Year</label>
                    <input type="number" id="publication_year" name="publication_year"
                        min="1000" max="2155"
                        value="<?= htmlspecialchars($_POST['publication_year'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="total_pages">Total Pages</label>
                    <input type="number" id="total_pages" name="total_pages" min="1"
                        value="<?= htmlspecialchars($_POST['total_pages'] ?? ''); ?>">
                </div>

                <div class="form-group full-width">
                    <label for="synopsis">Synopsis</label>
                    <textarea id="synopsis" name="synopsis" rows="5"><?= htmlspecialchars($_POST['synopsis'] ?? ''); ?></textarea>
                </div>

            </div>
        </section>


        <!-- Reading Information -->
        <section class="form-section">
            <h2>Reading Information</h2>

            <div class="form-grid">

                <div class="form-group">
                    <label for="reading_status">Reading Status *</label>
                    <select name="reading_status" id="reading_status">
                        <?php
                        $currentStatus = $_POST['reading_status'] ?? 'Want to Read';
                        $statuses = ['Want to Read', 'Current Reading', 'Read'];
                        ?>

                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= $status; ?>" <?= $currentStatus === $status ? 'selected' : ''; ?>>
                                <?= $status; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="rating">Rating</label>
                    <div class="rating-picker" id="ratingPicker" data-rating="<?= htmlspecialchars($_POST['rating'] ?? '0'); ?>">
                        <div class="rating-stars" role="radiogroup" aria-label="Book rating"></div>
                        <span class="rating-value" id="ratingValue">0 / 5</span>
                    </div>
                    <select name="rating" id="rating" class="rating-select" aria-label="Rating">
                        <option value="">No rating</option>
                        <?php for ($i = 0.5; $i <= 5; $i += 0.5): ?>
                            <option value="<?= number_format($i, 1); ?>"
                                <?= (($_POST['rating'] ?? '') === number_format($i, 1)) ? 'selected' : ''; ?>>
                                <?= number_format($i, 1); ?> / 5
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date_started">Start Date</label>
                    <input type="date" name="date_started" id="date_started"
                        value="<?= htmlspecialchars($_POST['date_started'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="date_finished">Finish Date</label>
                    <input type="date" name="date_finished" id="date_finished"
                        value="<?= htmlspecialchars($_POST['date_finished'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="last_page_read">Last Page Read</label>
                    <input type="number" name="last_page_read" id="last_page_read" min="0"
                        value="<?= htmlspecialchars($_POST['last_page_read'] ?? ''); ?>">
                </div>

                <div class="form-group full-width">
                    <label for="notes">Comment / Reading Review</label>
                    <textarea name="notes" id="notes" rows="4"
                        placeholder="Write your thoughts about this book..."><?= htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </div>

            </div>

        </section>


        <!-- Genre -->
        <section class="form-section">
            <h2>Genres</h2>
            <p class="form-section-description">Select one or more genres.</p>

            <div class="genre-options">

                <?php foreach ($genres as $genre): ?>
                    <label class="genre-option">
                        <input type="checkbox" name="genres[]"
                            value="<?= (int) $genre['id_genre']; ?>"
                            <?= in_array((string) $genre['id_genre'], $_POST['genres'] ?? [], true) ? 'checked' : ''; ?>>

                        <span><?= htmlspecialchars($genre['genre_name']); ?></span>
                    </label>
                <?php endforeach; ?>

            </div>

            <div class="new-genre-input">

                <label for="new_genres">Add New Genre</label>

                <input
                    type="text"
                    id="new_genres"
                    name="new_genres"
                    placeholder="Example: Mystery, Thriller, Fantasy"
                    value="<?= htmlspecialchars($_POST['new_genres'] ?? ''); ?>"
                >

                <small>
                    Separate multiple genres with commas.
                </small>

            </div>

            <?php if (count($genres) === 0): ?>
                <p class="no-genres">No genres available yet.</p>
            <?php endif; ?>
        </section>


        <div class="add-book-actions">
            <a href="#" class="cancel-button" data-back-button>Cancel</a>
            <button type="submit" class="save-book-button">Save Book</button>
        </div>

    </form>

</div>

<script src="/book-tracker/js/add-book.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>