<!-- === Mobile & Chat Fixes (injected) === -->
<style>
  /* ===== FIXES MÓVIL ===== */
  @media (max-width: 768px){
    .scanlines, .scanlines::before, .scanlines::after,
    .grid-overlay, .noise-overlay { display: none !important; }

    .pricing-card.featured { transform: none !important; }
    .pricing-card { clip-path: none !important; border-radius: 16px !important; }

    .hero { text-align: center !important; }
    .hero-title { margin-left: auto !important; margin-right: auto !important; }

    .plan-features li { padding-left: 1.25rem !important; line-height: 1.6 !important; }

    .pricing, .features, .stats, .contact { position: relative; z-index: 1; }
  }

  /* ===== FIX botón de chat n8n ===== */
  #n8n-chat .chat-toggle,
  #n8n-chat [class*="toggle"],
  #n8n-chat button[aria-haspopup="dialog"]{
    position: fixed !important;
    right: 16px !important;
    bottom: 16px !important;
    z-index: 10001 !important;
  }
</style>
<!-- === /Mobile & Chat Fixes === -->
 
 <?php
// --- OPCIONAL: activar errores durante pruebas ---
// @ini_set('display_errors','1');
// @ini_set('display_startup_errors','1');
// @error_reporting(E_ALL);

// =================== CONFIGURACIÓN ===================
const DESTINO_EMAIL    = 'damian@ipsoia.com';
const REMITENTE_EMAIL  = 'website@ipsoia.com';
const REMITENTE_NOMBRE = 'Formulario Web';
const ASUNTO_EMAIL     = 'Nuevo mensaje desde Ipsoia';

// SMTP (Banahosting/cPanel típico: ajusta si tu cPanel indica otros)
const SMTP_HOST   = 'mail.ipsoia.com';
const SMTP_PORT   = 587;           // 587 (TLS) o 465 (SSL)
const SMTP_USER   = 'website@ipsoia.com';
const SMTP_PASS   = 'Nomeolvides1!!';  // ← cámbiala luego por seguridad
const SMTP_SECURE = 'tls';         // 'tls' o 'ssl'

// =============== Carga de PHPMailer ==================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
  require __DIR__ . '/vendor/autoload.php';
} else {
  require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
  require_once __DIR__ . '/PHPMailer/src/SMTP.php';
  require_once __DIR__ . '/PHPMailer/src/Exception.php';
}

// =============== Helpers =============================
function validar_header_injection($str){ return preg_match('/\r|\n|%0a|%0d|bcc:|cc:|to:/i',$str)===1; }
function limpiar($str){ return trim(strip_tags($str ?? '')); }
function generar_token(){ return bin2hex((function_exists('random_bytes')?random_bytes(32):openssl_random_pseudo_bytes(32))); }

