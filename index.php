<?php
// Include session initialization - this now handles session start properly
require_once 'session_init.php';

// Check for logout success parameter
$logout_message = '';
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $logout_message = "Vous avez été déconnecté avec succès.";
}

// Include header
require_once 'includes/header.php';
?>

<style>
    .hero-section {
        background: linear-gradient(rgba(30, 60, 114, 0.8), rgba(42, 82, 152, 0.8)), url('https://images.unsplash.com/photo-1543269865-cbf427effbad?q=80&w=2070&auto=format&fit=crop') no-repeat center center;
        background-size: cover;
        padding: 100px 0;
        color: white;
    }
    .section-padding {
        padding: 80px 0;
    }
    .feature-card .icon {
        font-size: 3rem;
        color: var(--jc-gold);
    }
    .testimonial-card {
        border-left: 5px solid var(--jc-gold);
    }
</style>

<main>
    <?php if (!empty($logout_message)): ?>
    <div class="container mt-4">
        <div class="alert alert-success" role="alert">
            <?php echo htmlspecialchars($logout_message); ?>
        </div>
    </div>
    <?php endif; ?>
    
    <header class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 fw-bold">L'excellence de l'e-learning en Tunisie</h1>
            <p class="lead my-4">Rejoignez Julia Center pour une expérience d'apprentissage moderne et premium, alignée sur le programme national tunisien.</p>
            <a href="register.php" class="btn btn-gold btn-lg">Commencer maintenant</a>
        </div>
    </header>

    <section id="about" class="section-padding">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?q=80&w=2071&auto=format&fit=crop" alt="Élèves apprenant en ligne" class="img-fluid rounded shadow">
                </div>
                <div class="col-lg-6">
                    <h2 class="mb-3">À propos de Julia Center</h2>
                    <p class="text-muted">Nous nous engageons à fournir aux élèves tunisiens un contenu éducatif de haute qualité. Notre plateforme propose des leçons structurées, des exercices interactifs et des séances en direct animées par des enseignants experts.</p>
                    <p class="text-muted">Notre mission est de rendre une éducation d'excellence accessible, afin d'aider les élèves à atteindre leurs objectifs académiques avec confiance.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="mb-3">Nos fonctionnalités clés</h2>
                <p class="lead text-muted">Tout ce dont vous avez besoin pour réussir.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4 feature-card shadow-sm">
                        <div class="icon mb-3"><i class="fas fa-video"></i></div>
                        <div class="card-body">
                            <h5 class="card-title">Séances en direct</h5>
                            <p class="card-text text-muted">Interagissez en temps réel avec des enseignants experts lors de cours en direct.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4 feature-card shadow-sm">
                        <div class="icon mb-3"><i class="fas fa-book-open"></i></div>
                        <div class="card-body">
                            <h5 class="card-title">Leçons structurées</h5>
                            <p class="card-text text-muted">Accédez à une bibliothèque complète de vidéos et de PDF pour chaque matière.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4 feature-card shadow-sm">
                        <div class="icon mb-3"><i class="fas fa-comments"></i></div>
                        <div class="card-body">
                            <h5 class="card-title">Retours sur les exercices</h5>
                            <p class="card-text text-muted">Soumettez vos travaux et recevez des retours personnalisés de vos enseignants.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="testimonials" class="section-padding">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="mb-3">Ce que disent nos élèves</h2>
                <p class="lead text-muted">Découvrez l'impact de notre plateforme.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body p-4 testimonial-card">
                            <blockquote class="blockquote mb-0">
                                <p class="mb-3">"Les séances en direct sont fantastiques ! Les enseignants expliquent tout très clairement et je peux poser mes questions directement. Cela m'a beaucoup aidée à comprendre les sujets difficiles."</p>
                                <footer class="blockquote-footer">Amira, <cite title="Grade">9ème Année</cite></footer>
                            </blockquote>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body p-4 testimonial-card">
                            <blockquote class="blockquote mb-0">
                                <p class="mb-3">"J'adore avoir toutes mes leçons et exercices au même endroit. La plateforme est très facile à utiliser, et les retours sur mes devoirs m'aident énormément pour mes révisions."</p>
                                <footer class="blockquote-footer">Youssef, <cite title="Grade">2ème Année Secondaire</cite></footer>
                            </blockquote>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php
// Include footer
require_once 'includes/footer.php';
?>