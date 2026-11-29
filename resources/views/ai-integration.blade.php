@extends('layouts.app')

@section('content')
<div class="ai-integration-container">
    <!-- Language Selector -->
    <div class="language-selector">
        <button class="lang-btn active" data-lang="fr">🇫🇷 Français</button>
        <button class="lang-btn" data-lang="ar">🇲🇦 العربية</button>
        <button class="lang-btn" data-lang="en">🇬🇧 English</button>
    </div>

    <!-- FRENCH VERSION -->
    <div class="content-section" data-lang="fr" style="display: block;">
        <div class="hero-section">
            <h1>🤖 Votre Assistant IA Personnel</h1>
            <p>Connectez votre entreprise avec les meilleures IA du monde (Claude, ChatGPT, Gemini) pour gérer votre business 24/7</p>
            <p class="subtitle">🌍 Fonctionne partout - Maroc, Égypte, France, Canada, etc.</p>
        </div>

        <!-- Step 1: Generate API Key -->
        <div class="step-card">
            <div class="step-number">1️⃣</div>
            <h2>Générer votre Clé API</h2>
            <p>Une seule clé pour tous les chatbots</p>

            <div class="action-box">
                @if(auth()->check())
                    @if($apiKey ?? false)
                        <div class="success-box">
                            <p>✅ Votre clé est prête:</p>
                            <code>{{ $apiKey->key }}</code>
                            <button class="copy-btn" onclick="copyToClipboard('{{ $apiKey->key }}')">Copier</button>
                        </div>
                    @else
                        <button class="btn-primary" onclick="generateApiKey()">📝 Générer ma Clé</button>
                    @endif
                @else
                    <p>👤 <a href="/login">Connectez-vous</a> pour générer votre clé API</p>
                @endif
            </div>
        </div>

        <!-- Step 2: Choose Platform -->
        <div class="step-card">
            <div class="step-number">2️⃣</div>
            <h2>Choisir votre Plateforme IA</h2>
            <p>Utilisez le même prompt sur n'importe quel nombre de chatbots en même temps</p>

            <div class="platforms-grid">
                <!-- Claude Desktop -->
                <div class="platform-card">
                    <h3>🧠 Claude Desktop</h3>
                    <p>Intelligence artificielle avancée par Anthropic</p>
                    <div class="features">
                        <span class="feature">✅ Meilleure compréhension</span>
                        <span class="feature">✅ Code natif</span>
                        <span class="feature">✅ Analyses détaillées</span>
                    </div>
                    <button class="btn-secondary" onclick="showGuide('claude')">Guide Claude →</button>
                </div>

                <!-- ChatGPT -->
                <div class="platform-card">
                    <h3>🚀 ChatGPT</h3>
                    <p>Interface très populaire, facile à utiliser</p>
                    <div class="features">
                        <span class="feature">✅ Plug-ins disponibles</span>
                        <span class="feature">✅ Interface simple</span>
                        <span class="feature">✅ Gratuit + Premium</span>
                    </div>
                    <button class="btn-secondary" onclick="showGuide('chatgpt')">Guide ChatGPT →</button>
                </div>

                <!-- Google Gemini -->
                <div class="platform-card">
                    <h3>🔮 Google Gemini</h3>
                    <p>Multimodal, intégration Google</p>
                    <div class="features">
                        <span class="feature">✅ Vision par image</span>
                        <span class="feature">✅ Intégration Gmail</span>
                        <span class="feature">✅ Gratuit accès</span>
                    </div>
                    <button class="btn-secondary" onclick="showGuide('gemini')">Guide Gemini →</button>
                </div>
            </div>
        </div>

        <!-- Step 3: Setup Instructions -->
        <div class="step-card">
            <div class="step-number">3️⃣</div>
            <h2>Comment Configurer (Très Simple!)</h2>

            <div class="tab-container">
                <button class="tab-button active" onclick="switchTab('tab-claude-fr')">Claude</button>
                <button class="tab-button" onclick="switchTab('tab-chatgpt-fr')">ChatGPT</button>
                <button class="tab-button" onclick="switchTab('tab-gemini-fr')">Gemini</button>
            </div>

            <!-- Claude Instructions -->
            <div id="tab-claude-fr" class="tab-content active">
                <h3>📖 Configuration Claude Desktop</h3>
                <ol>
                    <li>Téléchargez <a href="https://claude.ai/download">Claude Desktop</a> (gratuit)</li>
                    <li>Ouvrez l'application Claude</li>
                    <li>Allez dans <strong>Paramètres → Développeur → MCP Servers</strong></li>
                    <li>Copiez-collez le prompt ci-dessous</li>
                    <li>Redémarrez Claude</li>
                    <li>Voilà! Claude peut maintenant gérer votre entreprise ✨</li>
                </ol>
                <div class="prompt-box">
                    <div class="prompt-label">📋 Prompt à coller:</div>
                    <textarea id="claude-prompt-fr" readonly>{{ $prompts['fr']['prompt'] ?? 'Prompt will appear here' }}</textarea>
                    <button class="copy-btn" onclick="copyToClipboard(document.getElementById('claude-prompt-fr').value)">📋 Copier le Prompt</button>
                </div>

                <h4>🎯 Exemples d'utilisation:</h4>
                <div class="example-box">
                    <div class="example">
                        <p><strong>Vous:</strong> "Affiche mes commandes du mois dernier"</p>
                        <p><strong>Claude:</strong> "Voici vos 23 commandes de novembre 2026 avec statut, montant, et client..."</p>
                    </div>
                    <div class="example">
                        <p><strong>Vous:</strong> "Quel est mon chiffre d'affaires?"</p>
                        <p><strong>Claude:</strong> "Votre CA de novembre 2026 est 125,000 DH, en hausse de 15%..."</p>
                    </div>
                    <div class="example">
                        <p><strong>Vous:</strong> "Crée une commande pour Ahmed avec 100 flyers A4"</p>
                        <p><strong>Claude:</strong> "Commande créée ORD-2026-45631 pour Ahmed..."</p>
                    </div>
                </div>
            </div>

            <!-- ChatGPT Instructions -->
            <div id="tab-chatgpt-fr" class="tab-content">
                <h3>📖 Configuration ChatGPT</h3>
                <ol>
                    <li>Allez sur <a href="https://chat.openai.com">chat.openai.com</a></li>
                    <li>Connectez-vous à votre compte</li>
                    <li>Cliquez sur <strong>Paramètres → Custom Instructions</strong></li>
                    <li>Copiez-collez le prompt ci-dessous</li>
                    <li>C'est prêt! Commencez à discuter ✨</li>
                </ol>
                <div class="prompt-box">
                    <div class="prompt-label">📋 Prompt à coller:</div>
                    <textarea id="chatgpt-prompt-fr" readonly>{{ $prompts['fr']['prompt'] ?? 'Prompt will appear here' }}</textarea>
                    <button class="copy-btn" onclick="copyToClipboard(document.getElementById('chatgpt-prompt-fr').value)">📋 Copier le Prompt</button>
                </div>

                <h4>🎯 Exemples d'utilisation:</h4>
                <div class="example-box">
                    <div class="example">
                        <p><strong>Vous:</strong> "Liste mes clients premium"</p>
                        <p><strong>ChatGPT:</strong> "Vous avez 15 clients premium: FirstPaper, PrintNow, etc..."</p>
                    </div>
                    <div class="example">
                        <p><strong>Vous:</strong> "Génère un rapport de ventes de la semaine"</p>
                        <p><strong>ChatGPT:</strong> "Rapport hebdomadaire: 85 commandes, 45,000 DH de ventes..."</p>
                    </div>
                </div>
            </div>

            <!-- Gemini Instructions -->
            <div id="tab-gemini-fr" class="tab-content">
                <h3>📖 Configuration Google Gemini</h3>
                <ol>
                    <li>Allez sur <a href="https://gemini.google.com">gemini.google.com</a></li>
                    <li>Créez un nouveau chat</li>
                    <li>En début de conversation, copiez-collez le prompt ci-dessous</li>
                    <li>Appuyez sur Entrée</li>
                    <li>Gemini est maintenant configuré! ✨</li>
                </ol>
                <div class="prompt-box">
                    <div class="prompt-label">📋 Prompt à coller:</div>
                    <textarea id="gemini-prompt-fr" readonly>{{ $prompts['fr']['prompt'] ?? 'Prompt will appear here' }}</textarea>
                    <button class="copy-btn" onclick="copyToClipboard(document.getElementById('gemini-prompt-fr').value)">📋 Copier le Prompt</button>
                </div>

                <h4>🎯 Exemples d'utilisation:</h4>
                <div class="example-box">
                    <div class="example">
                        <p><strong>Vous:</strong> "Analyse mon inventaire"</p>
                        <p><strong>Gemini:</strong> "Votre inventaire: 500 flyers A4, 200 brochures A5, 100 cartes visite..."</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="step-card">
            <div class="step-number">✨</div>
            <h2>Ce que vous Pouvez Faire</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <h4>📊 Rapports & Analytics</h4>
                    <p>Générex des rapports en temps réel sur vos ventes, revenue, par client, par produit</p>
                </div>
                <div class="feature-card">
                    <h4>👥 Gestion Clients</h4>
                    <p>Consultez historique clients, commandes passées, préférences, notes</p>
                </div>
                <div class="feature-card">
                    <h4>📦 Gestion Commandes</h4>
                    <p>Visualisez toutes les commandes, statuts, suivez livraisons</p>
                </div>
                <div class="feature-card">
                    <h4>💰 Finances</h4>
                    <p>Vérifiez factures, paiements, dettes clients, cash flow</p>
                </div>
                <div class="feature-card">
                    <h4>📦 Inventaire</h4>
                    <p>Vérifiez stock produits, alertes rupture, mouvements stock</p>
                </div>
                <div class="feature-card">
                    <h4>🎁 Produits</h4>
                    <p>Consultez catalogue, prix, descriptions, images</p>
                </div>
                <div class="feature-card">
                    <h4>🔐 Sécurité</h4>
                    <p>Chaque utilisateur ne voit que ses données (multi-tenant sécurisé)</p>
                </div>
                <div class="feature-card">
                    <h4>🌍 Multi-Langue</h4>
                    <p>Utilisez en Français, Arabe, Anglais, ou n'importe quelle langue!</p>
                </div>
            </div>
        </div>

        <!-- Security & FAQ -->
        <div class="step-card">
            <h2>🔐 Sécurité & Questions</h2>
            <div class="faq">
                <details>
                    <summary>🔒 Mes données sont-elles sécurisées?</summary>
                    <p>Oui! Votre clé API est unique et chiffrée. Chaque utilisateur ne voit que ses données. Authentification OAuth + Rate Limiting. Audit trail complet de toutes les actions.</p>
                </details>
                <details>
                    <summary>❌ Qu'est-ce que les agents ne peuvent PAS faire?</summary>
                    <p>Les agents automtés (Zapier, Make, etc.) sont BLOQUÉS. Seuls les chatbots interactifs (Claude, ChatGPT, Gemini) sont autorisés. Ça évite les abus.</p>
                </details>
                <details>
                    <summary>🌍 Ça fonctionne partout dans le monde?</summary>
                    <p>Oui! L'architecture est mondiale. Fonctionne au Maroc, Égypte, France, Canada, USA, etc. Pas de limitations géographiques.</p>
                </details>
                <details>
                    <summary>📱 Peux-je utiliser sur mobile?</summary>
                    <p>Oui! Claude Desktop, ChatGPT app, et Gemini app sont disponibles sur iOS/Android.</p>
                </details>
                <details>
                    <summary>🔄 Peux-je utiliser plusieurs chatbots en même temps?</summary>
                    <p>Oui! Une clé fonctionne sur Claude + ChatGPT + Gemini simultanément. Rate limit est partagé entre tous (100 req/hour pour admin).</p>
                </details>
                <details>
                    <summary>🔑 Comment je change ma clé?</summary>
                    <p>Allez dans Paramètres → Clés API → Rotater. L'ancienne clé devient inactive, une nouvelle est générée.</p>
                </details>
            </div>
        </div>

        <!-- CTA -->
        <div class="cta-section">
            <h2>🚀 Prêt à Démarrer?</h2>
            <p>Une seule clé. Tous vos chatbots. Zéro complication.</p>
            @if(auth()->check())
                <button class="btn-primary-large" onclick="generateApiKey()">Générer mon Clé API Maintenant</button>
            @else
                <a href="/login" class="btn-primary-large">Se Connecter</a>
            @endif
        </div>
    </div>

    <!-- ARABIC VERSION -->
    <div class="content-section" data-lang="ar" style="display: none;">
        <div class="hero-section">
            <h1>🤖 مساعدك الذكي الشخصي</h1>
            <p>قم بربط عملك مع أفضل ذكاء اصطناعي (كلود، تشات جي بي تي، جيميني) لإدارة أعمالك 24/7</p>
            <p class="subtitle">🌍 يعمل في كل مكان - المغرب، مصر، فرنسا، كندا، إلخ</p>
        </div>

        <!-- Step 1: Generate API Key -->
        <div class="step-card">
            <div class="step-number">1️⃣</div>
            <h2>توليد مفتاح API الخاص بك</h2>
            <p>مفتاح واحد فقط لجميع روبوتات الدردشة</p>

            <div class="action-box">
                @if(auth()->check())
                    @if($apiKey ?? false)
                        <div class="success-box">
                            <p>✅ مفتاحك جاهز:</p>
                            <code>{{ $apiKey->key }}</code>
                            <button class="copy-btn" onclick="copyToClipboard('{{ $apiKey->key }}')">انسخ</button>
                        </div>
                    @else
                        <button class="btn-primary" onclick="generateApiKey()">📝 توليد مفتاحي</button>
                    @endif
                @else
                    <p>👤 <a href="/login">سجل دخول</a> لتوليد مفتاح API الخاص بك</p>
                @endif
            </div>
        </div>

        <!-- Step 2: Choose Platform -->
        <div class="step-card">
            <div class="step-number">2️⃣</div>
            <h2>اختر منصتك الذكية</h2>
            <p>استخدم نفس الموجه على أي عدد من روبوتات الدردشة في نفس الوقت</p>

            <div class="platforms-grid">
                <!-- Claude Desktop -->
                <div class="platform-card">
                    <h3>🧠 كلود Claude</h3>
                    <p>ذكاء اصطناعي متقدم من Anthropic</p>
                    <div class="features">
                        <span class="feature">✅ فهم أفضل</span>
                        <span class="feature">✅ كود أصلي</span>
                        <span class="feature">✅ تحليلات مفصلة</span>
                    </div>
                    <button class="btn-secondary" onclick="showGuide('claude')">دليل كلود →</button>
                </div>

                <!-- ChatGPT -->
                <div class="platform-card">
                    <h3>🚀 تشات جي بي تي ChatGPT</h3>
                    <p>واجهة شهيرة جداً وسهلة الاستخدام</p>
                    <div class="features">
                        <span class="feature">✅ إضافات متاحة</span>
                        <span class="feature">✅ واجهة بسيطة</span>
                        <span class="feature">✅ مجاني + متقدم</span>
                    </div>
                    <button class="btn-secondary" onclick="showGuide('chatgpt')">دليل ChatGPT →</button>
                </div>

                <!-- Google Gemini -->
                <div class="platform-card">
                    <h3>🔮 جيميني Google Gemini</h3>
                    <p>متعدد الوسائط، تكامل Google</p>
                    <div class="features">
                        <span class="feature">✅ رؤية الصور</span>
                        <span class="feature">✅ تكامل Gmail</span>
                        <span class="feature">✅ وصول مجاني</span>
                    </div>
                    <button class="btn-secondary" onclick="showGuide('gemini')">دليل جيميني →</button>
                </div>
            </div>
        </div>

        <!-- Step 3: Setup Instructions -->
        <div class="step-card">
            <div class="step-number">3️⃣</div>
            <h2>كيفية الإعداد (بسيط جداً!)</h2>

            <div class="tab-container">
                <button class="tab-button active" onclick="switchTab('tab-claude-ar')">كلود</button>
                <button class="tab-button" onclick="switchTab('tab-chatgpt-ar')">تشات جي بي تي</button>
                <button class="tab-button" onclick="switchTab('tab-gemini-ar')">جيميني</button>
            </div>

            <!-- Claude Instructions -->
            <div id="tab-claude-ar" class="tab-content active">
                <h3>📖 إعداد كلود Claude Desktop</h3>
                <ol>
                    <li>حمل <a href="https://claude.ai/download">تطبيق كلود</a> (مجاني)</li>
                    <li>افتح تطبيق كلود</li>
                    <li>اذهب إلى <strong>الإعدادات → المطور → خوادم MCP</strong></li>
                    <li>انسخ والصق الموجه أدناه</li>
                    <li>أعد تشغيل كلود</li>
                    <li>انتهى! كلود يمكنه الآن إدارة عملك ✨</li>
                </ol>
                <div class="prompt-box">
                    <div class="prompt-label">📋 الموجه للنسخ:</div>
                    <textarea id="claude-prompt-ar" readonly>{{ $prompts['ar']['prompt'] ?? 'سيظهر الموجه هنا' }}</textarea>
                    <button class="copy-btn" onclick="copyToClipboard(document.getElementById('claude-prompt-ar').value)">📋 انسخ الموجه</button>
                </div>

                <h4>🎯 أمثلة الاستخدام:</h4>
                <div class="example-box">
                    <div class="example">
                        <p><strong>أنت:</strong> "أظهر لي طلباتي من الشهر الماضي"</p>
                        <p><strong>كلود:</strong> "إليك 23 طلب من نوفمبر 2026 مع الحالة والمبلغ والعميل..."</p>
                    </div>
                    <div class="example">
                        <p><strong>أنت:</strong> "ما هو إيرادي؟"</p>
                        <p><strong>كلود:</strong> "إيراداتك في نوفمبر 125,000 درهم، زيادة 15%..."</p>
                    </div>
                </div>
            </div>

            <!-- ChatGPT Instructions -->
            <div id="tab-chatgpt-ar" class="tab-content">
                <h3>📖 إعداد تشات جي بي تي ChatGPT</h3>
                <ol>
                    <li>اذهب إلى <a href="https://chat.openai.com">chat.openai.com</a></li>
                    <li>سجل دخول إلى حسابك</li>
                    <li>انقر على <strong>الإعدادات → تعليمات مخصصة</strong></li>
                    <li>انسخ والصق الموجه أدناه</li>
                    <li>انتهى! ابدأ المحادثة ✨</li>
                </ol>
                <div class="prompt-box">
                    <div class="prompt-label">📋 الموجه للنسخ:</div>
                    <textarea id="chatgpt-prompt-ar" readonly>{{ $prompts['ar']['prompt'] ?? 'سيظهر الموجه هنا' }}</textarea>
                    <button class="copy-btn" onclick="copyToClipboard(document.getElementById('chatgpt-prompt-ar').value)">📋 انسخ الموجه</button>
                </div>
            </div>

            <!-- Gemini Instructions -->
            <div id="tab-gemini-ar" class="tab-content">
                <h3>📖 إعداد جيميني Google Gemini</h3>
                <ol>
                    <li>اذهب إلى <a href="https://gemini.google.com">gemini.google.com</a></li>
                    <li>ابدأ محادثة جديدة</li>
                    <li>في بداية المحادثة، انسخ والصق الموجه أدناه</li>
                    <li>اضغط دخول</li>
                    <li>جيميني جاهز الآن! ✨</li>
                </ol>
                <div class="prompt-box">
                    <div class="prompt-label">📋 الموجه للنسخ:</div>
                    <textarea id="gemini-prompt-ar" readonly>{{ $prompts['ar']['prompt'] ?? 'سيظهر الموجه هنا' }}</textarea>
                    <button class="copy-btn" onclick="copyToClipboard(document.getElementById('gemini-prompt-ar').value)">📋 انسخ الموجه</button>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="step-card">
            <div class="step-number">✨</div>
            <h2>ما الذي يمكنك فعله</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <h4>📊 التقارير والتحليلات</h4>
                    <p>أنشئ تقارير فورية عن المبيعات والإيرادات والعملاء والمنتجات</p>
                </div>
                <div class="feature-card">
                    <h4>👥 إدارة العملاء</h4>
                    <p>شاهد سجل العملاء والطلبات السابقة والتفضيلات</p>
                </div>
                <div class="feature-card">
                    <h4>📦 إدارة الطلبات</h4>
                    <p>اعرض جميع الطلبات والحالات وتتبع التسليمات</p>
                </div>
                <div class="feature-card">
                    <h4>💰 المالية</h4>
                    <p>تحقق من الفواتير والدفعات والديون والتدفق النقدي</p>
                </div>
                <div class="feature-card">
                    <h4>📦 المخزون</h4>
                    <p>تحقق من مستويات المخزون والتنبيهات والحركات</p>
                </div>
                <div class="feature-card">
                    <h4>🎁 المنتجات</h4>
                    <p>اعرض الكتالوج والأسعار والأوصاف والصور</p>
                </div>
                <div class="feature-card">
                    <h4>🔐 الأمان</h4>
                    <p>كل مستخدم يرى فقط بيانات نفسه (آمن متعدد المستأجرين)</p>
                </div>
                <div class="feature-card">
                    <h4>🌍 لغات متعددة</h4>
                    <p>استخدم بالعربية أو الفرنسية أو الإنجليزية أو أي لغة!</p>
                </div>
            </div>
        </div>

        <!-- CTA -->
        <div class="cta-section">
            <h2>🚀 جاهز للبدء؟</h2>
            <p>مفتاح واحد. جميع روبوتاتك. بدون تعقيد.</p>
            @if(auth()->check())
                <button class="btn-primary-large" onclick="generateApiKey()">توليد مفتاحي الآن</button>
            @else
                <a href="/login" class="btn-primary-large">تسجيل الدخول</a>
            @endif
        </div>
    </div>

    <!-- ENGLISH VERSION -->
    <div class="content-section" data-lang="en" style="display: none;">
        <div class="hero-section">
            <h1>🤖 Your Personal AI Assistant</h1>
            <p>Connect your business with the best AI platforms (Claude, ChatGPT, Gemini) to manage your business 24/7</p>
            <p class="subtitle">🌍 Works everywhere - Morocco, Egypt, France, Canada, etc.</p>
        </div>

        <!-- Features Section (Abbreviated for English) -->
        <div class="step-card">
            <h2>✨ What You Can Do</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <h4>📊 Reports & Analytics</h4>
                    <p>Generate real-time reports on sales, revenue, by client, by product</p>
                </div>
                <div class="feature-card">
                    <h4>👥 Client Management</h4>
                    <p>View client history, past orders, preferences, notes</p>
                </div>
                <div class="feature-card">
                    <h4>📦 Order Management</h4>
                    <p>See all orders, statuses, track deliveries</p>
                </div>
                <div class="feature-card">
                    <h4>💰 Finance</h4>
                    <p>Check invoices, payments, client debts, cash flow</p>
                </div>
                <div class="feature-card">
                    <h4>🌍 Global Access</h4>
                    <p>Works worldwide - Morocco, Egypt, France, Canada</p>
                </div>
                <div class="feature-card">
                    <h4>🔐 Secure & Multi-Tenant</h4>
                    <p>Each user sees only their data with advanced security</p>
                </div>
            </div>
        </div>

        <div class="cta-section">
            <h2>🚀 Ready to Get Started?</h2>
            <p>One key. All your chatbots. Zero complexity.</p>
            @if(auth()->check())
                <button class="btn-primary-large" onclick="generateApiKey()">Generate API Key Now</button>
            @else
                <a href="/login" class="btn-primary-large">Sign In</a>
            @endif
        </div>
    </div>