// =============== Sesión + CSRF =======================
if (session_status()===PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=generar_token();

// Flash de éxito (para PRG)
$flash_success = $_SESSION['flash_success'] ?? '';
if ($flash_success) unset($_SESSION['flash_success']);

$errores=[]; $name=$email=$message='';

// =============== Procesar POST =======================
if ($_SERVER['REQUEST_METHOD']==='POST') {
  // CSRF
  $token=$_POST['csrf_token']??'';
  if (!hash_equals($_SESSION['csrf_token']??'', $token)) $errores[]='Token inválido. Actualizá la página e intentá de nuevo.';
  // Honeypot
  if (!empty($_POST['website'])) $errores[]='Detección anti-spam activada.';

  // Datos
  $name    = limpiar($_POST['name']??'');
  $email   = limpiar($_POST['email']??'');
  $message = limpiar($_POST['message']??'');

  if ($name==='' || mb_strlen($name)<2) $errores[]='El nombre es demasiado corto.';
  if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errores[]='El email no es válido.';
  if ($message==='' || mb_strlen($message)<10) $errores[]='El mensaje es demasiado corto (mínimo 10 caracteres).';
  if (validar_header_injection($name) || validar_header_injection($email)) $errores[]='Formato inválido en los campos.';

  if (!$errores){
    $cuerpo =
      "Nuevo mensaje desde el formulario web\n\n".
      "Neural ID: $name\n".
      "Quantum Address: $email\n\n".
      "Transmission:\n$message\n".
      "\n— Fin del mensaje —\n".
      'IP: '.($_SERVER['REMOTE_ADDR']??'N/D')."\n".
      'Fecha: '.date('Y-m-d H:i:s');

    try{
      $mailer = new PHPMailer(true);
      $mailer->isSMTP();
      $mailer->SMTPDebug  = 0;               // SIN debug en producción
      $mailer->CharSet    = 'UTF-8';
      $mailer->Host       = SMTP_HOST;
      $mailer->SMTPAuth   = true;
      $mailer->Username   = SMTP_USER;
      $mailer->Password   = SMTP_PASS;
      if (strtolower(SMTP_SECURE)==='ssl'){
        $mailer->SMTPSecure= PHPMailer::ENCRYPTION_SMTPS;
        $mailer->Port      = 465;
      } else {
        $mailer->SMTPSecure= PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port      = SMTP_PORT;
      }

      $mailer->setFrom(REMITENTE_EMAIL, REMITENTE_NOMBRE);
      $mailer->addAddress(DESTINO_EMAIL);
      $mailer->addReplyTo($email, $name);

      $mailer->isHTML(false);
      $mailer->Subject = ASUNTO_EMAIL;
      $mailer->Body    = $cuerpo;

      $mailer->send();

      // --- PRG: Post/Redirect/Get (evita pantallazo y reenvío) ---
      $_SESSION['flash_success'] = '✅ ¡Transmisión enviada con éxito! Te responderemos pronto.';
      $_SESSION['csrf_token'] = generar_token(); // nuevo token
      $base = strtok($_SERVER['REQUEST_URI'] ?? '', '?'); // URL limpia, sin query
      header('Location: ' . $base . '#contact');
      exit;
    } catch (Exception $e){
      $errores[]='No se pudo enviar por SMTP: '.($e->getMessage() ?: 'Error desconocido');
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Ipsoia - The Future of IA moduls</title>
  <link href="templatemo-nexus-style.css" rel="stylesheet">

  <style>
    /* Fallback: si el JS falla, que .fade-up sea visible */
    .fade-up{opacity:1!important;transform:none!important}
    .alert{padding:12px 16px;border-radius:10px;margin:16px 0}
    .alert-success{background:#e7f8ee;border:1px solid #b9ebcd}
    .alert-error{background:#fde8e8;border:1px solid #f5b5b5}
    .hp{position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden}
  </style>

  <!-- n8n Chat (estilos del widget) -->
  <link href="https://cdn.jsdelivr.net/npm/@n8n/chat/dist/style.css" rel="stylesheet" />

  <style>
    /* Paleta base del widget */
    :root{
      --chat--color-primary:#7c3aed;            /* color del botón flotante */
      --chat--color-primary-shade-50:#6d28d9;
      --chat--color-primary-shade-100:#5b21b6;
      --chat--color-secondary:#20b69e;          /* burbuja del usuario */
      --chat--window--width:420px;              /* tamaño ventana */
      --chat--window--height:620px;
      --chat--border-radius:12px;
      --chat--toggle--size:60px;                /* valor base; luego lo escalamos */
    }
  </style>

  <!-- RESET: quita cualquier skin anterior SOLO en la ventana (no el botón) -->
  <style>
    #n8n-chat [class*="window"]:not([class*="toggle"])::before,
    #n8n-chat [class*="window"]:not([class*="toggle"])::after,
    #n8n-chat [class*="panel"]:not([class*="toggle"])::before,
    #n8n-chat [class*="panel"]:not([class*="toggle"])::after,
    #n8n-chat [class*="container"]:not([class*="toggle"])::before,
    #n8n-chat [class*="container"]:not([class*="toggle"])::after{
      content:none !important;
      display:none !important;
    }
    /* Por si alguna skin usó border-image */
    #n8n-chat [class*="window"]:not([class*="toggle"]),
    #n8n-chat [class*="panel"]:not([class*="toggle"]),
    #n8n-chat [class*="container"]:not([class*="toggle"]){
      border-image: none !important;
      background-image: none; /* no forzamos !important para no romper el default */
    }
  </style>

  <!-- BOTÓN FLOTE: halo neón solo en el botón -->
  <style>
    /* Tamaño responsive del botón */
    :root{
      --chat--toggle--size: clamp(90px, 10vmin, 160px);
    }
    @media (min-width:1280px){ :root{ --chat--toggle--size: clamp(110px, 9vmin, 180px); } }
    @media (min-width:1600px){ :root{ --chat--toggle--size: clamp(120px, 8vmin, 200px); } }

    /* Botón (toggle) base */
    #n8n-chat button,
    #n8n-chat .chat-toggle,
    #n8n-chat [class*="toggle"]{
      position: relative !important;
      overflow: visible !important;
      display: grid !important;
      place-items: center !important;
      z-index: 9999 !important;
      filter: drop-shadow(0 12px 26px rgba(0,0,0,.45)) !important;
      transform-style: preserve-3d !important;
    }

    /* Icono dentro del botón (75%) */
    #n8n-chat button > svg,
    #n8n-chat .chat-toggle > svg,
    #n8n-chat [class*="toggle"] > svg,
    #n8n-chat button > img,
    #n8n-chat .chat-toggle > img,
    #n8n-chat [class*="toggle"] > img{
      width: 75% !important;
      height: 75% !important;
      object-fit: contain !important;
      position: relative !important;
      z-index: 3 !important;
    }

    /* Halo neón circular */
    #n8n-chat button::before,
    #n8n-chat .chat-toggle::before,
    #n8n-chat [class*="toggle"]::before{
      content:"" !important;
      position:absolute !important;
      inset:-6px !important;                  /* acercar/alejar aro del borde */
      border-radius:999px !important;
      background: conic-gradient(#19e3ff, #7c3aed, #ff41e1, #19e3ff) !important;
      -webkit-mask: radial-gradient(closest-side, transparent calc(100% - 14px), #000 calc(100% - 14px)) !important;
              mask: radial-gradient(closest-side, transparent calc(100% - 14px), #000 calc(100% - 14px)) !important;
      filter: blur(8px) saturate(1.25) brightness(1.05) !important;
      animation: ipso-spin 2.8s linear infinite, ipso-hue 6s linear infinite !important;
      pointer-events:none !important;
      z-index:1 !important;
    }

    /* Brillos/relieve del botón */
    #n8n-chat button::after,
    #n8n-chat .chat-toggle::after,
    #n8n-chat [class*="toggle"]::after{
      content:"" !important;
      position:absolute !important;
      inset:0 !important;
      border-radius:999px !important;
      pointer-events:none !important;
      z-index:2 !important;
      box-shadow:
        inset 0 0 22px rgba(255,255,255,.10),
        inset 0 10px 24px rgba(255,255,255,.10),
        0 0 36px rgba(25,227,255,.40),
        0 0 68px rgba(255,65,225,.28) !important;
      background: radial-gradient(120% 120% at 30% 25%, rgba(255,255,255,.16), transparent 60%) !important;
    }

    /* Pausar animación al hacer hover o cuando la ventana esté abierta */
    #n8n-chat [aria-expanded="true"]::before,
    #n8n-chat button:hover::before{
      animation-play-state: paused !important;
      opacity:.9 !important;
    }

    @keyframes ipso-spin{ to{ transform: rotate(360deg); } }
    @keyframes ipso-hue{
      0%  { filter: blur(8px) hue-rotate(0deg)   saturate(1.25) brightness(1.05); }
      50% { filter: blur(8px) hue-rotate(180deg) saturate(1.25) brightness(1.05); }
      100%{ filter: blur(8px) hue-rotate(360deg) saturate(1.25) brightness(1.05); }
    }
  </style>
</head>
<body id="top">
  <!-- Enhanced Background Elements -->
  <div class="cyber-bg">
    <div class="cyber-gradient"></div>
    <div class="matrix-rain" id="matrixRain"></div>
  </div>
  <div class="particles" id="particlesContainer"></div>
  <div class="data-streams" id="dataStreams"></div>
  <div class="orb orb1"></div><div class="orb orb2"></div><div class="orb orb3"></div>
  <div class="grid-overlay"><div class="grid-lines"></div><div class="grid-glow"></div></div>
  <div class="scanlines"></div><div class="noise-overlay"></div>

  <!-- Navigation -->
  <nav>
    <div class="nav-container">
      <a href="#top" class="logo">Ipsoia</a>
      <ul class="nav-links">
        <li><a href="#features">Features</a></li>
        <li><a href="#pricing">Pricing</a></li>
        <li><a href="#stats">Stats</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>
      <div class="nav-bottom"><a href="#" class="cyber-button">IA CHAT</a></div>
      <button class="mobile-menu-button" id="mobileMenuBtn">
        <div class="hamburger"><span></span><span></span><span></span></div>
      </button>
    </div>
  </nav>

  <!-- Hero Section -->
  <section class="hero">
    <div class="hero-container">
      <h1 class="hero-title"><span class="hero-nexus">Ipso</span><span class="hero-flow">Agents</span></h1>
      <p class="hero-subtitle">The IA works, you rest.</p>
      <div class="hero-buttons">
        <a href="#" class="btn-primary">Initialize System</a>
        <a href="#" class="btn-secondary">View Documentation</a>
      </div>
    </div>
  </section>

  <!-- Stats Section -->
  <section class="stats fade-up" id="stats">
    <div class="stats-container">
      <div class="stats-grid">
        <div class="stat-item"><span class="stat-number">60%</span><span class="stat-label">Reduce costs</span></div>
        <div class="stat-item"><span class="stat-number">24hs</span><span class="stat-label">365 days</span></div>
        <div class="stat-item"><span class="stat-number">500k+</span><span class="stat-label">Tasks Processed</span></div>
        <div class="stat-item"><span class="stat-number">20+</span><span class="stat-label">lenguajes</span></div>
      </div>
    </div>
  </section>

  <!-- Features Section -->
  <section class="features fade-up" id="features">
    <div class="features-container">
      <div class="section-header">
        <p class="section-subtitle">Advanced modules designed for maximum efficiency and seamless integration</p>
      </div>
      <div class="features-grid">
        <div class="feature-card">
          <div><img width="20%" src="images/speed.png" alt="insta Icon"></div>
          <h3>Speed Processing</h3>
          <p>Experience lightning-fast data processing with our algorithms that handle complex workflows in microseconds.</p>
        </div>
        <div class="feature-card">
          <div><img width="20%" src="images/coneccion.png" alt="insta Icon"></div>
          <h3>Neural Networks</h3>
          <p>AI-powered decision making that learns from your team's patterns and optimizes collaboration in real-time.</p>
        </div>
        <div class="feature-card">
          <div><img width="20%" src="images/monitor.png" alt="insta Icon"></div>
          <h3>Integrations in websites</h3>
          <p>The integration is directly in your website and social networks.</p>
        </div>
        <div class="feature-card">
          <div><img width="20%" src="images/proteccion.png" alt="insta Icon"></div>
          <h3>Data safe</h3>
          <p>Only you have access to your data. Only the data that you want to collect.</p>
        </div>
        <div class="feature-card">
          <div><img width="20%" src="images/nbe2.png" alt="insta Icon"></div>
          <h3>Push forward processes</h3>
          <p>You won´t need a person 24/7 to manage your processes. Now all will be automatic in cloud.</p>
        </div>
        <div class="feature-card">
          <div><img width="20%" src="images/user.png" alt="insta Icon"></div>
          <h3>Looking for new clients</h3>
          <p>Our AI can look for new clients in real time. 100% automatic.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Pricing Section -->
  <section class="pricing fade-up" id="pricing">
    <div class="pricing-container">
      <div class="section-header">
        <h2 class="section-title">Access Levels</h2>
        <p class="section-subtitle">Choose your gateway to the future of collaboration</p>
      </div>
      <div class="pricing-grid">
        <div class="pricing-card">
          <div class="plan-name">Social media chats</div>
          <div class="plan-price">$149</div>
          <div class="plan-period">Monthly</div>
          <ul class="plan-features">
            <li>Customer chat assistance</li><li>24/7 support consultation</li><li>Faq´s Experience</li>
            <li>Technical manuals</li><li>Integration to websites</li>
          </ul>
          <a href="#" class="btn-secondary">Enter System</a>
        </div>
        <div class="pricing-card featured">
          <div class="plan-name">Call modules</div>
          <div class="plan-price">$2149</div>
          <div class="plan-period">Yearly</div>
          <ul class="plan-features">
            <li>automatic call response</li><li>Real human voice</li><li>Access to knowledge DB</li>
            <li>Access to IA chat system</li><li>3+ languages</li>
          </ul>
          <a href="#" class="btn-primary">Contact us</a>
        </div>
        <div class="pricing-card">
          <div class="plan-name">Specialitation</div>
          <div class="plan-price">$3999</div>
          <div class="plan-period">per system</div>
          <ul class="plan-features">
            <li>integration with CRM</li><li>Website integration</li><li>All social network</li>
            <li>Personalized Features</li><li>24/7 support</li><li>Dedicated server</li>
          </ul>
          <a href="#" class="btn-secondary">Ascend</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
  <section class="contact fade-up" id="contact">
    <div class="contact-container">
      <div class="section-header">
        <h2 class="section-title" id="contact-title">Initialize Contact</h2>
        <p class="section-subtitle">Send a transmission through the neural network</p>
      </div>

      <div class="contact-form-wrapper">
        <noscript><div class="alert alert-error">⚠️ JavaScript está desactivado. El formulario igual funciona; presioná “Transmit Message”.</div></noscript>

        <?php if (!empty($flash_success)): ?>
          <div class="alert alert-success"><?php echo $flash_success; ?></div>
        <?php elseif ($errores): ?>
          <div class="alert alert-error">
            <strong>⚠️ Hubo problemas al enviar:</strong>
            <ul>
            <?php foreach ($errores as $e): ?>
              <li><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form id="contactForm"
              action="<?php echo htmlspecialchars(strtok($_SERVER['REQUEST_URI'] ?? '', '?'), ENT_QUOTES, 'UTF-8'); ?>#contact"
              method="post"
              class="contact-form"
              autocomplete="on"
              novalidate
              aria-labelledby="contact-title">

          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" />

          <!-- Honeypot -->
          <div class="hp">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" value="" autocomplete="off"/>
          </div>

          <div class="form-group">
            <label for="name">Neural ID</label>
            <input type="text" id="name" name="name" placeholder="Enter your designation" required
                   value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="form-group">
            <label for="email">Quantum Address</label>
            <input type="email" id="email" name="email" placeholder="your.id@Ipsoia.com" required
                   value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="form-group">
            <label for="message">Transmission</label>
            <textarea id="message" name="message" rows="5" placeholder="Compose your message to the network..." required><?php
              echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></textarea>
          </div>

          <button type="submit" class="btn-primary">Transmit Message</button>
        </form>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="footer">
    <div class="footer-content">
      <div class="footer-links">
        <a href="privacy.html">Privacy Policy</a>
        <span class="footer-separator">•</span>
        <a href="#">Terms of Service</a>
        <span class="footer-separator">•</span>
        <a href="#">Documentation</a>
        <span class="footer-separator">•</span>
        <a href="#contact">Contact Support</a>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2025 Ipsoia Systems. All realities reserved.</p>
      </div>
    </div>
  </footer>

  <script src="templatemo-nexus-scripts.js"></script>

  <!-- n8n Chat -->
  <div id="n8n-chat"></div>

  <script type="module">
    import { createChat } from 'https://cdn.jsdelivr.net/npm/@n8n/chat/dist/chat.bundle.es.js';

    // Chat URL de tu Chat Trigger (modo Embedded Chat)
    const WEBHOOK_URL = 'https://ipsoia-n8n.2kjkty.easypanel.host/webhook/766f3f34-8e35-4749-aeae-e742d458379d/chat';

    createChat({
      webhookUrl: WEBHOOK_URL,
      target: '#n8n-chat',
      mode: 'window',              // botón flotante + ventanita
      loadPreviousSession: false,  // sin historial
      enableStreaming: false,      // sin SSE
      defaultLanguage: 'en',
      i18n: {
        en: {
          title: 'Hello! 👋',
          subtitle: 'You are chatting with Ipsoia Assistant.',
          footer: '',
          getStarted: 'New conversation',
          inputPlaceholder: 'Type your question…',
        },
      },
      initialMessages: [
        'Hello! 👋',
        'I am your Ipsoia assistant. How can I help you today?',
      ],
      metadata: { source: 'website', page: window.location.href },
    });
  </script>
  <!-- /n8n Chat -->
</body>
</html>
