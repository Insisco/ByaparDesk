<?php
// includes/footer.php
?>

    <!-- Theme toggle script (already in your pages, but safe to keep) -->
    <script>
        function toggleTheme() {
            const html = document.documentElement;
            const current = html.getAttribute('data-theme');
            const newTheme = current === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            const sunIcon = document.querySelector('.sun-icon');
            const moonIcon = document.querySelector('.moon-icon');
            if (sunIcon && moonIcon) {
                sunIcon.classList.toggle('hidden');
                moonIcon.classList.toggle('hidden');
            }
        }

        // Load saved theme
        document.addEventListener('DOMContentLoaded', () => {
            const saved = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', saved);
            
            const sunIcon = document.querySelector('.sun-icon');
            const moonIcon = document.querySelector('.moon-icon');
            if (sunIcon && moonIcon) {
                if (saved === 'dark') {
                    sunIcon.classList.add('hidden');
                    moonIcon.classList.remove('hidden');
                } else {
                    sunIcon.classList.remove('hidden');
                    moonIcon.classList.add('hidden');
                }
            }
        });
    </script>

    <!-- Main JS -->
    <script src="/shopkeeper/assets/js/main.js"></script>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">ByaparDesk</div>
                <p class="footer-tagline">Simple business management for shopkeepers who want things simple.</p>
            </div>
            
            <div class="footer-section">
                <h4>Product</h4>
                <a href="/shopkeeper/#features">Features</a>
                <a href="/shopkeeper/#how-it-works">How it works</a>
                <a href="/shopkeeper/pages/pricing.php">Pricing</a>
            </div>
            
            <div class="footer-section">
                <h4>Support</h4>
                <a href="/shopkeeper/pages/help.php">Help</a>
                <a href="/shopkeeper/pages/terms.php">Terms</a>
                <a href="/shopkeeper/pages/privacy.php">Privacy</a>
            </div>
            
            <div class="footer-section">
                <h4>Connect</h4>
                <a href="#" class="social-link">📘 Facebook</a>
                <a href="#" class="social-link">📷 Instagram</a>
                <a href="#" class="social-link">🐦 Twitter</a>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <span>© <?php echo date('Y'); ?> ByaparDesk. All rights reserved.</span>
                <span class="footer-heart">Made with 💜 for shopkeepers</span>
            </div>
        </div>
    </footer>

    <style>
        .site-footer {
            background: var(--surface);
            border-top: 2px solid var(--border);
            margin-top: 60px;
            padding: 48px 32px 24px;
            transition: background 0.2s, border-color 0.2s;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 40px;
        }

        .footer-logo {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 16px;
            letter-spacing: -0.5px;
        }

        .footer-tagline {
            color: var(--text-soft);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
            max-width: 250px;
        }

        .footer-section h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text);
        }

        .footer-section a {
            display: block;
            color: var(--text-soft);
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 12px;
            transition: color 0.2s;
        }

        .footer-section a:hover {
            color: var(--primary);
        }

        .social-link {
            display: inline-block;
        }

        .footer-bottom {
            max-width: 1200px;
            margin: 40px auto 0;
            padding-top: 24px;
            border-top: 2px solid var(--border);
        }

        .footer-bottom-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--text-soft);
            font-size: 13px;
        }

        .footer-heart {
            color: var(--primary);
        }

        @media (max-width: 900px) {
            .footer-content {
                grid-template-columns: 1fr 1fr;
                gap: 30px;
            }
        }

        @media (max-width: 600px) {
            .footer-content {
                grid-template-columns: 1fr;
            }
            .footer-bottom-content {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
        }
    </style>
</body>
</html>