</div>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background: #f5f5f5;
        color: #333;
    }

    .ai-integration-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    .language-selector {
        display: flex;
        gap: 10px;
        margin-bottom: 40px;
        justify-content: center;
    }

    .lang-btn {
        padding: 10px 20px;
        border: 2px solid #ddd;
        border-radius: 8px;
        background: white;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
    }

    .lang-btn.active {
        background: #007bff;
        color: white;
        border-color: #0056b3;
    }

    .hero-section {
        text-align: center;
        margin-bottom: 60px;
    }

    .hero-section h1 {
        font-size: 2.5rem;
        margin-bottom: 20px;
        color: #007bff;
    }

    .hero-section p {
        font-size: 1.1rem;
        color: #666;
        margin-bottom: 10px;
    }

    .subtitle {
        font-size: 1.3rem;
        color: #28a745;
        font-weight: 600;
    }

    .step-card {
        background: white;
        border-radius: 12px;
        padding: 40px;
        margin-bottom: 30px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .step-number {
        font-size: 2rem;
        margin-bottom: 15px;
    }

    .step-card h2 {
        font-size: 1.8rem;
        margin-bottom: 15px;
        color: #007bff;
    }

    .step-card h3 {
        font-size: 1.5rem;
        margin-bottom: 20px;
        color: #333;
    }

    .step-card p {
        color: #666;
        margin-bottom: 20px;
        line-height: 1.6;
    }

    .platforms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin: 30px 0;
    }

    .platform-card {
        background: #f9f9f9;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        padding: 25px;
        transition: all 0.3s;
    }

    .platform-card:hover {
        border-color: #007bff;
        box-shadow: 0 4px 12px rgba(0,123,255,0.1);
    }

    .platform-card h3 {
        margin-bottom: 10px;
        color: #333;
    }

    .platform-card p {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 15px;
    }

    .features {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 15px 0;
    }

    .feature {
        font-size: 0.85rem;
        color: #28a745;
        font-weight: 500;
    }

    .btn-secondary {
        background: #007bff;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        transition: background 0.3s;
    }

    .btn-secondary:hover {
        background: #0056b3;
    }

    .tab-container {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 2px solid #e0e0e0;
    }

    .tab-button {
        background: none;
        border: none;
        padding: 15px 25px;
        font-size: 1rem;
        font-weight: 600;
        color: #666;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
    }

    .tab-button.active {
        color: #007bff;
        border-bottom-color: #007bff;
    }

    .tab-content {
        display: none;
        animation: fadeIn 0.3s;
    }

    .tab-content.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .tab-content ol {
        margin-left: 20px;
        margin-bottom: 25px;
        line-height: 2;
    }

    .tab-content li {
        margin-bottom: 10px;
        color: #333;
    }

    .prompt-box {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
    }

    .prompt-label {
        font-weight: 600;
        margin-bottom: 10px;
        color: #333;
    }

    textarea {
        width: 100%;
        height: 200px;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-family: 'Courier New', monospace;
        font-size: 0.85rem;
        resize: vertical;
        margin: 10px 0;
    }

    .copy-btn {
        background: #28a745;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        transition: background 0.3s;
    }

    .copy-btn:hover {
        background: #218838;
    }

    .example-box {
        background: #f0f8ff;
        border-left: 4px solid #007bff;
        padding: 20px;
        margin: 20px 0;
        border-radius: 6px;
    }

    .example {
        margin-bottom: 20px;
    }

    .example:last-child {
        margin-bottom: 0;
    }

    .example p {
        margin: 8px 0;
        font-size: 0.95rem;
    }

    .example p strong {
        color: #007bff;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin: 30px 0;
    }

    .feature-card {
        background: #f9f9f9;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 20px;
        transition: all 0.3s;
    }

    .feature-card:hover {
        border-color: #007bff;
        background: #f0f8ff;
    }

    .feature-card h4 {
        color: #007bff;
        margin-bottom: 10px;
        font-size: 1.1rem;
    }

    .feature-card p {
        color: #666;
        font-size: 0.9rem;
        line-height: 1.5;
    }

    .faq details {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 6px;
        padding: 15px;
        margin-bottom: 10px;
        cursor: pointer;
    }

    .faq summary {
        font-weight: 600;
        color: #007bff;
        outline: none;
    }

    .faq details p {
        margin-top: 15px;
        color: #666;
        line-height: 1.6;
    }

    .cta-section {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        color: white;
        padding: 60px 40px;
        border-radius: 12px;
        text-align: center;
        margin-top: 60px;
    }

    .cta-section h2 {
        font-size: 2rem;
        margin-bottom: 15px;
    }

    .cta-section p {
        font-size: 1.1rem;
        margin-bottom: 30px;
    }

    .btn-primary,
    .btn-primary-large {
        background: #28a745;
        color: white;
        border: none;
        padding: 15px 40px;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }

    .btn-primary-large {
        padding: 20px 50px;
        font-size: 1.1rem;
    }

    .btn-primary:hover,
    .btn-primary-large:hover {
        background: #218838;
    }

    .cta-section .btn-primary-large {
        background: white;
        color: #007bff;
    }

    .cta-section .btn-primary-large:hover {
        background: #f9f9f9;
    }

    .success-box {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
    }

    .success-box code {
        background: #fff;
        padding: 10px 15px;
        border-radius: 4px;
        display: block;
        margin: 10px 0;
        font-family: 'Courier New', monospace;
        word-break: break-all;
    }

    @media (max-width: 768px) {
        .ai-integration-container {
            padding: 20px 10px;
        }

        .hero-section h1 {
            font-size: 2rem;
        }

        .step-card {
            padding: 25px 15px;
        }

        .cta-section {
            padding: 40px 20px;
        }

        textarea {
            height: 150px;
            font-size: 0.75rem;
        }
    }
</style>

<script>
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('✅ Copié au presse-papiers!');
        });
    }

    function switchTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });

        // Remove active class from all buttons
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('active');
        });

        // Show selected tab
        document.getElementById(tabName).classList.add('active');
        event.target.classList.add('active');
    }

    function switchLanguage(lang) {
        document.querySelectorAll('.content-section').forEach(section => {
            section.style.display = 'none';
        });

        document.querySelectorAll('.lang-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        document.querySelector(`[data-lang="${lang}"]`).style.display = 'block';
        event.target.classList.add('active');

        // Scroll to top
        window.scrollTo(0, 0);
    }

    document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            switchLanguage(btn.dataset.lang);
        });
    });

    function generateApiKey() {
        // Will call backend endpoint
        fetch('/api/setup/generate-key', { method: 'POST' })
            .then(r => r.json())
            .then(data => {
                if (data.key) {
                    alert('✅ Clé générée: ' + data.key);
                    location.reload();
                }
            });
    }

    function showGuide(platform) {
        alert(`Guide ${platform} - Lisez les instructions ci-dessus`);
    }
</script>
@endsection
