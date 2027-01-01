<?php
// footer.php
?>
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <?php include 'logo.php'; ?>
                    <p>Sushi a domicilio en La Cisterna.</p>
                </div>
                <div>
                    <h3>Pedir</h3>
                    <ul>
                        <li><a href="menu.php">Menú</a></li>
                        <li><a href="personalizado.php">Crea tu roll</a></li>
                        <li><a href="contacto.php">Contacto</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Dónde y cuándo</h3>
                    <ul>
                        <li>Gran Av. José Miguel Carrera 8790, La Cisterna</li>
                        <li>Martes a domingo, 13:00 a 22:30</li>
                        <li><a href="https://wa.me/56982684951">WhatsApp +56 9 8268 4951</a></li>
                    </ul>
                </div>
            </div>
            <p class="footer-copyright">&copy; <?php echo date('Y'); ?> RollXpress</p>
        </div>
    </footer>

    <div class="cart-overlay"></div>
    <aside class="cart-sidebar" role="dialog" aria-modal="true" aria-labelledby="cart-titulo">
        <div class="cart-header">
            <h2 id="cart-titulo">Tu pedido</h2>
            <button type="button" class="icon-btn cart-close-btn" aria-label="Cerrar"><i class="fas fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div class="cart-body"></div>
        <div class="cart-footer" hidden>
            <div class="cart-total"><span>Total</span><span id="cart-total-price">$0</span></div>
            <a href="checkout.php" class="btn btn-primary btn-lg btn-block">Ir a pagar</a>
        </div>
    </aside>

    <div class="aviso" role="status"><span></span><button type="button" hidden>Ver pedido</button></div>

    <script src="js/roll.js?v=4.2"></script>
    <script src="js/main.js?v=4.3"></script>
</body>
</html>
