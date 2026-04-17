<?php
// includes/footer.php
$layout = $layout ?? 'dashboard';
?>

<?php if ($layout === 'public'): ?>
<!-- ===== PUBLIC FOOTER ===== -->
<footer class="site-footer" id="contact">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
                    <div style="width:44px;height:44px;background:linear-gradient(135deg,#f59e0b,#f97316);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:22px;">☀️</div>
                    <div>
                        <div style="font-size:1.1rem;font-weight:800;color:#fff;">SolarTech Solutions</div>
                        <div style="font-size:0.68rem;color:#f59e0b;text-transform:uppercase;letter-spacing:1px;">Clean Energy Experts</div>
                    </div>
                </div>
                <p style="font-size:0.875rem;line-height:1.7;max-width:280px;">Leading solar panel installation & maintenance company. Helping homes and businesses go green since 2015.</p>
                <div style="display:flex;gap:12px;margin-top:20px;">
                    <a href="#" style="width:36px;height:36px;background:rgba(255,255,255,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:1rem;transition:all 0.2s;" onmouseover="this.style.background='rgba(245,158,11,.2)'" onmouseout="this.style.background='rgba(255,255,255,.1)'">f</a>
                    <a href="#" style="width:36px;height:36px;background:rgba(255,255,255,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:1rem;transition:all 0.2s;" onmouseover="this.style.background='rgba(245,158,11,.2)'" onmouseout="this.style.background='rgba(255,255,255,.1)'">in</a>
                    <a href="#" style="width:36px;height:36px;background:rgba(255,255,255,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:1rem;transition:all 0.2s;" onmouseover="this.style.background='rgba(245,158,11,.2)'" onmouseout="this.style.background='rgba(255,255,255,.1)'">tw</a>
                </div>
            </div>
            <div class="footer-col">
                <h5>Services</h5>
                <ul>
                    <li><a href="#">Solar Installation</a></li>
                    <li><a href="#">Panel Maintenance</a></li>
                    <li><a href="#">Battery Systems</a></li>
                    <li><a href="#">Grid Connection</a></li>
                    <li><a href="#">System Monitoring</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h5>Company</h5>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Our Team</a></li>
                    <li><a href="#">Testimonials</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Careers</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h5>Contact</h5>
                <ul>
                    <li><a href="#">📞 +91 98765 43210</a></li>
                    <li><a href="#">✉️ info@solartech.com</a></li>
                    <li><a href="#">📍 Mumbai, Maharashtra</a></li>
                    <li><a href="#">⏰ Mon-Sat 9AM-6PM</a></li>
                </ul>
                <div style="margin-top:20px;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.2);border-radius:10px;padding:14px;">
                    <div style="font-size:0.78rem;color:rgba(255,255,255,.6);margin-bottom:6px;">Emergency Support</div>
                    <div style="font-size:1rem;font-weight:700;color:#f59e0b;">1800-SOLAR-24</div>
                    <div style="font-size:0.72rem;color:rgba(255,255,255,.4);">24/7 Available</div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> SolarTech Solutions. All rights reserved.</span>
            <div style="display:flex;gap:20px;">
                <a href="#" style="color:rgba(255,255,255,.4);font-size:0.8rem;">Privacy Policy</a>
                <a href="#" style="color:rgba(255,255,255,.4);font-size:0.8rem;">Terms of Service</a>
                <a href="#" style="color:rgba(255,255,255,.4);font-size:0.8rem;">Sitemap</a>
            </div>
        </div>
    </div>
</footer>

<?php else: ?>
    </div><!-- .page-content -->
</div><!-- .main-content -->
</div><!-- .app-layout -->
<?php endif; ?>

<!-- JS -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
