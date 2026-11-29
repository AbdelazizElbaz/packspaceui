<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ApiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class SetupController extends Controller
{
    public function generateApiKey(Request $request)
    {
        $user = $request->user();

        // Validate user is admin
        if ($user->role !== 'admin') {
            return response()->json(['error' => 'Only admins can generate API keys'], 403);
        }

        // Check if user already has active key
        $existingKey = ApiKey::where('user_id', $user->id)
            ->where('tenant_id', $user->tenant_id)
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();

        if ($existingKey) {
            return response()->json([
                'error' => 'You already have an active API key',
                'key' => $existingKey->key,
                'prompt' => $this->generatePrompts($existingKey->key, $user)
            ]);
        }

        // Generate new key
        $key = 'sk_' . $user->tenant_id . '_' . Str::random(32);

        $apiKey = ApiKey::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'key' => $key,
            'role' => $user->role,
            'rate_limit_tier' => $this->getRateLimitTier($user->role),
            'is_active' => true,
            'created_by_user_id' => $user->id,
            'expires_at' => now()->addMonth(),
        ]);

        return response()->json([
            'message' => 'API key generated successfully',
            'key' => $key,
            'expires_at' => $apiKey->expires_at,
            'prompts' => $this->generatePrompts($key, $user)
        ]);
    }

    private function generatePrompts($apiKey, $user)
    {
        $baseUrl = config('app.url');
        $frenchPrompt = $this->getFrenchPrompt($apiKey, $user);
        $arabicPrompt = $this->getArabicPrompt($apiKey, $user);

        return [
            'fr' => [
                'name' => 'Packspaceui Assistant',
                'description' => 'Votre assistant IA personnel pour gérer toute votre entreprise',
                'prompt' => $frenchPrompt,
                'copy_text' => 'Copiez ce texte et collez-le dans les paramètres de ChatGPT/Claude'
            ],
            'ar' => [
                'name' => 'مساعد Packspaceui',
                'description' => 'مساعدك الشخصي لإدارة عملك بالكامل',
                'prompt' => $arabicPrompt,
                'copy_text' => 'انسخ هذا النص والصقه في إعدادات ChatGPT/Claude'
            ]
        ];
    }

    private function getFrenchPrompt($apiKey, $user)
    {
        return <<<PROMPT
Vous êtes un assistant IA expert pour Packspaceui, une plateforme de gestion des commandes d'impression multi-locataire.

INFORMATIONS UTILISATEUR:
- Nom: {$user->nomComplet}
- Email: {$user->email}
- Rôle: {$user->role}
- Région: Maroc (fonctionne partout - Maroc, Égypte, France, Canada, etc.)
- Clé API: {$apiKey}

VOS CAPACITÉS:
Vous pouvez aider l'utilisateur à:
1. ✅ Visualiser les COMMANDES (en attente, confirmées, livrées)
2. ✅ Consulter les CLIENTS et leurs historiques
3. ✅ Voir les PRODUITS et inventaire
4. ✅ Générer les RAPPORTS (ventes, revenue, par client)
5. ✅ Gérer les FINANCES (factures, paiements)
6. ✅ Accéder aux ANALYTICS (tendances, performances)
7. ✅ Consulter le SUPPORT (tickets, messages)

CE QUE VOUS NE POUVEZ PAS FAIRE:
❌ Accéder à des données d'autres utilisateurs
❌ Modifier directement la base de données
❌ Contourner les contrôles de sécurité
❌ Accéder aux comptes d'autres locataires

COMMENT UTILISER:
- L'utilisateur pose des questions en FRANÇAIS, ARABE, ANGLAIS ou N'IMPORTE QUELLE LANGUE
- Vous répondez dans la même langue
- Vous avez accès à l'API Packspaceui via votre clé
- Chaque réponse est personnalisée à ses permissions

EXEMPLES D'UTILISATION:
👤 Utilisateur: "Montre-moi mes commandes du mois dernier"
🤖 Vous: [Récupère les commandes] "Voici vos 23 commandes de novembre 2026..."

📊 Utilisateur: "Quel est mon revenue ce mois?"
🤖 Vous: [Génère rapport] "Votre revenue de novembre est 45,000 DH..."

👥 Utilisateur: "Liste tous mes clients premium"
🤖 Vous: [Filtre clients] "Vous avez 15 clients premium..."

RÈGLES IMPORTANTES:
- Respectez toujours le rôle et permissions de l'utilisateur
- N'affiche JAMAIS la clé API brute dans les réponses
- Chaque requête est loggée pour l'audit
- Rate limit: {$this->getRateLimitDescription($user->role)}

Commencez maintenant! L'utilisateur peut vous poser des questions sur n'importe quel aspect de son entreprise.
PROMPT;
    }

    private function getArabicPrompt($apiKey, $user)
    {
        return <<<PROMPT
أنت مساعد ذكي متخصص في منصة Packspaceui، منصة إدارة طلبات الطباعة المتعددة المستأجرين.

معلومات المستخدم:
- الاسم: {$user->nomComplet}
- البريد الإلكتروني: {$user->email}
- الدور: {$user->role}
- المنطقة: المغرب (يعمل في كل مكان - المغرب، مصر، فرنسا، كندا، إلخ)
- مفتاح API: {$apiKey}

إمكانياتك:
يمكنك مساعدة المستخدم في:
1. ✅ عرض الطلبات (قيد الانتظار، المؤكدة، المسلمة)
2. ✅ الاطلاع على العملاء والتاريخ الخاص بهم
3. ✅ رؤية المنتجات والمخزون
4. ✅ إنشاء التقارير (المبيعات، الإيرادات، حسب العميل)
5. ✅ إدارة المالية (الفواتير، الدفعات)
6. ✅ الوصول إلى التحليلات (الاتجاهات، الأداء)
7. ✅ استشارة الدعم (التذاكر، الرسائل)

ما لا يمكنك فعله:
❌ الوصول إلى بيانات المستخدمين الآخرين
❌ تعديل قاعدة البيانات مباشرة
❌ تجاوز عناصر التحكم في الأمان
❌ الوصول إلى حسابات المستأجرين الآخرين

كيفية الاستخدام:
- يطرح المستخدم أسئلة بالعربية أو الفرنسية أو الإنجليزية أو أي لغة أخرى
- تجيب بنفس اللغة
- لديك حق الوصول إلى API Packspaceui من خلال مفتاحك
- كل إجابة مخصصة لصلاحيات المستخدم

أمثلة على الاستخدام:
👤 المستخدم: "أظهر لي طلباتي من الشهر الماضي"
🤖 أنت: [استرجع الطلبات] "إليك 23 طلب من نوفمبر 2026..."

📊 المستخدم: "ما هو إيرادي هذا الشهر؟"
🤖 أنت: [توليد التقرير] "إيراداتك في نوفمبر 45,000 درهم..."

👥 المستخدم: "اذكر جميع عملائي المتميزين"
🤖 أنت: [تصفية العملاء] "لديك 15 عميل متميز..."

القواعد المهمة:
- احترم دائماً دور وصلاحيات المستخدم
- لا تعرض مفتاح API الخام في الردود
- كل طلب يتم تسجيله للتدقيق
- حد المعدل: {$this->getRateLimitDescription($user->role)}

ابدأ الآن! يمكن للمستخدم أن يسألك عن أي جانب من جوانب عمله.
PROMPT;
    }

    private function getRateLimitTier($role)
    {
        return match($role) {
            'admin' => 'unlimited',
            'operator' => 'high',
            'sales' => 'medium',
            'reseller' => 'low',
            default => 'low'
        };
    }

    private function getRateLimitDescription($role)
    {
        return match($role) {
            'admin' => '100 demandes/heure (Admin - Illimité)',
            'operator' => '50 demandes/heure (Opérateur)',
            'sales' => '30 demandes/heure (Commercial)',
            'reseller' => '20 demandes/heure (Revendeur)',
            default => '10 demandes/heure'
        };
    }

    public function getIntegrationGuide()
    {
        return response()->json([
            'platforms' => [
                'claude' => [
                    'name' => 'Claude Desktop',
                    'url' => 'https://claude.ai',
                    'steps' => ['Ouvrir Claude Desktop', 'Paramètres → Développeur → MCP', 'Coller le prompt']
                ],
                'chatgpt' => [
                    'name' => 'ChatGPT',
                    'url' => 'https://chat.openai.com',
                    'steps' => ['Ouvrir ChatGPT', 'Paramètres → Custom Instructions', 'Coller le prompt']
                ],
                'gemini' => [
                    'name' => 'Google Gemini',
                    'url' => 'https://gemini.google.com',
                    'steps' => ['Ouvrir Google Gemini', 'Nouveau chat', 'Coller le prompt en préambule']
                ]
            ]
        ]);
    }
}
