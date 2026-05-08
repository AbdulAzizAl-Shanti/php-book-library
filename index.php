<?php
session_start();

// Part 1: Data Structure & Initialization

if (!isset($_SESSION["books"])) {
    $_SESSION["books"] = [
        [
            "id" => 1,
            "title" => "Clean Code",
            "author" => "Robert Martin",
            "genre" => "Technology",
            "year" => 2008,
            "pages" => 464
        ],
        [
            "id" => 2,
            "title" => "A Brief History of Time",
            "author" => "Stephen Hawking",
            "genre" => "Science",
            "year" => 1988,
            "pages" => 256
        ],
        [
            "id" => 3,
            "title" => "The Diary of a Young Girl",
            "author" => "Anne Frank",
            "genre" => "Biography",
            "year" => 1947,
            "pages" => 283
        ]
    ];
}

$books = $_SESSION["books"];

$genres = [
    "Fiction",
    "Non-Fiction",
    "Science",
    "History",
    "Biography",
    "Technology"
];

// Generate new book ID by finding the maximum existing ID
$maxId = 0;

foreach ($books as $book) {
    if ($book["id"] > $maxId) {
        $maxId = $book["id"];
    }
}

$newBookId = $maxId + 1;


$errors = [];

$submittedData = [
    "title" => "",
    "author" => "",
    "genre" => "",
    "year" => "",
    "pages" => ""
];

$isEditMode = false;
$editId = null;
$searchTerm = "";

// Function to sanitize input
function sanitizeInput($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, "UTF-8");
}

