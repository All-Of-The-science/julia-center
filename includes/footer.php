<footer class="text-white pt-5 pb-4 mt-auto" style="background: linear-gradient(135deg, var(--jc-deep-navy) 0%, #2c5aa0 100%);">
    <style>
        footer {
            border-top: 1px solid rgba(212, 175, 55, 0.2);
        }
        footer h6 {
            color: var(--jc-gold);
            font-family: 'Playfair Display', serif;
        }
        footer a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        footer a:hover {
            color: var(--jc-gold);
            text-decoration: none;
        }
        footer .text-white-50 {
            color: rgba(255, 255, 255, 0.7) !important;
        }
    </style>
    <div class="container text-center text-md-start">
        <div class="row">
            <div class="col-md-4 col-lg-4 col-xl-4 mx-auto mb-4">
                <h6 class="text-uppercase fw-bold mb-4">
                    <?php echo defined('SITE_NAME') ? SITE_NAME : 'Julia Center'; ?>
                </h6>
                <p class="text-white-50">
                    Une plateforme d'apprentissage en ligne innovante pour les élèves tunisiens, offrant une expérience éducative moderne et premium.
                </p>
            </div>

            <div class="col-md-4 col-lg-2 col-xl-2 mx-auto mb-4">
                <h6 class="text-uppercase fw-bold mb-4">
                    Liens rapides
                </h6>
                <p><a href="subjects.php" class="text-reset">Matières</a></p>
                <p><a href="#" class="text-reset">Séances en direct</a></p>
                <p><a href="#" class="text-reset">Tarifs</a></p>
                <p><a href="contact.php" class="text-reset">Contact</a></p>
            </div>

            <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mb-md-0 mb-4">
                <h6 class="text-uppercase fw-bold mb-4">Contact</h6>
                <p class="text-white-50"><i class="fas fa-home me-3"></i> Manouba, Tunisia</p>
                <p class="text-white-50"><i class="fas fa-envelope me-3"></i> contact@juliacenter.tn</p>
                <p class="text-white-50"><i class="fas fa-phone me-3"></i> +216 XX XXX XXX</p>
            </div>
        </div>
    </div>

    <div class="text-center p-4 text-white-50" style="background-color: rgba(0, 0, 0, 0.05);">
        &copy; <?php echo date('Y'); ?> <?php echo defined('SITE_NAME') ? SITE_NAME : 'Julia Center'; ?>. Tous droits réservés.
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

</body>
</html>