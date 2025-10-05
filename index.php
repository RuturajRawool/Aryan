<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Amboli Hill Station</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), 
                        url('img/amboli-bg.jpg') no-repeat center center;
            background-size: cover;
            color: white;
            padding: 100px 0;
            text-align: center;
        }
        .btn-admin {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <!-- Admin Button -->
    <a href="admin/" class="btn btn-primary btn-admin">Admin Login</a>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1>Welcome to Amboli Hill Station</h1>
            <p class="lead">Discover the beauty of nature's paradise</p>
            <a href="#explore" class="btn btn-light btn-lg">Explore Now</a>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container my-5" id="explore">
        <h2>About Amboli</h2>
        <p>Amboli is a picturesque hill station in the Western Ghats, known for its breathtaking views, waterfalls, and rich biodiversity.</p>
        
        <div class="row mt-4">
            <div class="col-md-4">
                <h3>Waterfalls</h3>
                <p>Discover stunning waterfalls hidden in the lush green forests.</p>
            </div>
            <div class="col-md-4">
                <h3>Wildlife</h3>
                <p>Explore the diverse flora and fauna of the Western Ghats.</p>
            </div>
            <div class="col-md-4">
                <h3>Adventure</h3>
                <p>Experience thrilling activities and nature trails.</p>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3">
        <p>&copy; <?php echo date('Y'); ?> Amboli Hill Station. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>