// Detect form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Store sanitized submitted values
    $submittedData["title"] = sanitizeInput($_POST["title"] ?? "");
    $submittedData["author"] = sanitizeInput($_POST["author"] ?? "");
    $submittedData["genre"] = sanitizeInput($_POST["genre"] ?? "");
    $submittedData["year"] = sanitizeInput($_POST["year"] ?? "");
    $submittedData["pages"] = sanitizeInput($_POST["pages"] ?? "");

    // Validation: title
    if ($submittedData["title"] === "") {
        $errors["title"] = "Title is required.";
    } elseif (strlen($submittedData["title"]) < 3 || strlen($submittedData["title"]) > 120) {
        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    // Validation: author
    if ($submittedData["author"] === "") {
        $errors["author"] = "Author is required.";
    } else {
        $authorWords = preg_split("/\s+/", $submittedData["author"]);

        if (count($authorWords) < 2) {
            $errors["author"] = "Author must contain at least first and last name.";
        }
    }

    // Validation: genre
    if ($submittedData["genre"] === "") {
        $errors["genre"] = "Genre is required.";
    } elseif (!in_array($submittedData["genre"], $genres)) {
        $errors["genre"] = "Selected genre is invalid.";
    }

    // Validation: year
    $currentYear = (int) date("Y");

    if ($submittedData["year"] === "") {
        $errors["year"] = "Year is required.";
    } elseif (!preg_match("/^\d{4}$/", $submittedData["year"])) {
        $errors["year"] = "Year must be a 4-digit number.";
    } elseif ((int) $submittedData["year"] < 1000 || (int) $submittedData["year"] > $currentYear) {
        $errors["year"] = "Year must be between 1000 and " . $currentYear . ".";
    }

    // Validation: pages
    if ($submittedData["pages"] === "") {
        $errors["pages"] = "Pages are required.";
    } elseif (!filter_var($submittedData["pages"], FILTER_VALIDATE_INT) || (int) $submittedData["pages"] <= 0) {
        $errors["pages"] = "Pages must be a positive integer greater than 0.";
    }

    // If validation passes, add the new book
if (empty($errors)) {

    if (isset($_POST["edit_id"])) {
        $editId = (int) $_POST["edit_id"];

        foreach ($books as $index => $book) {
            if ((int) $book["id"] === $editId) {
                $books[$index] = [
                    "id" => $editId,
                    "title" => $submittedData["title"],
                    "author" => $submittedData["author"],
                    "genre" => $submittedData["genre"],
                    "year" => (int) $submittedData["year"],
                    "pages" => (int) $submittedData["pages"],
                    "image_url" => $submittedData["image_url"] ?? ""
                ];

                break;
            }
        }

        $_SESSION["success"] = "Book updated successfully.";
    } else {
        $maxId = 0;

        foreach ($books as $book) {
            if ((int) $book["id"] > $maxId) {
                $maxId = (int) $book["id"];
            }
        }

        $books[] = [
            "id" => $maxId + 1,
            "title" => $submittedData["title"],
            "author" => $submittedData["author"],
            "genre" => $submittedData["genre"],
            "year" => (int) $submittedData["year"],
            "pages" => (int) $submittedData["pages"],
            "image_url" => $submittedData["image_url"] ?? ""
        ];

        $_SESSION["success"] = "Book added successfully.";
    }

    $_SESSION["books"] = $books;

    header("Location: index.php");
    exit;
}
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>PHP Book Library</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer>
    </script>
</head>

<body>

    <div class="container my-5">

        <h1 class="text-center mb-4">Personal Book Library</h1>

        <!-- Success Alert -->
        <?php if (isset($_SESSION["success"])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION["success"]) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>

        <?php unset($_SESSION["success"]); ?>
        <?php endif; ?>

        <div class="row">

            <!-- Form Section -->
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Add New Book</h5>
                    </div>

                    <div class="card-body">

                        <!-- General Error Alert -->
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            Please fix the errors below and try again.
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="index.php">

                            <!-- Title -->
                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>

                                <input type="text" id="title" name="title"
                                    class="form-control <?= isset($errors["title"]) ? "is-invalid" : "" ?>"
                                    value="<?= htmlspecialchars($submittedData["title"]) ?>">

                                <?php if (isset($errors["title"])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors["title"]) ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Author -->
                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>

                                <input type="text" id="author" name="author"
                                    class="form-control <?= isset($errors["author"]) ? "is-invalid" : "" ?>"
                                    value="<?= htmlspecialchars($submittedData["author"]) ?>">

                                <?php if (isset($errors["author"])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors["author"]) ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Genre -->
                            <div class="mb-3">
                                <label for="genre" class="form-label">Genre</label>

                                <select id="genre" name="genre"
                                    class="form-control <?= isset($errors["genre"]) ? "is-invalid" : "" ?>">
                                    <option value="">Select Genre</option>

                                    <?php foreach ($genres as $genre): ?>
                                    <option value="<?= htmlspecialchars($genre) ?>"
                                        <?= $submittedData["genre"] === $genre ? "selected" : "" ?>>
                                        <?= htmlspecialchars($genre) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>

                                <?php if (isset($errors["genre"])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors["genre"]) ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Year -->
                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>

                                <input type="number" id="year" name="year"
                                    class="form-control <?= isset($errors["year"]) ? "is-invalid" : "" ?>"
                                    value="<?= htmlspecialchars($submittedData["year"]) ?>">

                                <?php if (isset($errors["year"])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors["year"]) ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Pages -->
                            <div class="mb-3">
                                <label for="pages" class="form-label">Pages</label>

                                <input type="number" id="pages" name="pages"
                                    class="form-control <?= isset($errors["pages"]) ? "is-invalid" : "" ?>"
                                    value="<?= htmlspecialchars($submittedData["pages"]) ?>">

                                <?php if (isset($errors["pages"])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars($errors["pages"]) ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Add Book
                            </button>

                        </form>
                    </div>
                </div>
            </div>

            <!-- Table Section -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Books List</h5>
                    </div>

                    <div class="card-body table-responsive">
                        <table class="table table-striped table-hover table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Genre</th>
                                    <th>Year</th>
                                    <th>Pages</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?= htmlspecialchars($book["id"]) ?></td>
                                    <td><?= htmlspecialchars($book["title"]) ?></td>
                                    <td><?= htmlspecialchars($book["author"]) ?></td>
                                    <td><?= htmlspecialchars($book["genre"]) ?></td>
                                    <td><?= htmlspecialchars((int) $book["year"]) ?></td>
                                    <td><?= htmlspecialchars($book["pages"]) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</body>

</html>