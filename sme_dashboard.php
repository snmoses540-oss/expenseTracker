<?php
ob_start();

session_start();
include("dbconnect.php");

// Language handling - set user language from session, cookie, or database
$available_languages = [
    // Kenyan Languages
    'en' => ['name' => 'English', 'flag' => '🇬🇧', 'native' => 'English', 'code' => 'en'],
    'sw' => ['name' => 'Kiswahili', 'flag' => '🇰🇪', 'native' => 'Kiswahili', 'code' => 'sw'],
    'kik' => ['name' => 'Gikuyu', 'flag' => '🇰🇪', 'native' => 'Gĩkũyũ', 'code' => 'kik'],
    'luo' => ['name' => 'Luo', 'flag' => '🇰🇪', 'native' => 'Dholuo', 'code' => 'luo'],
    'luh' => ['name' => 'Luhya', 'flag' => '🇰🇪', 'native' => 'Luluhya', 'code' => 'luh'],
    'kam' => ['name' => 'Kamba', 'flag' => '🇰🇪', 'native' => 'Kikamba', 'code' => 'kam'],
    'mer' => ['name' => 'Meru', 'flag' => '🇰🇪', 'native' => 'Kimeru', 'code' => 'mer'],
    'kis' => ['name' => 'Kisii', 'flag' => '🇰🇪', 'native' => 'Ekegusii', 'code' => 'kis'],
    'kalen' => ['name' => 'Kalenjin', 'flag' => '🇰🇪', 'native' => 'Kalenjin', 'code' => 'kalen'],
    
    // East African Languages
    'lg' => ['name' => 'Luganda', 'flag' => '🇺🇬', 'native' => 'Luganda', 'code' => 'lg'],
    'nyn' => ['name' => 'Runyankore', 'flag' => '🇺🇬', 'native' => 'Runyankore', 'code' => 'nyn'],
    'rw' => ['name' => 'Kinyarwanda', 'flag' => '🇷🇼', 'native' => 'Ikinyarwanda', 'code' => 'rw'],
    'rn' => ['name' => 'Kirundi', 'flag' => '🇧🇮', 'native' => 'Ikirundi', 'code' => 'rn'],
    'tum' => ['name' => 'Chichewa', 'flag' => '🇲🇼', 'native' => 'Chichewa', 'code' => 'tum'],
    
    // Global Languages
    'fr' => ['name' => 'French', 'flag' => '🇫🇷', 'native' => 'Français', 'code' => 'fr'],
    'es' => ['name' => 'Spanish', 'flag' => '🇪🇸', 'native' => 'Español', 'code' => 'es'],
    'de' => ['name' => 'German', 'flag' => '🇩🇪', 'native' => 'Deutsch', 'code' => 'de'],
    'it' => ['name' => 'Italian', 'flag' => '🇮🇹', 'native' => 'Italiano', 'code' => 'it'],
    'pt' => ['name' => 'Portuguese', 'flag' => '🇵🇹', 'native' => 'Português', 'code' => 'pt'],
    'nl' => ['name' => 'Dutch', 'flag' => '🇳🇱', 'native' => 'Nederlands', 'code' => 'nl'],
    'ru' => ['name' => 'Russian', 'flag' => '🇷🇺', 'native' => 'Русский', 'code' => 'ru'],
    'zh' => ['name' => 'Chinese', 'flag' => '🇨🇳', 'native' => '中文', 'code' => 'zh'],
    'ja' => ['name' => 'Japanese', 'flag' => '🇯🇵', 'native' => '日本語', 'code' => 'ja'],
    'ko' => ['name' => 'Korean', 'flag' => '🇰🇷', 'native' => '한국어', 'code' => 'ko'],
    'ar' => ['name' => 'Arabic', 'flag' => '🇦🇪', 'native' => 'العربية', 'code' => 'ar'],
    'hi' => ['name' => 'Hindi', 'flag' => '🇮🇳', 'native' => 'हिन्दी', 'code' => 'hi'],
    'bn' => ['name' => 'Bengali', 'flag' => '🇧🇩', 'native' => 'বাংলা', 'code' => 'bn'],
    'ur' => ['name' => 'Urdu', 'flag' => '🇵🇰', 'native' => 'اردو', 'code' => 'ur'],
    'tr' => ['name' => 'Turkish', 'flag' => '🇹🇷', 'native' => 'Türkçe', 'code' => 'tr'],
    'el' => ['name' => 'Greek', 'flag' => '🇬🇷', 'native' => 'Ελληνικά', 'code' => 'el'],
    'he' => ['name' => 'Hebrew', 'flag' => '🇮🇱', 'native' => 'עברית', 'code' => 'he'],
    'th' => ['name' => 'Thai', 'flag' => '🇹🇭', 'native' => 'ไทย', 'code' => 'th'],
    'vi' => ['name' => 'Vietnamese', 'flag' => '🇻🇳', 'native' => 'Tiếng Việt', 'code' => 'vi'],
    'pl' => ['name' => 'Polish', 'flag' => '🇵🇱', 'native' => 'Polski', 'code' => 'pl'],
    'uk' => ['name' => 'Ukrainian', 'flag' => '🇺🇦', 'native' => 'Українська', 'code' => 'uk'],
    'ro' => ['name' => 'Romanian', 'flag' => '🇷🇴', 'native' => 'Română', 'code' => 'ro'],
    'hu' => ['name' => 'Hungarian', 'flag' => '🇭🇺', 'native' => 'Magyar', 'code' => 'hu'],
    'cs' => ['name' => 'Czech', 'flag' => '🇨🇿', 'native' => 'Čeština', 'code' => 'cs'],
    'sv' => ['name' => 'Swedish', 'flag' => '🇸🇪', 'native' => 'Svenska', 'code' => 'sv'],
    'da' => ['name' => 'Danish', 'flag' => '🇩🇰', 'native' => 'Dansk', 'code' => 'da'],
    'no' => ['name' => 'Norwegian', 'flag' => '🇳🇴', 'native' => 'Norsk', 'code' => 'no'],
    'fi' => ['name' => 'Finnish', 'flag' => '🇫🇮', 'native' => 'Suomi', 'code' => 'fi'],
    'som' => ['name' => 'Somali', 'flag' => '🇸🇴', 'native' => 'Soomaali', 'code' => 'som']
];

// Set current language
if (isset($_POST['set_language']) && isset($available_languages[$_POST['language_code']])) {
    $_SESSION['user_language'] = $_POST['language_code'];
    setcookie('user_language', $_POST['language_code'], time() + (86400 * 30), "/");
    $current_lang = $_POST['language_code'];
} elseif (isset($_SESSION['user_language']) && isset($available_languages[$_SESSION['user_language']])) {
    $current_lang = $_SESSION['user_language'];
} elseif (isset($_COOKIE['user_language']) && isset($available_languages[$_COOKIE['user_language']])) {
    $current_lang = $_COOKIE['user_language'];
} else {
    $current_lang = 'en';
}

// Complete translation array for all languages
$translations = [
    'en' => [
        // Navigation
        'dashboard' => 'Dashboard',
        'expenses' => 'Expenses',
        'transactions' => 'Transactions',
        'budget_planner' => 'Budget Planner',
        'insights' => 'Insights',
        'reports' => 'Reports',
        'categories' => 'Categories',
        'compliance' => 'Compliance',
        'complaints' => 'Complaints',
        'admin_feedback' => 'Admin Feedback',
        'support_tickets' => 'Support Tickets',
        'help_support' => 'Help & Support',
        'settings' => 'Settings',
        'delete_account' => 'Delete Account',
        'logout' => 'Logout',
        // Header
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Notifications',
        'mark_all_read' => 'Mark all read',
        'profile' => 'Profile',
        'profile_settings' => 'Profile Settings',
        'mpesa_settings' => 'M-PESA Settings',
        'language' => 'Language',
        // Dashboard
        'welcome_back' => 'Welcome back',
        'financial_overview' => "Here's your financial overview for today",
        'monthly_income' => 'Monthly Income',
        'add_income' => 'Add Income',
        'total_expenses' => 'Total Expenses',
        'lifetime_total' => 'Lifetime total',
        'monthly_total' => 'Monthly Total',
        'this_month' => 'This month',
        'todays_spend' => "Today's Spend",
        'average_expense' => 'Average Expense',
        'per_transaction' => 'Per transaction',
        'budget_health' => 'Budget Health',
        'edit_budget' => 'Edit Budget',
        'monthly_budget' => 'Monthly Budget',
        'spent_so_far' => 'Spent So Far',
        'remaining' => 'Remaining',
        'savings_rate' => 'Savings Rate',
        'set_your_budget' => 'Set Your Monthly Budget',
        'create_budget' => 'Create Budget',
        'no_budget_message' => 'You haven\'t set a monthly budget yet. Click the button above to get started!',
        // Action Buttons
        'add_expense' => 'Add Expense',
        'sync_mpesa' => 'Sync MPESA',
        'sync_bank' => 'Sync Bank',
        'export_pdf' => 'Export PDF',
        'export_csv' => 'Export CSV',
        // Charts
        'spending_trend' => '30-Day Spending Trend',
        'spending_by_category' => 'Spending by Category',
        'no_data_available' => 'No data available for the last 30 days',
        'no_categories_yet' => 'No categories with expenses yet',
        // AI Insights
        'ai_insights' => 'AI-Powered Financial Insights',
        'refresh' => 'Refresh',
        'no_insights_yet' => 'No Insights Yet',
        'add_first_expense' => 'Add Your First Expense',
        'add_more_expenses' => 'Add more expenses to receive personalized AI-powered financial insights and recommendations.',
        // Basic Insights
        'essential_vs_discretionary' => 'Essential vs Discretionary',
        'essential' => 'Essential',
        'discretionary' => 'Discretionary',
        'spending_by_day' => 'Spending by Day of Week',
        'top_categories' => 'Top Categories',
        'no_expenses_yet' => 'No expenses yet',
        // Tables
        'recent_transactions' => 'Recent Transactions',
        'search_expenses' => 'Search expenses...',
        'date' => 'Date',
        'category' => 'Category',
        'description' => 'Description',
        'amount' => 'Amount',
        'source' => 'Source',
        'actions' => 'Actions',
        'no_expenses_message' => 'No expenses yet. Click "Add Expense" to get started!',
        // Messages
        'expense_added' => 'Expense added successfully',
        'expense_deleted' => 'Expense deleted',
        'budget_updated' => 'Budget updated successfully',
        'settings_updated' => 'Settings updated successfully',
        'mpesa_settings_updated' => 'M-PESA settings updated',
        'message_sent' => 'Message sent to admin successfully',
        'report_generated' => 'Report generated successfully',
        'all_notifications_read' => 'All notifications marked as read',
        // Alerts
        'budget_alert' => 'Budget Alert!',
        'high_daily_spending' => "Today's spending is higher than your average. Consider reviewing.",
        // Modal Titles
        'add_new_expense' => 'Add New Expense',
        'set_your_budget_title' => 'Set Your Budget',
        'delete_account_title' => 'Delete Account',
        'confirm_logout' => 'Confirm Logout',
        'are_you_sure_logout' => 'Are you sure you want to logout?',
        // Form Labels
        'select_category' => 'Select Category',
        'receipt_optional' => 'Receipt (Optional)',
        'cancel' => 'Cancel',
        'save' => 'Save',
        // Trial Banner
        'free_trial' => "You're on a FREE 30-Day Trial",
        'days_remaining' => 'days remaining',
        'upgrade_now' => 'Upgrade Now',
        'plan' => 'Plan',
        'trial' => 'Trial',
        // Settings Page
        'general_settings' => 'General Settings',
        'currency' => 'Currency',
        'date_format' => 'Date Format',
        'timezone' => 'Timezone',
        'email_notifications' => 'Email Notifications',
        'sms_notifications' => 'SMS Notifications',
        'save_settings' => 'Save Settings',
        'payment_methods' => 'Payment Methods',
        'add_payment_method' => 'Add Payment Method',
        'method_type' => 'Method Type',
        'account_number' => 'Account Number',
        'account_name' => 'Account Name',
        'set_as_default' => 'Set as default payment method',
        'your_payment_methods' => 'Your Payment Methods',
        'no_payment_methods' => 'No payment methods added yet',
        // Compliance
        'compliance_rules' => 'Compliance Rules',
        'no_compliance_rules' => 'No Compliance Rules Yet',
        // Help & Support
        'help_support_title' => 'Help & Support',
        'find_answers' => 'Find answers to common questions and get assistance',
        'frequently_asked_questions' => 'Frequently Asked Questions',
        'contact_support' => 'Contact Support',
        'quick_actions' => 'Quick Actions',
        'submit_complaint' => 'Submit a Complaint',
        'create_support_ticket' => 'Create Support Ticket',
        'send_message_admin' => 'Send Message to Admin',
        'contact_information' => 'Contact Information',
        'video_tutorials' => 'Video Tutorials',
        // Additional
        'no_notifications' => 'No notifications yet',
        'transactions' => 'transactions',
        'above_average' => 'Above average',
        'below_average' => 'Below average',
        'try_to_save' => 'Try to save at least 10% of your income',
        'good_job_saving' => 'Good job! You\'re saving',
        'excellent_saving' => 'Excellent! You\'re saving',
        'most_spending_essentials' => 'Most of your spending is on essentials. You\'re managing necessities well!',
        'reduce_discretionary' => 'Consider if you can reduce discretionary spending to save more.',
        'good_balance' => 'Good balance between essential and discretionary spending.',
        'spend_most_on' => 'You spend the most on',
        'try_to_be_mindful' => 'Try to be mindful on that day!',
        'add_expenses_patterns' => 'Add expenses to see daily spending patterns!',
        'add_some_expenses' => 'Add some expenses to see insights!',
        'transaction_history' => 'Transaction History',
        'view_all_transactions' => 'View all your MPESA and Bank transactions',
        'reference' => 'Reference',
        'status' => 'Status',
        'synced' => 'Synced',
        'pending' => 'Pending',
        'spending_insights' => 'Spending Insights',
        'deep_dive_patterns' => 'Deep dive into your financial patterns and AI-powered recommendations',
        'ai_financial_advisor' => 'AI Financial Advisor',
        'daily_average' => 'Daily Average',
        'monthly_average' => 'Monthly Average',
        'highest_expense' => 'Highest Expense',
        'transaction_count' => 'Transaction Count',
        'spending_patterns' => 'Spending Patterns',
        'essential_vs_discretionary_breakdown' => 'Essential vs Discretionary Breakdown',
        'expense_history' => 'Expense History',
        'view_manage_expenses' => 'View and manage all your expenses',
        'all_expenses' => 'All Expenses',
        'financial_reports' => 'Financial Reports',
        'generate_download_reports' => 'Generate and download detailed reports for better insights',
        'report_generator' => 'Report Generator',
        'quick_reports' => 'Quick Reports',
        'custom_date_range' => 'Custom Date Range',
        'start_date' => 'Start Date',
        'end_date' => 'End Date',
        'current_period_stats' => 'Current Period Stats',
        'contact_admin' => 'Contact Admin',
        'send_message_admin_desc' => 'Send a message to the administrator for support or inquiries',
        'subject' => 'Subject',
        'message' => 'Message',
        'send_message' => 'Send Message',
        'upgrade_plan' => 'Upgrade Your Plan',
        'upgrade_desc' => 'Get access to premium features, unlimited reports, and priority support',
        'view_plans' => 'View Plans',
        'category_distribution' => 'Category Distribution',
        'monthly_comparison' => 'Monthly Comparison',
        'expense_categories' => 'Expense Categories',
        'manage_categories' => 'Manage your expense categories',
        'total_spent' => 'Total Spent',
        'percentage' => 'Percentage'
    ],
    
    // French
    'fr' => [
        'dashboard' => 'Tableau de bord',
        'expenses' => 'Dépenses',
        'transactions' => 'Transactions',
        'budget_planner' => 'Planificateur de budget',
        'insights' => 'Aperçus',
        'reports' => 'Rapports',
        'categories' => 'Catégories',
        'compliance' => 'Conformité',
        'complaints' => 'Réclamations',
        'admin_feedback' => 'Retour d\'administration',
        'support_tickets' => 'Tickets de support',
        'help_support' => 'Aide et support',
        'settings' => 'Paramètres',
        'delete_account' => 'Supprimer le compte',
        'logout' => 'Déconnexion',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Notifications',
        'mark_all_read' => 'Tout marquer comme lu',
        'profile' => 'Profil',
        'profile_settings' => 'Paramètres du profil',
        'mpesa_settings' => 'Paramètres M-PESA',
        'language' => 'Langue',
        'welcome_back' => 'Bon retour',
        'financial_overview' => 'Voici votre aperçu financier pour aujourd\'hui',
        'monthly_income' => 'Revenu mensuel',
        'add_income' => 'Ajouter un revenu',
        'total_expenses' => 'Dépenses totales',
        'lifetime_total' => 'Total à vie',
        'monthly_total' => 'Total mensuel',
        'this_month' => 'Ce mois-ci',
        'todays_spend' => 'Dépenses d\'aujourd\'hui',
        'average_expense' => 'Dépense moyenne',
        'per_transaction' => 'Par transaction',
        'budget_health' => 'Santé du budget',
        'edit_budget' => 'Modifier le budget',
        'monthly_budget' => 'Budget mensuel',
        'spent_so_far' => 'Dépensé jusqu\'à présent',
        'remaining' => 'Restant',
        'savings_rate' => 'Taux d\'épargne',
        'set_your_budget' => 'Définissez votre budget mensuel',
        'create_budget' => 'Créer un budget',
        'no_budget_message' => 'Vous n\'avez pas encore défini de budget mensuel. Cliquez sur le bouton ci-dessus pour commencer !',
        'add_expense' => 'Ajouter une dépense',
        'sync_mpesa' => 'Synchroniser MPESA',
        'sync_bank' => 'Synchroniser la banque',
        'export_pdf' => 'Exporter en PDF',
        'export_csv' => 'Exporter en CSV',
        'spending_trend' => 'Tendance des dépenses sur 30 jours',
        'spending_by_category' => 'Dépenses par catégorie',
        'no_data_available' => 'Aucune donnée disponible pour les 30 derniers jours',
        'no_categories_yet' => 'Aucune catégorie avec des dépenses pour le moment',
        'ai_insights' => 'Aperçus financiers alimentés par l\'IA',
        'refresh' => 'Actualiser',
        'no_insights_yet' => 'Aucun aperçu pour le moment',
        'add_first_expense' => 'Ajoutez votre première dépense',
        'add_more_expenses' => 'Ajoutez plus de dépenses pour recevoir des aperçus financiers personnalisés et des recommandations.',
        'essential_vs_discretionary' => 'Essentiel vs Discrétionnaire',
        'essential' => 'Essentiel',
        'discretionary' => 'Discrétionnaire',
        'spending_by_day' => 'Dépenses par jour de la semaine',
        'top_categories' => 'Catégories principales',
        'no_expenses_yet' => 'Aucune dépense pour le moment',
        'recent_transactions' => 'Transactions récentes',
        'search_expenses' => 'Rechercher des dépenses...',
        'date' => 'Date',
        'category' => 'Catégorie',
        'description' => 'Description',
        'amount' => 'Montant',
        'source' => 'Source',
        'actions' => 'Actions',
        'no_expenses_message' => 'Aucune dépense pour le moment. Cliquez sur "Ajouter une dépense" pour commencer !',
        'expense_added' => 'Dépense ajoutée avec succès',
        'expense_deleted' => 'Dépense supprimée',
        'budget_updated' => 'Budget mis à jour avec succès',
        'settings_updated' => 'Paramètres mis à jour avec succès',
        'mpesa_settings_updated' => 'Paramètres M-PESA mis à jour',
        'message_sent' => 'Message envoyé à l\'administrateur avec succès',
        'report_generated' => 'Rapport généré avec succès',
        'all_notifications_read' => 'Toutes les notifications marquées comme lues',
        'budget_alert' => 'Alerte budget !',
        'high_daily_spending' => 'Les dépenses d\'aujourd\'hui sont plus élevées que votre moyenne. Envisagez de les examiner.',
        'add_new_expense' => 'Ajouter une nouvelle dépense',
        'set_your_budget_title' => 'Définissez votre budget',
        'delete_account_title' => 'Supprimer le compte',
        'confirm_logout' => 'Confirmer la déconnexion',
        'are_you_sure_logout' => 'Êtes-vous sûr de vouloir vous déconnecter ?',
        'select_category' => 'Sélectionner une catégorie',
        'receipt_optional' => 'Reçu (Optionnel)',
        'cancel' => 'Annuler',
        'save' => 'Enregistrer',
        'free_trial' => 'Vous bénéficiez d\'un essai gratuit de 30 jours',
        'days_remaining' => 'jours restants',
        'upgrade_now' => 'Mettre à niveau maintenant',
        'plan' => 'Plan',
        'trial' => 'Essai',
        'general_settings' => 'Paramètres généraux',
        'currency' => 'Devise',
        'date_format' => 'Format de date',
        'timezone' => 'Fuseau horaire',
        'email_notifications' => 'Notifications par e-mail',
        'sms_notifications' => 'Notifications SMS',
        'save_settings' => 'Enregistrer les paramètres',
        'payment_methods' => 'Méthodes de paiement',
        'add_payment_method' => 'Ajouter une méthode de paiement',
        'method_type' => 'Type de méthode',
        'account_number' => 'Numéro de compte',
        'account_name' => 'Nom du compte',
        'set_as_default' => 'Définir comme méthode de paiement par défaut',
        'your_payment_methods' => 'Vos méthodes de paiement',
        'no_payment_methods' => 'Aucune méthode de paiement ajoutée pour le moment',
        'compliance_rules' => 'Règles de conformité',
        'no_compliance_rules' => 'Aucune règle de conformité pour le moment',
        'help_support_title' => 'Aide et support',
        'find_answers' => 'Trouvez des réponses aux questions courantes et obtenez de l\'aide',
        'frequently_asked_questions' => 'Questions fréquemment posées',
        'contact_support' => 'Contacter le support',
        'quick_actions' => 'Actions rapides',
        'submit_complaint' => 'Soumettre une réclamation',
        'create_support_ticket' => 'Créer un ticket de support',
        'send_message_admin' => 'Envoyer un message à l\'administrateur',
        'contact_information' => 'Coordonnées',
        'video_tutorials' => 'Tutoriels vidéo',
        'no_notifications' => 'Aucune notification pour le moment',
        'transactions' => 'transactions',
        'above_average' => 'Au-dessus de la moyenne',
        'below_average' => 'En dessous de la moyenne',
        'try_to_save' => 'Essayez d\'économiser au moins 10% de vos revenus',
        'good_job_saving' => 'Bon travail ! Vous économisez',
        'excellent_saving' => 'Excellent ! Vous économisez',
        'most_spending_essentials' => 'La plupart de vos dépenses sont essentielles. Vous gérez bien vos besoins !',
        'reduce_discretionary' => 'Envisagez de réduire les dépenses discrétionnaires pour économiser davantage.',
        'good_balance' => 'Bon équilibre entre les dépenses essentielles et discrétionnaires.',
        'spend_most_on' => 'Vous dépensez le plus le',
        'try_to_be_mindful' => 'Essayez d\'être attentif ce jour-là !',
        'add_expenses_patterns' => 'Ajoutez des dépenses pour voir les schémas de dépenses quotidiens !',
        'add_some_expenses' => 'Ajoutez des dépenses pour voir des aperçus !',
        'transaction_history' => 'Historique des transactions',
        'view_all_transactions' => 'Voir toutes vos transactions MPESA et bancaires',
        'reference' => 'Référence',
        'status' => 'Statut',
        'synced' => 'Synchronisé',
        'pending' => 'En attente',
        'spending_insights' => 'Aperçus des dépenses',
        'deep_dive_patterns' => 'Plongez en profondeur dans vos modèles financiers et les recommandations alimentées par l\'IA',
        'ai_financial_advisor' => 'Conseiller financier IA',
        'daily_average' => 'Moyenne quotidienne',
        'monthly_average' => 'Moyenne mensuelle',
        'highest_expense' => 'Dépense la plus élevée',
        'transaction_count' => 'Nombre de transactions',
        'spending_patterns' => 'Modèles de dépenses',
        'essential_vs_discretionary_breakdown' => 'Répartition Essentiel vs Discrétionnaire',
        'expense_history' => 'Historique des dépenses',
        'view_manage_expenses' => 'Voir et gérer toutes vos dépenses',
        'all_expenses' => 'Toutes les dépenses',
        'financial_reports' => 'Rapports financiers',
        'generate_download_reports' => 'Générez et téléchargez des rapports détaillés pour de meilleurs aperçus',
        'report_generator' => 'Générateur de rapports',
        'quick_reports' => 'Rapports rapides',
        'custom_date_range' => 'Plage de dates personnalisée',
        'start_date' => 'Date de début',
        'end_date' => 'Date de fin',
        'current_period_stats' => 'Statistiques de la période actuelle',
        'contact_admin' => 'Contacter l\'administrateur',
        'send_message_admin_desc' => 'Envoyez un message à l\'administrateur pour obtenir de l\'aide ou des informations',
        'subject' => 'Sujet',
        'message' => 'Message',
        'send_message' => 'Envoyer le message',
        'upgrade_plan' => 'Améliorez votre forfait',
        'upgrade_desc' => 'Accédez aux fonctionnalités premium, aux rapports illimités et au support prioritaire',
        'view_plans' => 'Voir les forfaits',
        'category_distribution' => 'Répartition des catégories',
        'monthly_comparison' => 'Comparaison mensuelle',
        'expense_categories' => 'Catégories de dépenses',
        'manage_categories' => 'Gérez vos catégories de dépenses',
        'total_spent' => 'Total dépensé',
        'percentage' => 'Pourcentage'
    ],
    
    // Spanish
    'es' => [
        'dashboard' => 'Tablero',
        'expenses' => 'Gastos',
        'transactions' => 'Transacciones',
        'budget_planner' => 'Planificador de presupuesto',
        'insights' => 'Perspectivas',
        'reports' => 'Informes',
        'categories' => 'Categorías',
        'compliance' => 'Cumplimiento',
        'complaints' => 'Quejas',
        'admin_feedback' => 'Comentarios del administrador',
        'support_tickets' => 'Tickets de soporte',
        'help_support' => 'Ayuda y soporte',
        'settings' => 'Configuración',
        'delete_account' => 'Eliminar cuenta',
        'logout' => 'Cerrar sesión',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Notificaciones',
        'mark_all_read' => 'Marcar todo como leído',
        'profile' => 'Perfil',
        'profile_settings' => 'Configuración de perfil',
        'mpesa_settings' => 'Configuración M-PESA',
        'language' => 'Idioma',
        'welcome_back' => 'Bienvenido de nuevo',
        'financial_overview' => 'Aquí está su resumen financiero de hoy',
        'monthly_income' => 'Ingresos mensuales',
        'add_income' => 'Agregar ingresos',
        'total_expenses' => 'Gastos totales',
        'lifetime_total' => 'Total de por vida',
        'monthly_total' => 'Total mensual',
        'this_month' => 'Este mes',
        'todays_spend' => 'Gastos de hoy',
        'average_expense' => 'Gasto promedio',
        'per_transaction' => 'Por transacción',
        'budget_health' => 'Salud del presupuesto',
        'edit_budget' => 'Editar presupuesto',
        'monthly_budget' => 'Presupuesto mensual',
        'spent_so_far' => 'Gastado hasta ahora',
        'remaining' => 'Restante',
        'savings_rate' => 'Tasa de ahorro',
        'set_your_budget' => 'Establezca su presupuesto mensual',
        'create_budget' => 'Crear presupuesto',
        'no_budget_message' => 'Aún no ha establecido un presupuesto mensual. ¡Haga clic en el botón de arriba para comenzar!',
        'add_expense' => 'Agregar gasto',
        'sync_mpesa' => 'Sincronizar MPESA',
        'sync_bank' => 'Sincronizar banco',
        'export_pdf' => 'Exportar PDF',
        'export_csv' => 'Exportar CSV',
        'spending_trend' => 'Tendencia de gastos de 30 días',
        'spending_by_category' => 'Gastos por categoría',
        'no_data_available' => 'No hay datos disponibles para los últimos 30 días',
        'no_categories_yet' => 'Aún no hay categorías con gastos',
        'ai_insights' => 'Perspectivas financieras impulsadas por IA',
        'refresh' => 'Actualizar',
        'no_insights_yet' => 'Aún no hay perspectivas',
        'add_first_expense' => 'Agregue su primer gasto',
        'add_more_expenses' => 'Agregue más gastos para recibir perspectivas financieras personalizadas y recomendaciones.',
        'essential_vs_discretionary' => 'Esencial vs Discrecional',
        'essential' => 'Esencial',
        'discretionary' => 'Discrecional',
        'spending_by_day' => 'Gastos por día de la semana',
        'top_categories' => 'Principales categorías',
        'no_expenses_yet' => 'Aún no hay gastos',
        'recent_transactions' => 'Transacciones recientes',
        'search_expenses' => 'Buscar gastos...',
        'date' => 'Fecha',
        'category' => 'Categoría',
        'description' => 'Descripción',
        'amount' => 'Cantidad',
        'source' => 'Fuente',
        'actions' => 'Acciones',
        'no_expenses_message' => 'Aún no hay gastos. ¡Haga clic en "Agregar gasto" para comenzar!',
        'expense_added' => 'Gasto agregado exitosamente',
        'expense_deleted' => 'Gasto eliminado',
        'budget_updated' => 'Presupuesto actualizado exitosamente',
        'settings_updated' => 'Configuración actualizada exitosamente',
        'mpesa_settings_updated' => 'Configuración de M-PESA actualizada',
        'message_sent' => 'Mensaje enviado al administrador exitosamente',
        'report_generated' => 'Informe generado exitosamente',
        'all_notifications_read' => 'Todas las notificaciones marcadas como leídas',
        'budget_alert' => '¡Alerta de presupuesto!',
        'high_daily_spending' => 'El gasto de hoy es más alto que su promedio. Considere revisarlo.',
        'add_new_expense' => 'Agregar nuevo gasto',
        'set_your_budget_title' => 'Establezca su presupuesto',
        'delete_account_title' => 'Eliminar cuenta',
        'confirm_logout' => 'Confirmar cierre de sesión',
        'are_you_sure_logout' => '¿Está seguro de que desea cerrar sesión?',
        'select_category' => 'Seleccionar categoría',
        'receipt_optional' => 'Recibo (Opcional)',
        'cancel' => 'Cancelar',
        'save' => 'Guardar',
        'free_trial' => 'Estás en una prueba gratuita de 30 días',
        'days_remaining' => 'días restantes',
        'upgrade_now' => 'Mejorar ahora',
        'plan' => 'Plan',
        'trial' => 'Prueba',
        'general_settings' => 'Configuración general',
        'currency' => 'Moneda',
        'date_format' => 'Formato de fecha',
        'timezone' => 'Zona horaria',
        'email_notifications' => 'Notificaciones por correo electrónico',
        'sms_notifications' => 'Notificaciones por SMS',
        'save_settings' => 'Guardar configuración',
        'payment_methods' => 'Métodos de pago',
        'add_payment_method' => 'Agregar método de pago',
        'method_type' => 'Tipo de método',
        'account_number' => 'Número de cuenta',
        'account_name' => 'Nombre de cuenta',
        'set_as_default' => 'Establecer como método de pago predeterminado',
        'your_payment_methods' => 'Tus métodos de pago',
        'no_payment_methods' => 'Aún no se han agregado métodos de pago',
        'compliance_rules' => 'Reglas de cumplimiento',
        'no_compliance_rules' => 'Aún no hay reglas de cumplimiento',
        'help_support_title' => 'Ayuda y soporte',
        'find_answers' => 'Encuentre respuestas a preguntas comunes y obtenga asistencia',
        'frequently_asked_questions' => 'Preguntas frecuentes',
        'contact_support' => 'Contactar soporte',
        'quick_actions' => 'Acciones rápidas',
        'submit_complaint' => 'Enviar queja',
        'create_support_ticket' => 'Crear ticket de soporte',
        'send_message_admin' => 'Enviar mensaje al administrador',
        'contact_information' => 'Información de contacto',
        'video_tutorials' => 'Tutoriales en video',
        'no_notifications' => 'Aún no hay notificaciones',
        'transactions' => 'transacciones',
        'above_average' => 'Por encima del promedio',
        'below_average' => 'Por debajo del promedio',
        'try_to_save' => 'Intente ahorrar al menos el 10% de sus ingresos',
        'good_job_saving' => '¡Buen trabajo! Estás ahorrando',
        'excellent_saving' => '¡Excelente! Estás ahorrando',
        'most_spending_essentials' => 'La mayoría de sus gastos son esenciales. ¡Está manejando bien las necesidades!',
        'reduce_discretionary' => 'Considere si puede reducir los gastos discrecionales para ahorrar más.',
        'good_balance' => 'Buen equilibrio entre gastos esenciales y discrecionales.',
        'spend_most_on' => 'Gastas más los',
        'try_to_be_mindful' => '¡Trate de ser consciente ese día!',
        'add_expenses_patterns' => '¡Agregue gastos para ver patrones de gastos diarios!',
        'add_some_expenses' => '¡Agregue algunos gastos para ver perspectivas!',
        'transaction_history' => 'Historial de transacciones',
        'view_all_transactions' => 'Ver todas sus transacciones MPESA y bancarias',
        'reference' => 'Referencia',
        'status' => 'Estado',
        'synced' => 'Sincronizado',
        'pending' => 'Pendiente',
        'spending_insights' => 'Perspectivas de gastos',
        'deep_dive_patterns' => 'Profundice en sus patrones financieros y recomendaciones impulsadas por IA',
        'ai_financial_advisor' => 'Asesor financiero IA',
        'daily_average' => 'Promedio diario',
        'monthly_average' => 'Promedio mensual',
        'highest_expense' => 'Gasto más alto',
        'transaction_count' => 'Cantidad de transacciones',
        'spending_patterns' => 'Patrones de gastos',
        'essential_vs_discretionary_breakdown' => 'Desglose Esencial vs Discrecional',
        'expense_history' => 'Historial de gastos',
        'view_manage_expenses' => 'Ver y administrar todos sus gastos',
        'all_expenses' => 'Todos los gastos',
        'financial_reports' => 'Informes financieros',
        'generate_download_reports' => 'Genere y descargue informes detallados para obtener mejores perspectivas',
        'report_generator' => 'Generador de informes',
        'quick_reports' => 'Informes rápidos',
        'custom_date_range' => 'Rango de fechas personalizado',
        'start_date' => 'Fecha de inicio',
        'end_date' => 'Fecha de fin',
        'current_period_stats' => 'Estadísticas del período actual',
        'contact_admin' => 'Contactar administrador',
        'send_message_admin_desc' => 'Envíe un mensaje al administrador para obtener soporte o consultas',
        'subject' => 'Asunto',
        'message' => 'Mensaje',
        'send_message' => 'Enviar mensaje',
        'upgrade_plan' => 'Mejore su plan',
        'upgrade_desc' => 'Obtenga acceso a funciones premium, informes ilimitados y soporte prioritario',
        'view_plans' => 'Ver planes',
        'category_distribution' => 'Distribución de categorías',
        'monthly_comparison' => 'Comparación mensual',
        'expense_categories' => 'Categorías de gastos',
        'manage_categories' => 'Administre sus categorías de gastos',
        'total_spent' => 'Total gastado',
        'percentage' => 'Porcentaje'
    ],
    
    // German
    'de' => [
        'dashboard' => 'Dashboard',
        'expenses' => 'Ausgaben',
        'transactions' => 'Transaktionen',
        'budget_planner' => 'Budgetplaner',
        'insights' => 'Einblicke',
        'reports' => 'Berichte',
        'categories' => 'Kategorien',
        'compliance' => 'Compliance',
        'complaints' => 'Beschwerden',
        'admin_feedback' => 'Admin-Feedback',
        'support_tickets' => 'Support-Tickets',
        'help_support' => 'Hilfe & Support',
        'settings' => 'Einstellungen',
        'delete_account' => 'Konto löschen',
        'logout' => 'Abmelden',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Benachrichtigungen',
        'mark_all_read' => 'Alle als gelesen markieren',
        'profile' => 'Profil',
        'profile_settings' => 'Profileinstellungen',
        'mpesa_settings' => 'M-PESA-Einstellungen',
        'language' => 'Sprache',
        'welcome_back' => 'Willkommen zurück',
        'financial_overview' => 'Hier ist Ihre finanzielle Übersicht für heute',
        'monthly_income' => 'Monatliches Einkommen',
        'add_income' => 'Einkommen hinzufügen',
        'total_expenses' => 'Gesamtausgaben',
        'lifetime_total' => 'Lebenszeit-Gesamtsumme',
        'monthly_total' => 'Monatliche Gesamtsumme',
        'this_month' => 'Diesen Monat',
        'todays_spend' => 'Heutige Ausgaben',
        'average_expense' => 'Durchschnittliche Ausgabe',
        'per_transaction' => 'Pro Transaktion',
        'budget_health' => 'Budget-Gesundheit',
        'edit_budget' => 'Budget bearbeiten',
        'monthly_budget' => 'Monatliches Budget',
        'spent_so_far' => 'Bisher ausgegeben',
        'remaining' => 'Verbleibend',
        'savings_rate' => 'Sparrate',
        'set_your_budget' => 'Legen Sie Ihr monatliches Budget fest',
        'create_budget' => 'Budget erstellen',
        'no_budget_message' => 'Sie haben noch kein monatliches Budget festgelegt. Klicken Sie auf die Schaltfläche oben, um zu beginnen!',
        'add_expense' => 'Ausgabe hinzufügen',
        'sync_mpesa' => 'MPESA synchronisieren',
        'sync_bank' => 'Bank synchronisieren',
        'export_pdf' => 'PDF exportieren',
        'export_csv' => 'CSV exportieren',
        'spending_trend' => '30-Tage-Ausgabentrend',
        'spending_by_category' => 'Ausgaben nach Kategorie',
        'no_data_available' => 'Keine Daten für die letzten 30 Tage verfügbar',
        'no_categories_yet' => 'Noch keine Kategorien mit Ausgaben',
        'ai_insights' => 'KI-gestützte Finanzeinblicke',
        'refresh' => 'Aktualisieren',
        'no_insights_yet' => 'Noch keine Einblicke',
        'add_first_expense' => 'Fügen Sie Ihre erste Ausgabe hinzu',
        'add_more_expenses' => 'Fügen Sie weitere Ausgaben hinzu, um personalisierte KI-gestützte Finanzeinblicke und Empfehlungen zu erhalten.',
        'essential_vs_discretionary' => 'Notwendig vs. Disziplinär',
        'essential' => 'Notwendig',
        'discretionary' => 'Disziplinär',
        'spending_by_day' => 'Ausgaben nach Wochentag',
        'top_categories' => 'Top-Kategorien',
        'no_expenses_yet' => 'Noch keine Ausgaben',
        'recent_transactions' => 'Letzte Transaktionen',
        'search_expenses' => 'Ausgaben suchen...',
        'date' => 'Datum',
        'category' => 'Kategorie',
        'description' => 'Beschreibung',
        'amount' => 'Betrag',
        'source' => 'Quelle',
        'actions' => 'Aktionen',
        'no_expenses_message' => 'Noch keine Ausgaben. Klicken Sie auf "Ausgabe hinzufügen", um zu beginnen!',
        'expense_added' => 'Ausgabe erfolgreich hinzugefügt',
        'expense_deleted' => 'Ausgabe gelöscht',
        'budget_updated' => 'Budget erfolgreich aktualisiert',
        'settings_updated' => 'Einstellungen erfolgreich aktualisiert',
        'mpesa_settings_updated' => 'M-PESA-Einstellungen aktualisiert',
        'message_sent' => 'Nachricht erfolgreich an Admin gesendet',
        'report_generated' => 'Bericht erfolgreich generiert',
        'all_notifications_read' => 'Alle Benachrichtigungen als gelesen markiert',
        'budget_alert' => 'Budget-Warnung!',
        'high_daily_spending' => 'Die heutigen Ausgaben sind höher als Ihr Durchschnitt. Überlegen Sie, diese zu überprüfen.',
        'add_new_expense' => 'Neue Ausgabe hinzufügen',
        'set_your_budget_title' => 'Legen Sie Ihr Budget fest',
        'delete_account_title' => 'Konto löschen',
        'confirm_logout' => 'Abmeldung bestätigen',
        'are_you_sure_logout' => 'Sind Sie sicher, dass Sie sich abmelden möchten?',
        'select_category' => 'Kategorie auswählen',
        'receipt_optional' => 'Beleg (Optional)',
        'cancel' => 'Abbrechen',
        'save' => 'Speichern',
        'free_trial' => 'Sie haben eine KOSTENLOSE 30-Tage-Testversion',
        'days_remaining' => 'Tage verbleibend',
        'upgrade_now' => 'Jetzt upgraden',
        'plan' => 'Plan',
        'trial' => 'Testversion',
        'general_settings' => 'Allgemeine Einstellungen',
        'currency' => 'Währung',
        'date_format' => 'Datumsformat',
        'timezone' => 'Zeitzone',
        'email_notifications' => 'E-Mail-Benachrichtigungen',
        'sms_notifications' => 'SMS-Benachrichtigungen',
        'save_settings' => 'Einstellungen speichern',
        'payment_methods' => 'Zahlungsmethoden',
        'add_payment_method' => 'Zahlungsmethode hinzufügen',
        'method_type' => 'Methodentyp',
        'account_number' => 'Kontonummer',
        'account_name' => 'Kontoname',
        'set_as_default' => 'Als Standardzahlungsmethode festlegen',
        'your_payment_methods' => 'Ihre Zahlungsmethoden',
        'no_payment_methods' => 'Noch keine Zahlungsmethoden hinzugefügt',
        'compliance_rules' => 'Compliance-Regeln',
        'no_compliance_rules' => 'Noch keine Compliance-Regeln',
        'help_support_title' => 'Hilfe & Support',
        'find_answers' => 'Finden Sie Antworten auf häufig gestellte Fragen und erhalten Sie Hilfe',
        'frequently_asked_questions' => 'Häufig gestellte Fragen',
        'contact_support' => 'Support kontaktieren',
        'quick_actions' => 'Schnellaktionen',
        'submit_complaint' => 'Beschwerde einreichen',
        'create_support_ticket' => 'Support-Ticket erstellen',
        'send_message_admin' => 'Nachricht an Admin senden',
        'contact_information' => 'Kontaktinformationen',
        'video_tutorials' => 'Video-Tutorials',
        'no_notifications' => 'Noch keine Benachrichtigungen',
        'transactions' => 'Transaktionen',
        'above_average' => 'Über dem Durchschnitt',
        'below_average' => 'Unter dem Durchschnitt',
        'try_to_save' => 'Versuchen Sie, mindestens 10% Ihres Einkommens zu sparen',
        'good_job_saving' => 'Gute Arbeit! Sie sparen',
        'excellent_saving' => 'Ausgezeichnet! Sie sparen',
        'most_spending_essentials' => 'Die meisten Ihrer Ausgaben sind notwendig. Sie verwalten Ihre Bedürfnisse gut!',
        'reduce_discretionary' => 'Überlegen Sie, ob Sie diskretionäre Ausgaben reduzieren können, um mehr zu sparen.',
        'good_balance' => 'Gutes Gleichgewicht zwischen notwendigen und diskretionären Ausgaben.',
        'spend_most_on' => 'Sie geben am meisten am',
        'try_to_be_mindful' => 'Versuchen Sie, an diesem Tag achtsam zu sein!',
        'add_expenses_patterns' => 'Fügen Sie Ausgaben hinzu, um tägliche Ausgabenmuster zu sehen!',
        'add_some_expenses' => 'Fügen Sie einige Ausgaben hinzu, um Einblicke zu erhalten!',
        'transaction_history' => 'Transaktionsverlauf',
        'view_all_transactions' => 'Alle Ihre MPESA- und Banktransaktionen anzeigen',
        'reference' => 'Referenz',
        'status' => 'Status',
        'synced' => 'Synchronisiert',
        'pending' => 'Ausstehend',
        'spending_insights' => 'Ausgabeneinblicke',
        'deep_dive_patterns' => 'Tauchen Sie tief in Ihre finanziellen Muster und KI-gestützte Empfehlungen ein',
        'ai_financial_advisor' => 'KI-Finanzberater',
        'daily_average' => 'Tagesdurchschnitt',
        'monthly_average' => 'Monatsdurchschnitt',
        'highest_expense' => 'Höchste Ausgabe',
        'transaction_count' => 'Anzahl der Transaktionen',
        'spending_patterns' => 'Ausgabenmuster',
        'essential_vs_discretionary_breakdown' => 'Aufschlüsselung Notwendig vs. Disziplinär',
        'expense_history' => 'Ausgabenhistorie',
        'view_manage_expenses' => 'Alle Ihre Ausgaben anzeigen und verwalten',
        'all_expenses' => 'Alle Ausgaben',
        'financial_reports' => 'Finanzberichte',
        'generate_download_reports' => 'Erstellen und laden Sie detaillierte Berichte für bessere Einblicke herunter',
        'report_generator' => 'Berichtsgenerator',
        'quick_reports' => 'Schnellberichte',
        'custom_date_range' => 'Benutzerdefinierter Zeitraum',
        'start_date' => 'Startdatum',
        'end_date' => 'Enddatum',
        'current_period_stats' => 'Statistiken des aktuellen Zeitraums',
        'contact_admin' => 'Admin kontaktieren',
        'send_message_admin_desc' => 'Senden Sie eine Nachricht an den Administrator für Unterstützung oder Anfragen',
        'subject' => 'Betreff',
        'message' => 'Nachricht',
        'send_message' => 'Nachricht senden',
        'upgrade_plan' => 'Upgrade Ihres Plans',
        'upgrade_desc' => 'Erhalten Sie Zugang zu Premium-Funktionen, unbegrenzten Berichten und vorrangigem Support',
        'view_plans' => 'Pläne anzeigen',
        'category_distribution' => 'Kategorieverteilung',
        'monthly_comparison' => 'Monatsvergleich',
        'expense_categories' => 'Ausgabenkategorien',
        'manage_categories' => 'Verwalten Sie Ihre Ausgabenkategorien',
        'total_spent' => 'Insgesamt ausgegeben',
        'percentage' => 'Prozentsatz'
    ],
    
    // Chinese (Simplified)
    'zh' => [
        'dashboard' => '仪表板',
        'expenses' => '支出',
        'transactions' => '交易',
        'budget_planner' => '预算规划器',
        'insights' => '洞察',
        'reports' => '报告',
        'categories' => '类别',
        'compliance' => '合规性',
        'complaints' => '投诉',
        'admin_feedback' => '管理员反馈',
        'support_tickets' => '支持工单',
        'help_support' => '帮助与支持',
        'settings' => '设置',
        'delete_account' => '删除账户',
        'logout' => '退出登录',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => '通知',
        'mark_all_read' => '全部标记为已读',
        'profile' => '个人资料',
        'profile_settings' => '个人资料设置',
        'mpesa_settings' => 'M-PESA设置',
        'language' => '语言',
        'welcome_back' => '欢迎回来',
        'financial_overview' => '这是您今天的财务概览',
        'monthly_income' => '月收入',
        'add_income' => '添加收入',
        'total_expenses' => '总支出',
        'lifetime_total' => '终身总计',
        'monthly_total' => '月度总计',
        'this_month' => '本月',
        'todays_spend' => '今日支出',
        'average_expense' => '平均支出',
        'per_transaction' => '每笔交易',
        'budget_health' => '预算健康度',
        'edit_budget' => '编辑预算',
        'monthly_budget' => '月预算',
        'spent_so_far' => '至今已支出',
        'remaining' => '剩余',
        'savings_rate' => '储蓄率',
        'set_your_budget' => '设置您的月预算',
        'create_budget' => '创建预算',
        'no_budget_message' => '您尚未设置月预算。点击上方按钮开始！',
        'add_expense' => '添加支出',
        'sync_mpesa' => '同步MPESA',
        'sync_bank' => '同步银行',
        'export_pdf' => '导出PDF',
        'export_csv' => '导出CSV',
        'spending_trend' => '30天支出趋势',
        'spending_by_category' => '按类别支出',
        'no_data_available' => '过去30天无可用数据',
        'no_categories_yet' => '尚无有支出的类别',
        'ai_insights' => 'AI驱动的财务洞察',
        'refresh' => '刷新',
        'no_insights_yet' => '暂无洞察',
        'add_first_expense' => '添加您的第一笔支出',
        'add_more_expenses' => '添加更多支出以获取个性化的AI财务洞察和建议。',
        'essential_vs_discretionary' => '必要 vs 非必要',
        'essential' => '必要',
        'discretionary' => '非必要',
        'spending_by_day' => '按星期几支出',
        'top_categories' => '热门类别',
        'no_expenses_yet' => '暂无支出',
        'recent_transactions' => '最近交易',
        'search_expenses' => '搜索支出...',
        'date' => '日期',
        'category' => '类别',
        'description' => '描述',
        'amount' => '金额',
        'source' => '来源',
        'actions' => '操作',
        'no_expenses_message' => '暂无支出。点击"添加支出"开始！',
        'expense_added' => '支出添加成功',
        'expense_deleted' => '支出已删除',
        'budget_updated' => '预算更新成功',
        'settings_updated' => '设置更新成功',
        'mpesa_settings_updated' => 'M-PESA设置已更新',
        'message_sent' => '消息已成功发送给管理员',
        'report_generated' => '报告生成成功',
        'all_notifications_read' => '所有通知已标记为已读',
        'budget_alert' => '预算警报！',
        'high_daily_spending' => '今日支出高于您的平均水平。请考虑审查。',
        'add_new_expense' => '添加新支出',
        'set_your_budget_title' => '设置您的预算',
        'delete_account_title' => '删除账户',
        'confirm_logout' => '确认退出',
        'are_you_sure_logout' => '您确定要退出登录吗？',
        'select_category' => '选择类别',
        'receipt_optional' => '收据（可选）',
        'cancel' => '取消',
        'save' => '保存',
        'free_trial' => '您正在进行30天免费试用',
        'days_remaining' => '剩余天数',
        'upgrade_now' => '立即升级',
        'plan' => '计划',
        'trial' => '试用',
        'general_settings' => '常规设置',
        'currency' => '货币',
        'date_format' => '日期格式',
        'timezone' => '时区',
        'email_notifications' => '邮件通知',
        'sms_notifications' => '短信通知',
        'save_settings' => '保存设置',
        'payment_methods' => '支付方式',
        'add_payment_method' => '添加支付方式',
        'method_type' => '方式类型',
        'account_number' => '账号',
        'account_name' => '账户名',
        'set_as_default' => '设为默认支付方式',
        'your_payment_methods' => '您的支付方式',
        'no_payment_methods' => '尚未添加支付方式',
        'compliance_rules' => '合规规则',
        'no_compliance_rules' => '暂无合规规则',
        'help_support_title' => '帮助与支持',
        'find_answers' => '查找常见问题答案并获得帮助',
        'frequently_asked_questions' => '常见问题',
        'contact_support' => '联系支持',
        'quick_actions' => '快速操作',
        'submit_complaint' => '提交投诉',
        'create_support_ticket' => '创建支持工单',
        'send_message_admin' => '发送消息给管理员',
        'contact_information' => '联系信息',
        'video_tutorials' => '视频教程',
        'no_notifications' => '暂无通知',
        'transactions' => '交易',
        'above_average' => '高于平均水平',
        'below_average' => '低于平均水平',
        'try_to_save' => '尝试储蓄至少收入的10%',
        'good_job_saving' => '做得好！您正在储蓄',
        'excellent_saving' => '太棒了！您正在储蓄',
        'most_spending_essentials' => '您的支出大部分是必需品。您在很好地管理生活必需品！',
        'reduce_discretionary' => '考虑是否可以减少非必要支出以增加储蓄。',
        'good_balance' => '必要支出和非必要支出之间保持良好平衡。',
        'spend_most_on' => '您在支出最多',
        'try_to_be_mindful' => '尝试在那一天注意支出！',
        'add_expenses_patterns' => '添加支出以查看每日支出模式！',
        'add_some_expenses' => '添加一些支出以查看洞察！',
        'transaction_history' => '交易历史',
        'view_all_transactions' => '查看您的所有MPESA和银行交易',
        'reference' => '参考号',
        'status' => '状态',
        'synced' => '已同步',
        'pending' => '待处理',
        'spending_insights' => '支出洞察',
        'deep_dive_patterns' => '深入了解您的财务模式和AI驱动的建议',
        'ai_financial_advisor' => 'AI财务顾问',
        'daily_average' => '日均值',
        'monthly_average' => '月均值',
        'highest_expense' => '最高支出',
        'transaction_count' => '交易数量',
        'spending_patterns' => '支出模式',
        'essential_vs_discretionary_breakdown' => '必要与非必要支出细分',
        'expense_history' => '支出历史',
        'view_manage_expenses' => '查看和管理您的所有支出',
        'all_expenses' => '所有支出',
        'financial_reports' => '财务报告',
        'generate_download_reports' => '生成并下载详细报告以获得更好的洞察',
        'report_generator' => '报告生成器',
        'quick_reports' => '快速报告',
        'custom_date_range' => '自定义日期范围',
        'start_date' => '开始日期',
        'end_date' => '结束日期',
        'current_period_stats' => '当前期间统计',
        'contact_admin' => '联系管理员',
        'send_message_admin_desc' => '向管理员发送消息以获得支持或咨询',
        'subject' => '主题',
        'message' => '消息',
        'send_message' => '发送消息',
        'upgrade_plan' => '升级您的计划',
        'upgrade_desc' => '获得高级功能、无限报告和优先支持',
        'view_plans' => '查看计划',
        'category_distribution' => '类别分布',
        'monthly_comparison' => '月度比较',
        'expense_categories' => '支出类别',
        'manage_categories' => '管理您的支出类别',
        'total_spent' => '总支出',
        'percentage' => '百分比'
    ],
    
    // Arabic
    'ar' => [
        'dashboard' => 'لوحة التحكم',
        'expenses' => 'المصروفات',
        'transactions' => 'المعاملات',
        'budget_planner' => 'مخطط الميزانية',
        'insights' => 'الرؤى',
        'reports' => 'التقارير',
        'categories' => 'الفئات',
        'compliance' => 'الامتثال',
        'complaints' => 'الشكاوى',
        'admin_feedback' => 'ملاحظات المشرف',
        'support_tickets' => 'تذاكر الدعم',
        'help_support' => 'المساعدة والدعم',
        'settings' => 'الإعدادات',
        'delete_account' => 'حذف الحساب',
        'logout' => 'تسجيل الخروج',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'الإشعارات',
        'mark_all_read' => 'تحديد الكل كمقروء',
        'profile' => 'الملف الشخصي',
        'profile_settings' => 'إعدادات الملف الشخصي',
        'mpesa_settings' => 'إعدادات M-PESA',
        'language' => 'اللغة',
        'welcome_back' => 'مرحباً بعودتك',
        'financial_overview' => 'هذه نظرة عامة على حالتك المالية اليوم',
        'monthly_income' => 'الدخل الشهري',
        'add_income' => 'إضافة دخل',
        'total_expenses' => 'إجمالي المصروفات',
        'lifetime_total' => 'الإجمالي مدى الحياة',
        'monthly_total' => 'الإجمالي الشهري',
        'this_month' => 'هذا الشهر',
        'todays_spend' => 'مصروفات اليوم',
        'average_expense' => 'متوسط المصروفات',
        'per_transaction' => 'لكل معاملة',
        'budget_health' => 'صحة الميزانية',
        'edit_budget' => 'تعديل الميزانية',
        'monthly_budget' => 'الميزانية الشهرية',
        'spent_so_far' => 'المصروف حتى الآن',
        'remaining' => 'المتبقي',
        'savings_rate' => 'معدل الادخار',
        'set_your_budget' => 'حدد ميزانيتك الشهرية',
        'create_budget' => 'إنشاء ميزانية',
        'no_budget_message' => 'لم تقم بتحديد ميزانية شهرية بعد. انقر على الزر أعلاه للبدء!',
        'add_expense' => 'إضافة مصروف',
        'sync_mpesa' => 'مزامنة MPESA',
        'sync_bank' => 'مزامنة البنك',
        'export_pdf' => 'تصدير PDF',
        'export_csv' => 'تصدير CSV',
        'spending_trend' => 'اتجاه المصروفات لـ 30 يومًا',
        'spending_by_category' => 'المصروفات حسب الفئة',
        'no_data_available' => 'لا توجد بيانات متاحة لآخر 30 يومًا',
        'no_categories_yet' => 'لا توجد فئات بها مصروفات بعد',
        'ai_insights' => 'رؤى مالية مدعومة بالذكاء الاصطناعي',
        'refresh' => 'تحديث',
        'no_insights_yet' => 'لا توجد رؤى بعد',
        'add_first_expense' => 'أضف مصروفك الأول',
        'add_more_expenses' => 'أضف المزيد من المصروفات للحصول على رؤى مالية مخصصة وتوصيات مدعومة بالذكاء الاصطناعي.',
        'essential_vs_discretionary' => 'الأساسي مقابل الاختياري',
        'essential' => 'أساسي',
        'discretionary' => 'اختياري',
        'spending_by_day' => 'المصروفات حسب يوم الأسبوع',
        'top_categories' => 'أفضل الفئات',
        'no_expenses_yet' => 'لا توجد مصروفات بعد',
        'recent_transactions' => 'المعاملات الأخيرة',
        'search_expenses' => 'البحث عن مصروفات...',
        'date' => 'التاريخ',
        'category' => 'الفئة',
        'description' => 'الوصف',
        'amount' => 'المبلغ',
        'source' => 'المصدر',
        'actions' => 'الإجراءات',
        'no_expenses_message' => 'لا توجد مصروفات بعد. انقر على "إضافة مصروف" للبدء!',
        'expense_added' => 'تمت إضافة المصروف بنجاح',
        'expense_deleted' => 'تم حذف المصروف',
        'budget_updated' => 'تم تحديث الميزانية بنجاح',
        'settings_updated' => 'تم تحديث الإعدادات بنجاح',
        'mpesa_settings_updated' => 'تم تحديث إعدادات M-PESA',
        'message_sent' => 'تم إرسال الرسالة إلى المشرف بنجاح',
        'report_generated' => 'تم إنشاء التقرير بنجاح',
        'all_notifications_read' => 'تم تحديد جميع الإشعارات كمقروءة',
        'budget_alert' => 'تنبيه الميزانية!',
        'high_daily_spending' => 'مصروفات اليوم أعلى من متوسطك. فكر في مراجعتها.',
        'add_new_expense' => 'إضافة مصروف جديد',
        'set_your_budget_title' => 'حدد ميزانيتك',
        'delete_account_title' => 'حذف الحساب',
        'confirm_logout' => 'تأكيد تسجيل الخروج',
        'are_you_sure_logout' => 'هل أنت متأكد من رغبتك في تسجيل الخروج؟',
        'select_category' => 'اختر الفئة',
        'receipt_optional' => 'الإيصال (اختياري)',
        'cancel' => 'إلغاء',
        'save' => 'حفظ',
        'free_trial' => 'أنت في تجربة مجانية لمدة 30 يومًا',
        'days_remaining' => 'الأيام المتبقية',
        'upgrade_now' => 'ترقية الآن',
        'plan' => 'الخطة',
        'trial' => 'تجربة',
        'general_settings' => 'الإعدادات العامة',
        'currency' => 'العملة',
        'date_format' => 'تنسيق التاريخ',
        'timezone' => 'المنطقة الزمنية',
        'email_notifications' => 'إشعارات البريد الإلكتروني',
        'sms_notifications' => 'إشعارات الرسائل القصيرة',
        'save_settings' => 'حفظ الإعدادات',
        'payment_methods' => 'طرق الدفع',
        'add_payment_method' => 'إضافة طريقة دفع',
        'method_type' => 'نوع الطريقة',
        'account_number' => 'رقم الحساب',
        'account_name' => 'اسم الحساب',
        'set_as_default' => 'تعيين كطريقة دفع افتراضية',
        'your_payment_methods' => 'طرق الدفع الخاصة بك',
        'no_payment_methods' => 'لم تتم إضافة طرق دفع بعد',
        'compliance_rules' => 'قواعد الامتثال',
        'no_compliance_rules' => 'لا توجد قواعد امتثال بعد',
        'help_support_title' => 'المساعدة والدعم',
        'find_answers' => 'ابحث عن إجابات للأسئلة الشائعة واحصل على المساعدة',
        'frequently_asked_questions' => 'الأسئلة الشائعة',
        'contact_support' => 'اتصل بالدعم',
        'quick_actions' => 'إجراءات سريعة',
        'submit_complaint' => 'تقديم شكوى',
        'create_support_ticket' => 'إنشاء تذكرة دعم',
        'send_message_admin' => 'إرسال رسالة إلى المشرف',
        'contact_information' => 'معلومات الاتصال',
        'video_tutorials' => 'دروس فيديو',
        'no_notifications' => 'لا توجد إشعارات بعد',
        'transactions' => 'المعاملات',
        'above_average' => 'فوق المتوسط',
        'below_average' => 'أقل من المتوسط',
        'try_to_save' => 'حاول ادخار ما لا يقل عن 10% من دخلك',
        'good_job_saving' => 'عمل جيد! أنت توفر',
        'excellent_saving' => 'ممتاز! أنت توفر',
        'most_spending_essentials' => 'معظم مصروفاتك أساسية. أنت تدير الاحتياجات بشكل جيد!',
        'reduce_discretionary' => 'فكر في إمكانية تقليل المصروفات الاختيارية لتوفير المزيد.',
        'good_balance' => 'توازن جيد بين المصروفات الأساسية والاختيارية.',
        'spend_most_on' => 'تنفق أكثر في',
        'try_to_be_mindful' => 'حاول أن تكون واعيًا في ذلك اليوم!',
        'add_expenses_patterns' => 'أضف مصروفات لرؤية أنماط الإنفاق اليومية!',
        'add_some_expenses' => 'أضف بعض المصروفات لرؤية الرؤى!',
        'transaction_history' => 'سجل المعاملات',
        'view_all_transactions' => 'عرض جميع معاملات MPESA والبنك الخاصة بك',
        'reference' => 'المرجع',
        'status' => 'الحالة',
        'synced' => 'متزامن',
        'pending' => 'قيد الانتظار',
        'spending_insights' => 'رؤى الإنفاق',
        'deep_dive_patterns' => 'تعمق في أنماطك المالية والتوصيات المدعومة بالذكاء الاصطناعي',
        'ai_financial_advisor' => 'مستشار مالي بالذكاء الاصطناعي',
        'daily_average' => 'المتوسط اليومي',
        'monthly_average' => 'المتوسط الشهري',
        'highest_expense' => 'أعلى مصروف',
        'transaction_count' => 'عدد المعاملات',
        'spending_patterns' => 'أنماط الإنفاق',
        'essential_vs_discretionary_breakdown' => 'تفصيل الأساسي مقابل الاختياري',
        'expense_history' => 'سجل المصروفات',
        'view_manage_expenses' => 'عرض وإدارة جميع مصروفاتك',
        'all_expenses' => 'جميع المصروفات',
        'financial_reports' => 'التقارير المالية',
        'generate_download_reports' => 'إنشاء وتنزيل تقارير مفصلة للحصول على رؤى أفضل',
        'report_generator' => 'منشئ التقارير',
        'quick_reports' => 'تقارير سريعة',
        'custom_date_range' => 'نطاق تاريخ مخصص',
        'start_date' => 'تاريخ البدء',
        'end_date' => 'تاريخ الانتهاء',
        'current_period_stats' => 'إحصائيات الفترة الحالية',
        'contact_admin' => 'اتصل بالمشرف',
        'send_message_admin_desc' => 'أرسل رسالة إلى المشرف للحصول على الدعم أو الاستفسارات',
        'subject' => 'الموضوع',
        'message' => 'الرسالة',
        'send_message' => 'إرسال الرسالة',
        'upgrade_plan' => 'ترقية خطتك',
        'upgrade_desc' => 'احصل على إمكانية الوصول إلى الميزات المتميزة والتقارير غير المحدودة والدعم ذي الأولوية',
        'view_plans' => 'عرض الخطط',
        'category_distribution' => 'توزيع الفئات',
        'monthly_comparison' => 'المقارنة الشهرية',
        'expense_categories' => 'فئات المصروفات',
        'manage_categories' => 'إدارة فئات المصروفات الخاصة بك',
        'total_spent' => 'إجمالي المنفق',
        'percentage' => 'النسبة المئوية'
    ],
    
    // Somali
    'som' => [
        'dashboard' => 'Dashboard',
        'expenses' => 'Kharashaadka',
        'transactions' => 'Macamalaadka',
        'budget_planner' => 'Qorsheeye Miisaaniyadeed',
        'insights' => 'Fahamka',
        'reports' => 'Warbixinnada',
        'categories' => 'Qaybaha',
        'compliance' => 'U hoggaansanaanta',
        'complaints' => 'Cabashooyinka',
        'admin_feedback' => 'Jawaabaha Maamulka',
        'support_tickets' => 'Tigidhada Taageerada',
        'help_support' => 'Caawimaad & Taageero',
        'settings' => 'Dejinta',
        'delete_account' => 'Tirtir Akoonka',
        'logout' => 'Ka bixi',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Ogeysiisyada',
        'mark_all_read' => 'Dhammaan ka dhig kuwo la akhriyay',
        'profile' => 'Xogta',
        'profile_settings' => 'Dejinta Xogta',
        'mpesa_settings' => 'Dejinta M-PESA',
        'language' => 'Luqadda',
        'welcome_back' => 'Soo dhawoow',
        'financial_overview' => 'Waa tan dulmarkaaga maaliyadeed ee maanta',
        'monthly_income' => 'Dakhliga Bishaha',
        'add_income' => 'Ku dar Dakhli',
        'total_expenses' => 'Wadarta Kharashaadka',
        'lifetime_total' => 'Wadarta Nolosha oo dhan',
        'monthly_total' => 'Wadarta Bishaha',
        'this_month' => 'Bishaan',
        'todays_spend' => 'Kharashaadka Maanta',
        'average_expense' => 'Celceliska Kharashaadka',
        'per_transaction' => 'Macamal kasta',
        'budget_health' => 'Caafimaadka Miisaaniyadda',
        'edit_budget' => 'Wax ka beddel Miisaaniyadda',
        'monthly_budget' => 'Miisaaniyadda Bishaha',
        'spent_so_far' => 'Inta la kharash gareeyay ilaa hadda',
        'remaining' => 'Inta ka hadhay',
        'savings_rate' => 'Heerka Kaydka',
        'set_your_budget' => 'Deji Miisaaniyaddaada Bishaha',
        'create_budget' => 'Abuur Miisaaniyad',
        'no_budget_message' => 'Weli ma aadan dejin miisaaniyad bishaneed. Guji badhanka kore si aad u bilowdo!',
        'add_expense' => 'Ku dar Kharash',
        'sync_mpesa' => 'Isku xidh MPESA',
        'sync_bank' => 'Isku xidh Bangiga',
        'export_pdf' => 'Soo saar PDF',
        'export_csv' => 'Soo saar CSV',
        'spending_trend' => 'Isbeddelka Kharashaadka 30-maalmood',
        'spending_by_category' => 'Kharashaadka Qayb ahaan',
        'no_data_available' => 'Ma jiro xog la heli karo 30-kii maalmood ee la soo dhaafay',
        'no_categories_yet' => 'Weli ma jiraan qaybo leh kharashaad',
        'ai_insights' => 'Fahamka Maaliyadeed ee AI ku shaqeeya',
        'refresh' => 'Cusbooneysii',
        'no_insights_yet' => 'Weli ma jiraan fahamyo',
        'add_first_expense' => 'Ku dar Kharashkaaga Koowaad',
        'add_more_expenses' => 'Ku dar kharashaad dheeri ah si aad u hesho fahamyo maaliyadeed oo gaar ah iyo talooyin AI ku shaqeeya.',
        'essential_vs_discretionary' => 'Muhiim vs Ikhtiyaari',
        'essential' => 'Muhiim',
        'discretionary' => 'Ikhtiyaari',
        'spending_by_day' => 'Kharashaadka Maalinta Toddobaadka',
        'top_categories' => 'Qaybaha ugu sarreeya',
        'no_expenses_yet' => 'Weli ma jiraan kharashaad',
        'recent_transactions' => 'Macamalaadka dhowaan',
        'search_expenses' => 'Raadi kharashaad...',
        'date' => 'Taariikhda',
        'category' => 'Qaybta',
        'description' => 'Sharaxaad',
        'amount' => 'Qaddarka',
        'source' => 'Isha',
        'actions' => 'Tallaabooyinka',
        'no_expenses_message' => 'Weli ma jiraan kharashaad. Guji "Ku dar Kharash" si aad u bilowdo!',
        'expense_added' => 'Kharashka si guul leh ayaa loo daray',
        'expense_deleted' => 'Kharashka waa la tirtiray',
        'budget_updated' => 'Miisaaniyadda si guul leh ayaa loo cusbooneysiiyay',
        'settings_updated' => 'Dejinta si guul leh ayaa loo cusbooneysiiyay',
        'mpesa_settings_updated' => 'Dejinta M-PESA waa la cusbooneysiiyay',
        'message_sent' => 'Farriinta si guul leh ayaa loo diray maamulka',
        'report_generated' => 'Warbixinta si guul leh ayaa loo sameeyay',
        'all_notifications_read' => 'Dhammaan ogeysiisyada waxaa laga dhigay kuwo la akhriyay',
        'budget_alert' => 'Digniin Miisaaniyad!',
        'high_daily_spending' => 'Kharashka maanta wuu ka sarreeyaa celceliskaaga. Tixgeli inaad dib u eegto.',
        'add_new_expense' => 'Ku dar Kharash Cusub',
        'set_your_budget_title' => 'Deji Miisaaniyaddaada',
        'delete_account_title' => 'Tirtir Akoonka',
        'confirm_logout' => 'Xaqiiji Ka bixista',
        'are_you_sure_logout' => 'Ma hubtaa inaad rabto inaad ka baxdo?',
        'select_category' => 'Dooro Qaybta',
        'receipt_optional' => 'Rasiid (Ikhtiyaari)',
        'cancel' => 'Ka jooji',
        'save' => 'Kaydi',
        'free_trial' => 'Waxaad ku jirtaa Tijaabo Bilaash ah oo 30 Maalmood ah',
        'days_remaining' => 'maalmaha ka hadhay',
        'upgrade_now' => 'Cusbooneysii Hada',
        'plan' => 'Qorshaha',
        'trial' => 'Tijaabo',
        'general_settings' => 'Dejinta Guud',
        'currency' => 'Lacagta',
        'date_format' => 'Qaabka Taariikhda',
        'timezone' => 'Aagga Waqtiga',
        'email_notifications' => 'Ogeysiisyada Imaylka',
        'sms_notifications' => 'Ogeysiisyada SMS-ka',
        'save_settings' => 'Kaydi Dejinta',
        'payment_methods' => 'Hababka Bixinta',
        'add_payment_method' => 'Ku dar Habka Bixinta',
        'method_type' => 'Nooca Habka',
        'account_number' => 'Nambarka Akoonka',
        'account_name' => 'Magaca Akoonka',
        'set_as_default' => 'U dhig habka bixinta ee caadiga ah',
        'your_payment_methods' => 'Hababkaaga Bixinta',
        'no_payment_methods' => 'Weli lama darin hababka bixinta',
        'compliance_rules' => 'Xeerarka U hoggaansanaanta',
        'no_compliance_rules' => 'Weli ma jiraan Xeerar U hoggaansanaanta',
        'help_support_title' => 'Caawimaad & Taageero',
        'find_answers' => 'Ka hel jawaabaha su\'aalaha caadiga ah iyo caawimaad',
        'frequently_asked_questions' => 'Su\'aalaha Badanaa La Weydiiyo',
        'contact_support' => 'La xidhiidh Taageerada',
        'quick_actions' => 'Tallaabooyinka Dhaqsaha ah',
        'submit_complaint' => 'Soo gudbi Cabasho',
        'create_support_ticket' => 'Abuur Tigidh Taageero',
        'send_message_admin' => 'U dir farriin Maamulka',
        'contact_information' => 'Macluumaadka Xiriirka',
        'video_tutorials' => 'Casharro Fiidiyoow ah',
        'no_notifications' => 'Weli ma jiraan ogeysiisyo',
        'transactions' => 'macamalaad',
        'above_average' => 'Ka sarreeya celceliska',
        'below_average' => 'Ka hooseeya celceliska',
        'try_to_save' => 'Isku day inaad kaydiso ugu yaraan 10% dakhligaaga',
        'good_job_saving' => 'Shaqo wanaagsan! Waxaad kaydisaa',
        'excellent_saving' => 'Aad u wanaagsan! Waxaad kaydisaa',
        'most_spending_essentials' => 'Inta badan kharashaadkaagu waa kuwo muhiim ah. Waxaad si wanaagsan u maamushaa baahiyaha!',
        'reduce_discretionary' => 'Tixgeli haddii aad yareyn karto kharashaadka ikhtiyaariga ah si aad u badisid kaydka.',
        'good_balance' => 'Isku dheelitir wanaagsan oo u dhexeeya kharashaadka muhiimka ah iyo kuwa ikhtiyaariga ah.',
        'spend_most_on' => 'Waxaad inta badan ku kharash gareysaa',
        'try_to_be_mindful' => 'Isku day inaad feejignaato maalintaas!',
        'add_expenses_patterns' => 'Ku dar kharashaad si aad u aragto qaababka kharashaadka maalinlaha ah!',
        'add_some_expenses' => 'Ku dar xoogaa kharashaad ah si aad u aragto fahamyo!',
        'transaction_history' => 'Taariikhda Macamalaadka',
        'view_all_transactions' => 'Daawo dhammaan macamalaadkaaga MPESA iyo Bangiga',
        'reference' => 'Tixraac',
        'status' => 'Heerka',
        'synced' => 'La isku xidhay',
        'pending' => 'Sugaya',
        'spending_insights' => 'Fahamka Kharashaadka',
        'deep_dive_patterns' => 'Si qoto dheer u gal qaababkaaga maaliyadeed iyo talooyinka AI ku shaqeeya',
        'ai_financial_advisor' => 'Lataliye Maaliyadeed oo AI ah',
        'daily_average' => 'Celceliska Maalinlaha ah',
        'monthly_average' => 'Celceliska Bishaha',
        'highest_expense' => 'Kharashka ugu sarreeya',
        'transaction_count' => 'Tirada Macamalaadka',
        'spending_patterns' => 'Qaababka Kharashaadka',
        'essential_vs_discretionary_breakdown' => 'Kala qaybinta Muhiim vs Ikhtiyaari',
        'expense_history' => 'Taariikhda Kharashaadka',
        'view_manage_expenses' => 'Daawo oo maamul dhammaan kharashaadkaaga',
        'all_expenses' => 'Dhammaan Kharashaadka',
        'financial_reports' => 'Warbixinnada Maaliyadeed',
        'generate_download_reports' => 'Samee oo soo deji warbixino faahfaahsan si aad u hesho fahamyo ka wanaagsan',
        'report_generator' => 'Sameeyaha Warbixinnada',
        'quick_reports' => 'Warbixinnada Dhaqsaha ah',
        'custom_date_range' => 'Xaddiga Taariikhda Gaarka ah',
        'start_date' => 'Taariikhda Bilowga',
        'end_date' => 'Taariikhda Dhammaadka',
        'current_period_stats' => 'Tirakoobka Xilliga Hada',
        'contact_admin' => 'La xidhiidh Maamulka',
        'send_message_admin_desc' => 'U dir farriin maamulka taageero ama weydiin',
        'subject' => 'Mawduuca',
        'message' => 'Farriinta',
        'send_message' => 'Dir Farriin',
        'upgrade_plan' => 'Cusbooneysii Qorshahaaga',
        'upgrade_desc' => 'Hel helitaanka astaamaha sare, warbixinnada aan xadidnayn, iyo taageerada mudnaanta leh',
        'view_plans' => 'Daawo Qorshooyinka',
        'category_distribution' => 'Qaybinta Qaybaha',
        'monthly_comparison' => 'Isbarbardhigga Bishaha',
        'expense_categories' => 'Qaybaha Kharashaadka',
        'manage_categories' => 'Maamul qaybahaaga kharashaadka',
        'total_spent' => 'Wadarta la kharash gareeyay',
        'percentage' => 'Boqolkiiba'
    ],
    
        // Luganda
    'lg' => [
        'dashboard' => 'Akakiiko',
        'expenses' => 'Eby’okukozesa',
        'transactions' => 'Eby’okugula',
        'budget_planner' => 'Eky’okuteesa ensimbi',
        'insights' => 'Okutegeera',
        'reports' => 'Ebiwandiiko',
        'categories' => 'Ebika',
        'compliance' => 'Okugoberera amateeka',
        'complaints' => 'Okwejjereza',
        'admin_feedback' => 'Eby’okuddamu ebya Admin',
        'support_tickets' => 'Tikiti z’okuyamba',
        'help_support' => 'Okuyamba n’okuyamba',
        'settings' => 'Enteekateeka',
        'delete_account' => 'Okusangula akaawunti',
        'logout' => 'Okuvaayo',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Eby’okumanya',
        'mark_all_read' => 'Okulaga nga byonna bisomeddwa',
        'profile' => 'Ebikwata ku ggwanga',
        'profile_settings' => 'Enteekateeka y’ebikwata ku ggwanga',
        'mpesa_settings' => 'Enteekateeka ya M-PESA',
        'language' => 'Olulimi',
        'welcome_back' => 'Tukusanyukidde',
        'financial_overview' => 'Guno gwe mulimu gwo gw’ensimbi olwa leero',
        'monthly_income' => 'Eby’okuyingira mu mwezi',
        'add_income' => 'Okugatta eby’okuyingira',
        'total_expenses' => 'Eby’okukozesa byonna',
        'lifetime_total' => 'Ebyonna mu bulamu',
        'monthly_total' => 'Ebyonna mu mwezi',
        'this_month' => 'Mu mwezi guno',
        'todays_spend' => 'Eby’okukozesa olwa leero',
        'average_expense' => 'Eby’okukozesa ebikujjako',
        'per_transaction' => 'Ku lugula',
        'budget_health' => 'Ensimbi ezisigadde',
        'edit_budget' => 'Okukyusa ensimbi',
        'monthly_budget' => 'Eby’okukozesa mu mwezi',
        'spent_so_far' => 'Ebyakozesebwa okutuusa kaakati',
        'remaining' => 'Ebyasigadde',
        'savings_rate' => 'Eby’okutereka',
        'set_your_budget' => 'Teekawo ensimbi zo ez’okukozesa mu mwezi',
        'create_budget' => 'Okutandika ensimbi',
        'no_budget_message' => 'Tonateekawo nsimb<\/span>i za mwezi. Kuba ku bbawo waggulu okutandika!',
        'add_expense' => 'Okugatta eby’okukozesa',
        'sync_mpesa' => 'Okukwataganya MPESA',
        'sync_bank' => 'Okukwataganya banka',
        'export_pdf' => 'Okufulumya PDF',
        'export_csv' => 'Okufulumya CSV',
        'spending_trend' => 'Embeera y’eby’okukozesa mu nnaku 30',
        'spending_by_category' => 'Eby’okukozesa okusinziira ku bika',
        'no_data_available' => 'Tewali data eriyo ku nnaku 30 ezisoose',
        'no_categories_yet' => 'Tewali bika birina byakozesebwa',
        'ai_insights' => 'Okutegeera okukolebwa AI',
        'refresh' => 'Okuddamu okutereeza',
        'no_insights_yet' => 'Tewali kutegeera',
        'add_first_expense' => 'Gatta eby’okukozesa byo ebisooka',
        'add_more_expenses' => 'Gatta eby’okukozesa ebirala okufuna okutegeera okukolebwa AI.',
        'essential_vs_discretionary' => 'Ebyetaagisa vs Ebitassa',
        'essential' => 'Ebyetaagisa',
        'discretionary' => 'Ebitassa',
        'spending_by_day' => 'Eby’okukozesa okusinziira ku lunaku lw’ebyobuvunaanyizibwa',
        'top_categories' => 'Ebika ebisinga',
        'no_expenses_yet' => 'Tewali byakozesebwa',
        'recent_transactions' => 'Eby’okugula ebya kumpi',
        'search_expenses' => 'Noonya eby’okukozesa...',
        'date' => 'Ennaku',
        'category' => 'Erika',
        'description' => 'Okunnyonnyola',
        'amount' => 'Omuwendo',
        'source' => 'Ezaava',
        'actions' => 'Eby’okukola',
        'no_expenses_message' => 'Tewali byakozesebwa. Kuba ku "Gatta eby’okukozesa" okutandika!',
        'expense_added' => 'Eby’okukozesa byagattiddwa bulungi',
        'expense_deleted' => 'Eby’okukozesa byasangulwa',
        'budget_updated' => 'Ensimbi za mwezi zaddukidde',
        'settings_updated' => 'Enteekateeka zaddukidde',
        'mpesa_settings_updated' => 'Enteekateeka ya M-PESA zaddukidde',
        'message_sent' => 'Obubaka bwatumiddwa eri admin',
        'report_generated' => 'Ebiwandiiko byatondebwa',
        'all_notifications_read' => 'Eby’okumanya byonna byalagiddwa nga bisomeddwa',
        'budget_alert' => 'Okulabula kwa nsimb<\/span>i!',
        'high_daily_spending' => 'Eby’okukozesa olwa leero bisinga ebikujjako. Lowooza okubiraba.',
        'add_new_expense' => 'Gatta eby’okukozesa ebigya',
        'set_your_budget_title' => 'Teekawo ensimbi zo',
        'delete_account_title' => 'Sangula akaawunti',
        'confirm_logout' => 'Kakasa okuvaayo',
        'are_you_sure_logout' => 'Okakasa nti oyagala kuvaayo?',
        'select_category' => 'Londa erika',
        'receipt_optional' => 'Erizeeti (Okusobola)',
        'cancel' => 'Lekayo',
        'save' => 'Tereka',
        'free_trial' => 'Oli mu kugezesa kwa nnaku 30 okusasula',
        'days_remaining' => 'ennaku ezisigadde',
        'upgrade_now' => 'Funa enkizo kati',
        'plan' => 'Enteekateeka',
        'trial' => 'Okwegesa',
        'general_settings' => 'Enteekateeka ya bulijjo',
        'currency' => 'Sente',
        'date_format' => 'Enkola y’ennaku',
        'timezone' => 'Ekiseera',
        'email_notifications' => 'Eby’okumanya mu imeyiri',
        'sms_notifications' => 'Eby’okumanya mu SMS',
        'save_settings' => 'Tereka enteekateeka',
        'payment_methods' => 'Enkola z’okusasula',
        'add_payment_method' => 'Gatta enkola y’okusasula',
        'method_type' => 'Enkola y’okusasula',
        'account_number' => 'Namba ya akaawunti',
        'account_name' => 'Erinya ly’akaawunti',
        'set_as_default' => 'Teekawo nga enkola y’okusasula esooka',
        'your_payment_methods' => 'Enkola zo z’okusasula',
        'no_payment_methods' => 'Tewali nkola z’okusasula zegattiddwa',
        'compliance_rules' => 'Amateeka g’okugoberera',
        'no_compliance_rules' => 'Tewali mateeka g’okugoberera',
        'help_support_title' => 'Okuyamba n’okuyamba',
        'find_answers' => 'Noonya eby’okuddamu ku bibuuzo ebikulu n’okufuna obuyambi',
        'frequently_asked_questions' => 'Ebibuuzo ebikulu',
        'contact_support' => 'Tukyateko',
        'quick_actions' => 'Eby’okukola ebyangu',
        'submit_complaint' => 'Wereza okwejjereza',
        'create_support_ticket' => 'Tandika tikiti y’okuyamba',
        'send_message_admin' => 'Wereza obubaka eri admin',
        'contact_information' => 'Amawulire g’okukwataganya',
        'video_tutorials' => 'Okutendeka mu vidiyo',
        'no_notifications' => 'Tewali by’okumanya',
        'transactions' => 'eby’okugula',
        'above_average' => 'Okusinga ebikujjako',
        'below_average' => 'Okuba wansi wa ebikujjako',
        'try_to_save' => 'Kola nga otera okutereka 10% ku by’oyingiza',
        'good_job_saving' => 'Emirimu emirungi! Otera okutereka',
        'excellent_saving' => 'Kirungi nnyo! Otera okutereka',
        'most_spending_essentials' => 'Eby’okukozesa byo bisinga ku byetaagisa. Obadde okola bulungi!',
        'reduce_discretionary' => 'Lowooza oba osobola okukendeeza ku by’okukozesa ebitassa okutereka ebisinga.',
        'good_balance' => 'Okugabanya bulungi wakati wa byetaagisa n’ebitassa.',
        'spend_most_on' => 'Okukozesa ebisinga ku',
        'try_to_be_mindful' => 'Gezaako okulabirawo ku lunaku olwo!',
        'add_expenses_patterns' => 'Gatta eby’okukozesa okulaba enkola ya buli lunaku!',
        'add_some_expenses' => 'Gatta eby’okukozesa okulaba okutegeera!',
        'transaction_history' => 'Ebyafaayo by’eby’okugula',
        'view_all_transactions' => 'Laba eby’okugula byo byonna ebya MPESA n’e banka',
        'reference' => 'Okujjukiza',
        'status' => 'Embeera',
        'synced' => 'Kwataganyiddwa',
        'pending' => 'Kiri mu kusubwa',
        'spending_insights' => 'Okutegeera eby’okukozesa',
        'deep_dive_patterns' => 'Wunziira mu nkola zo z’ensimbi n’ebirowoozo bya AI',
        'ai_financial_advisor' => 'Omumyuka w’ensimbi wa AI',
        'daily_average' => 'Ebiruubirirwa ku lunaku',
        'monthly_average' => 'Ebiruubirirwa ku mwezi',
        'highest_expense' => 'Eby’okukozesa ebisinga',
        'transaction_count' => 'Omugatte gw’eby’okugula',
        'spending_patterns' => 'Enkola z’eby’okukozesa',
        'essential_vs_discretionary_breakdown' => 'Okugabanya byetaagisa n’ebitassa',
        'expense_history' => 'Ebyafaayo by’eby’okukozesa',
        'view_manage_expenses' => 'Laba era yambale eby’okukozesa byo byonna',
        'all_expenses' => 'Eby’okukozesa byonna',
        'financial_reports' => 'Ebiwandiiko by’ensimbi',
        'generate_download_reports' => 'Tondeka era wanule ebiwandiiko ebikulu okufuna okutegeera okusinga',
        'report_generator' => 'Ekitondeka ebiwandiiko',
        'quick_reports' => 'Ebiwandiiko ebyangu',
                'custom_date_range' => 'Okwesigam<\/span>a ku nnaku zo',
        'start_date' => 'Olunaku olutandika',
        'end_date' => 'Olunaku olukomekkereza',
        'current_period_stats' => 'Ebyafaayo by\'ekiseera kino',
        'contact_admin' => 'Kwataganya n\'admin',
        'send_message_admin_desc' => 'Wereza obubaka eri admin okufuna obuyambi oba okubuuza',
        'subject' => 'Omutwe',
        'message' => 'Obubaka',
        'send_message' => 'Wereza obubaka',
        'upgrade_plan' => 'Kuzzaawo enteekateeka yo',
        'upgrade_desc' => 'Funa omukisa ku bintu ebikulu, ebiwandiiko ebitakoma, n\'obuyambi obw\'okusooka',
        'view_plans' => 'Laba enteekateeka',
        'category_distribution' => 'Okugabanya ebika',
        'monthly_comparison' => 'Okugeraageranya mu mwezi',
        'expense_categories' => 'Ebika by\'eby\'okukozesa',
        'manage_categories' => 'Yambala ebika byo by\'eby\'okukozesa',
        'total_spent' => 'Ebyakozesebwa byonna',
        'percentage' => 'Ebitundu'
    ],
    
    // Runyankore
    'nyn' => [
        'dashboard' => 'Akakiiko',
        'expenses' => 'Eby\'okugyendesa',
        'transactions' => 'Eby\'okugura',
        'budget_planner' => 'Eky\'okuteeraho ensimbi',
        'insights' => 'Okutegeera',
        'reports' => 'Ebiwandiiko',
        'categories' => 'Ebika',
        'compliance' => 'Okugyendera amateeka',
        'complaints' => 'Okwejjereza',
        'admin_feedback' => 'Eby\'okugaruka eby\'Admin',
        'support_tickets' => 'Tikiti z\'okuyamba',
        'help_support' => 'Okuhabwa n\'okuyamba',
        'settings' => 'Enteekateeka',
        'delete_account' => 'Kusya omwanya',
        'logout' => 'Kuvaayo',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Eby\'okumanya',
        'mark_all_read' => 'Kora byona nk\'ebisomwe',
        'profile' => 'Ebikwata ku nju',
        'profile_settings' => 'Enteekateeka y\'ebikwata ku nju',
        'mpesa_settings' => 'Enteekateeka ya M-PESA',
        'language' => 'Orurimi',
        'welcome_back' => 'Tukushemererwa',
        'financial_overview' => 'Eki ni kye kiragaso kyawe ekya ensimbi eky\'erizooba',
        'monthly_income' => 'Eby\'oyingiza omwezi',
        'add_income' => 'Kugatta eby\'oyingiza',
        'total_expenses' => 'Eby\'okugyendesa byona',
        'lifetime_total' => 'Ebyona omu magara',
        'monthly_total' => 'Ebyona omwezi',
        'this_month' => 'Omwezi ogu',
        'todays_spend' => 'Eby\'okugyendesa erizooba',
        'average_expense' => 'Eby\'okugyendesa ebirukukora',
        'per_transaction' => 'Kuri kugura',
        'budget_health' => 'Ensimbi ezisigaire',
        'edit_budget' => 'Kuhindura ensimbi',
        'monthly_budget' => 'Eby\'okugyendesa omwezi',
        'spent_so_far' => 'Ebyakozesibwa okuhika hati',
        'remaining' => 'Ebyasigaire',
        'savings_rate' => 'Eby\'okutereka',
        'set_your_budget' => 'Teeraho ensimbi zawe z\'okugyendesa omwezi',
        'create_budget' => 'Kutandika ensimbi',
        'no_budget_message' => 'Tinaateeraho ensimbi z\'omwezi. Kuba ahakabuto okutandika!',
        'add_expense' => 'Kugatta eby\'okugyendesa',
        'sync_mpesa' => 'Kuhikiza MPESA',
        'sync_bank' => 'Kuhikiza banki',
        'export_pdf' => 'Kufulumya PDF',
        'export_csv' => 'Kufulumya CSV',
        'spending_trend' => 'Enkora y\'eby\'okugyendesa omu naku 30',
        'spending_by_category' => 'Eby\'okugyendesa okuruga ahakika',
        'no_data_available' => 'Tihari data y\'okukoresa omu naku 30 ezishize',
        'no_categories_yet' => 'Tihari bika birukukoresebwa',
        'ai_insights' => 'Okutegeera okukolebwa AI',
        'refresh' => 'Kugaruramu',
        'no_insights_yet' => 'Tihari kutegeera',
        'add_first_expense' => 'Kugatta eby\'okugyendesa byawe eby\'okubanza',
        'add_more_expenses' => 'Gatta eby\'okugyendesa ebindi okufuna okutegeera okukolebwa AI.',
        'essential_vs_discretionary' => 'Ebyetaagisa vs Ebitarikwetaagisa',
        'essential' => 'Ebyetaagisa',
        'discretionary' => 'Ebitarikwetaagisa',
        'spending_by_day' => 'Eby\'okugyendesa okuruga ahaizooba ry\'wiiki',
        'top_categories' => 'Ebika ebikuru',
        'no_expenses_yet' => 'Tihari byakozesibwa',
        'recent_transactions' => 'Eby\'okugura eby\'akahise',
        'search_expenses' => 'Shaka eby\'okugyendesa...',
        'date' => 'Eizooba',
        'category' => 'Ekika',
        'description' => 'Okunnyonnyora',
        'amount' => 'Omugatte',
        'source' => 'Rugaahi',
        'actions' => 'Eby\'okukora',
        'no_expenses_message' => 'Tihari byakozesibwa. Kuba ahakabuto "Gatta eby\'okugyendesa" okutandika!',
        'expense_added' => 'Eby\'okugyendesa byagattirwe',
        'expense_deleted' => 'Eby\'okugyendesa byakusiibwe',
        'budget_updated' => 'Ensimbi zawe zahindukire',
        'settings_updated' => 'Enteekateeka zahindukire',
        'mpesa_settings_updated' => 'Enteekateeka ya M-PESA zahindukire',
        'message_sent' => 'Obubaka bwatumwe eri admin',
        'report_generated' => 'Ebiwandiiko byakorebwe',
        'all_notifications_read' => 'Eby\'okumanya byona byakorebwe nk\'ebisomwe',
        'budget_alert' => 'Okuraba kwa nsimb<\/span>i!',
        'high_daily_spending' => 'Eby\'okugyendesa erizooba nisinga ebirukukora. Lowooza okubiraba.',
        'add_new_expense' => 'Gatta eby\'okugyendesa ebigy\'',
        'set_your_budget_title' => 'Teeraho ensimbi zawe',
        'delete_account_title' => 'Kusya omwanya',
        'confirm_logout' => 'Kakasa kuvaayo',
        'are_you_sure_logout' => 'Okakasa n\'oyenda kuvaayo?',
        'select_category' => 'Torana ekika',
        'receipt_optional' => 'Erizeeti (Kikugumiza)',
        'cancel' => 'Leka',
        'save' => 'Tereka',
        'free_trial' => 'Orikukora okwegesa kwa naku 30',
        'days_remaining' => 'naku ezisigaire',
        'upgrade_now' => 'Kuzamu hati',
        'plan' => 'Enteekateeka',
        'trial' => 'Okwegesa',
        'general_settings' => 'Enteekateeka ya buriijo',
        'currency' => 'Ensimbi',
        'date_format' => 'Enkora y\'eizooba',
        'timezone' => 'Ekiseera',
        'email_notifications' => 'Eby\'okumanya omu email',
        'sms_notifications' => 'Eby\'okumanya omu SMS',
        'save_settings' => 'Tereka enteekateeka',
        'payment_methods' => 'Enkora z\'okuriha',
        'add_payment_method' => 'Gatta enkora y\'okuriha',
        'method_type' => 'Enkora y\'okuriha',
        'account_number' => 'Namba ya akawunti',
        'account_name' => 'Eiziina ry\'akawunti',
        'set_as_default' => 'Teeraho nk\'enkora y\'okuriha erikubanza',
        'your_payment_methods' => 'Enkora zawe z\'okuriha',
        'no_payment_methods' => 'Tihari nkora z\'okuriha ezirikugattirwe',
        'compliance_rules' => 'Amateeka g\'okugyendera',
        'no_compliance_rules' => 'Tihari mateeka g\'okugyendera',
        'help_support_title' => 'Okuhabwa n\'okuyamba',
        'find_answers' => 'Shaka eby\'okugarukamu ku bibuuzo n\'okuhabwa',
        'frequently_asked_questions' => 'Ebibuuzo ebikuru',
        'contact_support' => 'Tukwataganye',
        'quick_actions' => 'Eby\'okukora eby\'embwangu',
        'submit_complaint' => 'Wereka okwejjereza',
        'create_support_ticket' => 'Tandika tikiti y\'okuyamba',
        'send_message_admin' => 'Wereka obubaka eri admin',
        'contact_information' => 'Amakuru g\'okukwataganya',
        'video_tutorials' => 'Okwegesa omu vidiyo',
        'no_notifications' => 'Tihari by\'okumanya',
        'transactions' => 'eby\'okugura',
        'above_average' => 'Okukira ebirukukora',
        'below_average' => 'Okuba ahansi y\'ebirukukora',
        'try_to_save' => 'Gezaaho kutereka 10% by\'oyingiza',
        'good_job_saving' => 'Omurimo murungi! Otarikutereka',
        'excellent_saving' => 'Kikuru! Otarikutereka',
        'most_spending_essentials' => 'Eby\'okugyendesa byawe nibisinga ku byetaagisa. Orikukora bulungi!',
        'reduce_discretionary' => 'Lowooza oba nosobora kukendeeza eby\'okugyendesa ebitarikwetaagisa kutereka ebindi.',
        'good_balance' => 'Okugabana kuri kurungi wakati w\'ebyetaagisa n\'ebitarikwetaagisa.',
        'spend_most_on' => 'Okukoresa ebisinga aha',
        'try_to_be_mindful' => 'Gezaaho kugira amagezi ahaizooba eri!',
        'add_expenses_patterns' => 'Gatta eby\'okugyendesa kureba enkora ya buriizooba!',
        'add_some_expenses' => 'Gatta eby\'okugyendesa kureba okutegeera!',
        'transaction_history' => 'Ebyafaayo by\'eby\'okugura',
        'view_all_transactions' => 'Reba eby\'okugura byawe byona ebya MPESA n\'e banki',
        'reference' => 'Okujukiza',
        'status' => 'Embeera',
        'synced' => 'Kahikizibwe',
        'pending' => 'Kirindirire',
        'spending_insights' => 'Okutegeera eby\'okugyendesa',
        'deep_dive_patterns' => 'Kuzamu omu nkora zawe z\'ensimbi n\'ebirowoozo bya AI',
        'ai_financial_advisor' => 'Omuhabuzi w\'ensimbi wa AI',
        'daily_average' => 'Ebirukukora ahaizooba',
        'monthly_average' => 'Ebirukukora omwezi',
        'highest_expense' => 'Eby\'okugyendesa ebikuru',
        'transaction_count' => 'Omugatte gw\'eby\'okugura',
        'spending_patterns' => 'Enkora z\'eby\'okugyendesa',
        'essential_vs_discretionary_breakdown' => 'Okugabana ebyetaagisa n\'ebitarikwetaagisa',
        'expense_history' => 'Ebyafaayo by\'eby\'okugyendesa',
        'view_manage_expenses' => 'Reba era yambale eby\'okugyendesa byawe byona',
        'all_expenses' => 'Eby\'okugyendesa byona',
        'financial_reports' => 'Ebiwandiiko by\'ensimbi',
        'generate_download_reports' => 'Kora era wanule ebiwandiiko ebikuru kureba okutegeera okukira',
        'report_generator' => 'Ekitondeka ebiwandiiko',
        'quick_reports' => 'Ebiwandiiko eby\'embwangu',
        'custom_date_range' => 'Okwesigam<\/span>a ku naku zawe',
        'start_date' => 'Eizooba ery\'okutandika',
        'end_date' => 'Eizooba ery\'okumara',
        'current_period_stats' => 'Ebyafaayo by\'ekiseera kino',
        'contact_admin' => 'Kwataganya n\'admin',
        'send_message_admin_desc' => 'Wereka obubaka eri admin kuhabwa oba okubuuza',
        'subject' => 'Omutwe',
        'message' => 'Obubaka',
        'send_message' => 'Wereka obubaka',
        'upgrade_plan' => 'Zamu enteekateeka yawe',
        'upgrade_desc' => 'Funa omukisa ku bintu ebikuru, ebiwandiiko ebitarikukoma, n\'okuhabwa okw\'embwangu',
        'view_plans' => 'Reba enteekateeka',
        'category_distribution' => 'Okugabana ebika',
        'monthly_comparison' => 'Okugeraganya omwezi',
        'expense_categories' => 'Ebika by\'eby\'okugyendesa',
        'manage_categories' => 'Yambala ebika byawe by\'eby\'okugyendesa',
        'total_spent' => 'Ebyakozesibwa byona',
        'percentage' => 'Ebitundu'
    ],



    'sw' => [
        // Navigation
        'dashboard' => 'Dashibodi',
        'expenses' => 'Matumizi',
        'transactions' => 'Miamala',
        'budget_planner' => 'Mpangaji wa Bajeti',
        'insights' => 'Uchambuzi',
        'reports' => 'Ripoti',
        'categories' => 'Kategoria',
        'compliance' => 'Ufuasi',
        'complaints' => 'Malalamiko',
        'admin_feedback' => 'Maoni ya Msimamizi',
        'support_tickets' => 'Tiketi za Msaada',
        'help_support' => 'Msaada',
        'settings' => 'Mipangilio',
        'delete_account' => 'Futa Akaunti',
        'logout' => 'Toka',
        // Header
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Arifa',
        'mark_all_read' => 'Weka zote kama zimesomwa',
        'profile' => 'Wasifu',
        'profile_settings' => 'Mipangilio ya Wasifu',
        'mpesa_settings' => 'Mipangilio ya M-PESA',
        'language' => 'Lugha',
        // Dashboard
        'welcome_back' => 'Karibu tena',
        'financial_overview' => 'Huu ni muhtasari wako wa kifedha wa leo',
        'monthly_income' => 'Mapato ya Mwezi',
        'add_income' => 'Ongeza Mapato',
        'total_expenses' => 'Jumla ya Matumizi',
        'lifetime_total' => 'Jumla ya maisha yote',
        'monthly_total' => 'Jumla ya Mwezi',
        'this_month' => 'Mwezi huu',
        'todays_spend' => 'Matumizi ya Leo',
        'average_expense' => 'Wastani wa Matumizi',
        'per_transaction' => 'Kwa kila muamala',
        'budget_health' => 'Afya ya Bajeti',
        'edit_budget' => 'Hariri Bajeti',
        'monthly_budget' => 'Bajeti ya Mwezi',
        'spent_so_far' => 'Yaliyotumika Hadi Sasa',
        'remaining' => 'Kilichobaki',
        'savings_rate' => 'Kiwango cha Akiba',
        'set_your_budget' => 'Weka Bajeti Yako ya Mwezi',
        'create_budget' => 'Unda Bajeti',
        'no_budget_message' => 'Hujaweka bajeti ya mwezi bado. Bonyeza kitufe hapo juu kuanza!',
        // Action Buttons
        'add_expense' => 'Ongeza Matumizi',
        'sync_mpesa' => 'Sawazisha MPESA',
        'sync_bank' => 'Sawazisha Benki',
        'export_pdf' => 'Toa PDF',
        'export_csv' => 'Toa CSV',
        // Charts
        'spending_trend' => 'Mwelekeo wa Matumizi ya Siku 30',
        'spending_by_category' => 'Matumizi kwa Kategoria',
        'no_data_available' => 'Hakuna data inayopatikana kwa siku 30 zilizopita',
        'no_categories_yet' => 'Hakuna kategoria zilizo na matumizi bado',
        // AI Insights
        'ai_insights' => 'Uchambuzi wa Kibenadamu',
        'refresh' => 'Onyesha upya',
        'no_insights_yet' => 'Hakuna Uchambuzi Bado',
        'add_first_expense' => 'Ongeza Matumizi Yako ya Kwanza',
        'add_more_expenses' => 'Ongeza matumizi zaidi kupokea uchambuzi wa kibinafsi na mapendekezo.',
        // Basic Insights
        'essential_vs_discretionary' => 'Muhimu dhidi ya Bila Lazima',
        'essential' => 'Muhimu',
        'discretionary' => 'Bila Lazima',
        'spending_by_day' => 'Matumizi kwa Siku ya Wiki',
        'top_categories' => 'Kategoria Bora',
        'no_expenses_yet' => 'Hakuna matumizi bado',
        // Tables
        'recent_transactions' => 'Miamala ya Hivi Karibuni',
        'search_expenses' => 'Tafuta matumizi...',
        'date' => 'Tarehe',
        'category' => 'Kategoria',
        'description' => 'Maelezo',
        'amount' => 'Kiasi',
        'source' => 'Chanzo',
        'actions' => 'Vitendo',
        'no_expenses_message' => 'Hakuna matumizi bado. Bonyeza "Ongeza Matumizi" kuanza!',
        // Messages
        'expense_added' => 'Matumizi yameongezwa kikamilifu',
        'expense_deleted' => 'Matumizi yamefutwa',
        'budget_updated' => 'Bajeti imesasishwa kikamilifu',
        'settings_updated' => 'Mipangilio imesasishwa kikamilifu',
        'mpesa_settings_updated' => 'Mipangilio ya M-PESA imesasishwa',
        'message_sent' => 'Ujumbe umetumwa kwa msimamizi kikamilifu',
        'report_generated' => 'Ripoti imetengenezwa kikamilifu',
        'all_notifications_read' => 'Arifa zote zimewekwa kama zimesomwa',
        // Alerts
        'budget_alert' => 'Tahadhari ya Bajeti!',
        'high_daily_spending' => 'Matumizi ya leo ni makubwa kuliko wastani wako. Fikiria kukagua.',
        // Modal Titles
        'add_new_expense' => 'Ongeza Matumizi Mapya',
        'set_your_budget_title' => 'Weka Bajeti Yako',
        'delete_account_title' => 'Futa Akaunti',
        'confirm_logout' => 'Thibitisha Kutoka',
        'are_you_sure_logout' => 'Je, una uhakika unataka kutoka?',
        // Form Labels
        'select_category' => 'Chagua Kategoria',
        'receipt_optional' => 'Risiti (Si Lazima)',
        'cancel' => 'Ghairi',
        'save' => 'Hifadhi',
        // Trial Banner
        'free_trial' => 'Uko kwenye Jaribio la Bure la Siku 30',
        'days_remaining' => 'siku zilizobaki',
        'upgrade_now' => 'Boresha Sasa',
        'plan' => 'Mpango',
        'trial' => 'Jaribio',
        // Settings Page
        'general_settings' => 'Mipangilio ya Jumla',
        'currency' => 'Sarafu',
        'date_format' => 'Muundo wa Tarehe',
        'timezone' => 'Saa za Kanda',
        'email_notifications' => 'Arifa za Barua Pepe',
        'sms_notifications' => 'Arifa za SMS',
        'save_settings' => 'Hifadhi Mipangilio',
        'payment_methods' => 'Njia za Malipo',
        'add_payment_method' => 'Ongeza Njia ya Malipo',
        'method_type' => 'Aina ya Njia',
        'account_number' => 'Namba ya Akaunti',
        'account_name' => 'Jina la Akaunti',
        'set_as_default' => 'Weka kama njia chaguo-msingi',
        'your_payment_methods' => 'Njia Zako za Malipo',
        'no_payment_methods' => 'Hakuna njia za malipo zilizoongezwa bado',
        // Compliance
        'compliance_rules' => 'Kanuni za Ufuasi',
        'no_compliance_rules' => 'Hakuna Kanuni za Ufuasi Bado',
        // Help & Support
        'help_support_title' => 'Msaada',
        'find_answers' => 'Tafuta majibu ya maswali ya kawaida na upate msaada',
        'frequently_asked_questions' => 'Maswali Yanayoulizwa Sana',
        'contact_support' => 'Wasiliana na Msaada',
        'quick_actions' => 'Vitendo vya Haraka',
        'submit_complaint' => 'Wasilisha Malalamiko',
        'create_support_ticket' => 'Unda Tiketi ya Msaada',
        'send_message_admin' => 'Tuma Ujumbe kwa Msimamizi',
        'contact_information' => 'Taarifa za Mawasiliano',
        'video_tutorials' => 'Mafunzo ya Video',
        // Additional
        'no_notifications' => 'Hakuna arifa bado',
        'transactions' => 'miamala',
        'above_average' => 'Juu ya wastani',
        'below_average' => 'Chini ya wastani',
        'try_to_save' => 'Jaribu kuweka akiba angalau 10% ya mapato yako',
        'good_job_saving' => 'Kazi nzuri! Unaweka akiba',
        'excellent_saving' => 'Bora! Unaweka akiba',
        'most_spending_essentials' => 'Matumizi yako mengi ni ya muhimu. Unasimamia mahitaji vizuri!',
        'reduce_discretionary' => 'Fikiria kama unaweza kupunguza matumizi yasiyo ya lazima kuweka akiba zaidi.',
        'good_balance' => 'Usawa mzuri kati ya matumizi ya lazima na yasiyo ya lazima.',
        'spend_most_on' => 'Unatumia zaidi siku za',
        'try_to_be_mindful' => 'Jaribu kuwa makini siku hiyo!',
        'add_expenses_patterns' => 'Ongeza matumizi kuona mifumo ya matumizi ya kila siku!',
        'add_some_expenses' => 'Ongeza matumizi kuona uchambuzi!',
        'transaction_history' => 'Historia ya Miamala',
        'view_all_transactions' => 'Tazama miamala yako yote ya MPESA na Benki',
        'reference' => 'Rejea',
        'status' => 'Hali',
        'synced' => 'Imeunganishwa',
        'pending' => 'Inasubiri',
        'spending_insights' => 'Uchambuzi wa Matumizi',
        'deep_dive_patterns' => 'Chambua mifumo yako ya kifedha na mapendekezo ya kibenadamu',
        'ai_financial_advisor' => 'Mshauri wa Kifedha wa AI',
        'daily_average' => 'Wastani wa Kila Siku',
        'monthly_average' => 'Wastani wa Kila Mwezi',
        'highest_expense' => 'Matumizi Makubwa Zaidi',
        'transaction_count' => 'Idadi ya Miamala',
        'spending_patterns' => 'Mifumo ya Matumizi',
        'essential_vs_discretionary_breakdown' => 'Uchambuzi wa Muhimu dhidi ya Bila Lazima',
        'expense_history' => 'Historia ya Matumizi',
        'view_manage_expenses' => 'Tazama na udhibiti matumizi yako yote',
        'all_expenses' => 'Matumizi Yote',
        'financial_reports' => 'Ripoti za Kifedha',
        'generate_download_reports' => 'Tengeneza na upakue ripoti za kina kwa uchambuzi bora',
        'report_generator' => 'Kizazi cha Ripoti',
        'quick_reports' => 'Ripoti za Haraka',
        'custom_date_range' => 'Kipindi cha Tarehe Maalum',
        'start_date' => 'Tarehe ya Kuanza',
        'end_date' => 'Tarehe ya Mwisho',
        'current_period_stats' => 'Takwimu za Kipindi cha Sasa',
        'contact_admin' => 'Wasiliana na Msimamizi',
        'send_message_admin_desc' => 'Tuma ujumbe kwa msimamizi kwa usaidizi au maswali',
        'subject' => 'Mada',
        'message' => 'Ujumbe',
        'send_message' => 'Tuma Ujumbe',
        'upgrade_plan' => 'Boresha Mpango Wako',
        'upgrade_desc' => 'Pata huduma za kipekee, ripoti zisizo na kikomo, na usaidizi wa kipaumbele',
        'view_plans' => 'Angalia Mipango',
        'category_distribution' => 'Usambazaji wa Kategoria',
        'monthly_comparison' => 'Ulinganisho wa Kila Mwezi',
        'expense_categories' => 'Kategoria za Matumizi',
        'manage_categories' => 'Dhibiti kategoria zako za matumizi',
        'total_spent' => 'Jumla Iliyotumika',
        'percentage' => 'Asilimia'
    ],

    // Kinyarwanda
    'rw' => [
        'dashboard' => 'Ikibaho',
        'expenses' => 'Amakoresha',
        'transactions' => 'Ibyakozwe',
        'budget_planner' => 'Igenamigambi ry\'ingengo y\'imari',
        'insights' => 'Ubumenyi',
        'reports' => 'Raporo',
        'categories' => 'Ibyiciro',
        'compliance' => 'Kwubahiriza amategeko',
        'complaints' => 'Ibitotezo',
        'admin_feedback' => 'Ibisubizo bya Admin',
        'support_tickets' => 'Utiketi by\'ubufasha',
        'help_support' => 'Ubufasha',
        'settings' => 'Igenamiterere',
        'delete_account' => 'Siba konti',
        'logout' => 'Sohora',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Imenyesha',
        'mark_all_read' => 'Shyira byose nk\'byasomwe',
        'profile' => 'Ibiranga',
        'profile_settings' => 'Igenamiterere y\'ibiranga',
        'mpesa_settings' => 'Igenamiterere ya M-PESA',
        'language' => 'Ururimi',
        'welcome_back' => 'Murakaza neza',
        'financial_overview' => 'Iki ni ikigereranyo cy\'imari yawe muri iki gihe',
        'monthly_income' => 'Amafunguro y\'ukwezi',
        'add_income' => 'Ongeraho amafunguro',
        'total_expenses' => 'Amakoresha yose',
        'lifetime_total' => 'Igiteranyo cy\'ubuzima bwose',
        'monthly_total' => 'Igiteranyo cy\'ukwezi',
        'this_month' => 'Ukwezi kuri',
        'todays_spend' => 'Amakoresha y\'uyu munsi',
        'average_expense' => 'Impuzandengo y\'amakoresha',
        'per_transaction' => 'Kuri buri ikorwa',
        'budget_health' => 'Ubuzima bw\'ingengo y\'imari',
        'edit_budget' => 'Hindura ingengo y\'imari',
        'monthly_budget' => 'Ingengo y\'imari y\'ukwezi',
        'spent_so_far' => 'Byakoreshejwe kugeza ubu',
        'remaining' => 'Bisigaye',
        'savings_rate' => 'Igipimo cy\'ububiko',
        'set_your_budget' => 'Shyiraho ingengo y\'imari yawe y\'ukwezi',
        'create_budget' => 'Kora ingengo y\'imari',
        'no_budget_message' => 'Ntabwo ushyizeho ingengo y\'imari y\'ukwezi. Kanda kuri buto yo hejuru gutangira!',
        'add_expense' => 'Ongeraho amakoresha',
        'sync_mpesa' => 'Huzanya MPESA',
        'sync_bank' => 'Huzanya banki',
        'export_pdf' => 'Sohora PDF',
        'export_csv' => 'Sohora CSV',
        'spending_trend' => 'Imyitwarire y\'amakoresha mu minsi 30',
        'spending_by_category' => 'Amakoresha hakurikijwe ibyiciro',
        'no_data_available' => 'Nta makuru aboneka mu minsi 30 ishize',
        'no_categories_yet' => 'Nta byiciro bifite amakoresha',
        'ai_insights' => 'Ubumenyi bw\'imari bukoresheje AI',
        'refresh' => 'Vugurura',
        'no_insights_yet' => 'Nta bumenyi burahari',
        'add_first_expense' => 'Ongeraho amakoresha yawe ya mbere',
        'add_more_expenses' => 'Ongeraho amakoresha menshi kugira ngo ubone ubumenyi n\'inama zikoresheje AI.',
        'essential_vs_discretionary' => 'Ibikenewe n\'ibidakenewe',
        'essential' => 'Ibikenewe',
        'discretionary' => 'Ibidakenewe',
        'spending_by_day' => 'Amakoresha hakurikijwe umunsi w\'icyumweru',
        'top_categories' => 'Ibyiciro by\'imbere',
        'no_expenses_yet' => 'Nta makoresha',
        'recent_transactions' => 'Ibyakozwe vuba',
        'search_expenses' => 'Shakisha amakoresha...',
        'date' => 'Itariki',
        'category' => 'Icyiciro',
        'description' => 'Ibisobanuro',
        'amount' => 'Amafaranga',
        'source' => 'Inkomoko',
        'actions' => 'Ibikorwa',
        'no_expenses_message' => 'Nta makoresha. Kanda kuri "Ongeraho amakoresha" gutangira!',
        'expense_added' => 'Amakoresha yongeweho neza',
        'expense_deleted' => 'Amakoresha yasibwe',
        'budget_updated' => 'Ingengo y\'imari yavuguruwe neza',
        'settings_updated' => 'Igenamiterere yavuguruwe neza',
        'mpesa_settings_updated' => 'Igenamiterere ya M-PESA yavuguruwe',
        'message_sent' => 'Ubutumwa bwoherejwe kuri admin neza',
        'report_generated' => 'Raporo yakozwe neza',
        'all_notifications_read' => 'Imenyesha byose byashyizwe nk\'byasomwe',
        'budget_alert' => 'Iburira ry\'ingengo y\'imari!',
        'high_daily_spending' => 'Amakoresha y\'uyu munsi arenze impuzandengo yawe. Tekereza kubisuzuma.',
        'add_new_expense' => 'Ongeraho amakoresha mashya',
        'set_your_budget_title' => 'Shyiraho ingengo y\'imari yawe',
        'delete_account_title' => 'Siba konti',
        'confirm_logout' => 'Emeza gusohora',
        'are_you_sure_logout' => 'Urahamya ko ushaka gusohora?',
        'select_category' => 'Hitamo icyiciro',
        'receipt_optional' => 'Ikirangantego (Bishoboka)',
        'cancel' => 'Hagarika',
        'save' => 'Bika',
        'free_trial' => 'Uri mu kugerageza kw\'iminsi 30 ku buntu',
        'days_remaining' => 'iminsi isigaye',
        'upgrade_now' => 'Vugurura ubu',
        'plan' => 'Gahunda',
        'trial' => 'Igerageza',
        'general_settings' => 'Igenamiterere rusange',
        'currency' => 'Ifaranga',
        'date_format' => 'Imiterere y\'itariki',
        'timezone' => 'Akanya',
        'email_notifications' => 'Imenyesha rya imeri',
        'sms_notifications' => 'Imenyesha rya SMS',
        'save_settings' => 'Bika igenamiterere',
        'payment_methods' => 'Uburyo bwo kwishyura',
        'add_payment_method' => 'Ongeraho uburyo bwo kwishyura',
        'method_type' => 'Ubwoko bw\'uburyo',
        'account_number' => 'Numero ya konti',
        'account_name' => 'Izina rya konti',
        'set_as_default' => 'Shyiraho nk\'uburyo bwo kwishyura busanzwe',
        'your_payment_methods' => 'Uburyo bwawe bwo kwishyura',
        'no_payment_methods' => 'Nta buryo bwo kwishyura bwongeweho',
        'compliance_rules' => 'Amategeko yo kwubahiriza',
        'no_compliance_rules' => 'Nta mategeko yo kwubahiriza',
        'help_support_title' => 'Ubufasha',
        'find_answers' => 'Shakisha ibisubizo ku bibazo bikunze kubazwa n\'ubufasha',
        'frequently_asked_questions' => 'Ibibazo bikunze kubazwa',
        'contact_support' => 'Twandikire',
        'quick_actions' => 'Ibikorwa byihuse',
        'submit_complaint' => 'Tanga ikirego',
        'create_support_ticket' => 'Kora tikiti y\'ubufasha',
        'send_message_admin' => 'Ohereza ubutumwa kuri admin',
        'contact_information' => 'Amakuru yo kwandikira',
        'video_tutorials' => 'Amasomo yo kuri videwo',
        'no_notifications' => 'Nta menyesha',
        'transactions' => 'ibyakozwe',
        'above_average' => 'Hejuru y\'impuzandengo',
        'below_average' => 'Hasi y\'impuzandengo',
        'try_to_save' => 'Gerageza kubika byibuze 10% by\'amafunguro yawe',
        'good_job_saving' => 'Akazi keza! Urabika',
        'excellent_saving' => 'Byiza cyane! Urabika',
        'most_spending_essentials' => 'Amakoresha yawe menshi ni ibikenewe. Urikora neza!',
        'reduce_discretionary' => 'Tekereza niba ushobora kugabanya amakoresha atari ngombwa kugira ngo ubike byinshi.',
        'good_balance' => 'Uburinganire bwiza hagati y\'ibikenewe n\'ibidakenewe.',
        'spend_most_on' => 'Ukoresha amafaranga menshi kuri',
        'try_to_be_mindful' => 'Gerageza kwitondera kuri uwo munsi!',
        'add_expenses_patterns' => 'Ongeraho amakoresha kugira ngo urebe imyitwarire ya buri munsi!',
        'add_some_expenses' => 'Ongeraho amakoresha kugira ngo ubone ubumenyi!',
        'transaction_history' => 'Amateka y\'ibyakozwe',
        'view_all_transactions' => 'Reba ibyakozwe byawe byose bya MPESA n\'amabanki',
        'reference' => 'Indango',
        'status' => 'Imiterere',
        'synced' => 'Byahujwe',
        'pending' => 'Bitegereje',
        'spending_insights' => 'Ubumenyi bw\'amakoresha',
        'deep_dive_patterns' => 'Injira mu ntera mu myitwarire yawe y\'imari n\'inama zikoresheje AI',
        'ai_financial_advisor' => 'Umujyanama w\'imari wa AI',
        'daily_average' => 'Impuzandengo ya buri munsi',
        'monthly_average' => 'Impuzandengo ya buri kwezi',
        'highest_expense' => 'Amakoresha arenze',
        'transaction_count' => 'Umubare w\'ibyakozwe',
        'spending_patterns' => 'Imyitwarire y\'amakoresha',
        'essential_vs_discretionary_breakdown' => 'Igabana ry\'ibikenewe n\'ibidakenewe',
        'expense_history' => 'Amateka y\'amakoresha',
        'view_manage_expenses' => 'Reba kandi ucungure amakoresha yawe yose',
        'all_expenses' => 'Amakoresha yose',
        'financial_reports' => 'Raporo z\'imari',
        'generate_download_reports' => 'Kora kandi upakure raporo zirambuye kugira ngo ubone ubumenyi bwiza',
        'report_generator' => 'Igikora raporo',
        'quick_reports' => 'Raporo zihuse',
        'custom_date_range' => 'Igihe cy\'itariki ubihisemo',
        'start_date' => 'Itariki itangira',
        'end_date' => 'Itariki irangiye',
        'current_period_stats' => 'Imibare y\'iki gihe',
        'contact_admin' => 'Twandikire admin',
        'send_message_admin_desc' => 'Ohereza ubutumwa kuri admin kugira ngo ubone ubufasha cyangwa ibisobanuro',
        'subject' => 'Icyo uvuga',
        'message' => 'Ubutumwa',
        'send_message' => 'Ohereza ubutumwa',
        'upgrade_plan' => 'Vugurura gahunda yawe',
        'upgrade_desc' => 'Bona ibikorwa byihariye, raporo zitagira imipaka, n\'ubufasha bwihuse',
        'view_plans' => 'Reba gahunda',
        'category_distribution' => 'Igabana ry\'ibyiciro',
        'monthly_comparison' => 'Ugereranije ukwezi',
        'expense_categories' => 'Ibyiciro by\'amakoresha',
        'manage_categories' => 'Cungura ibyiciro byawe by\'amakoresha',
        'total_spent' => 'Igiteranyo cyakoreshejwe',
        'percentage' => 'Ijanisha'
    ],
    
    // Kirundi
    'rn' => [
        'dashboard' => 'Ikibaho',
        'expenses' => 'Amakoresha',
        'transactions' => 'Ivyakozwe',
        'budget_planner' => 'Igenamigambi ry\'ingendo y\'amafaranga',
        'insights' => 'Ubumenyi',
        'reports' => 'Raporo',
        'categories' => 'Ivyiciro',
        'compliance' => 'Kwubahiriza amategeko',
        'complaints' => 'Ivyitotomba',
        'admin_feedback' => 'Ibisubizo vya Admin',
        'support_tickets' => 'Utiketi vy\'ubufasha',
        'help_support' => 'Ubufasha',
        'settings' => 'Igenamiterere',
        'delete_account' => 'Siba konti',
        'logout' => 'Sohora',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Imenyesha',
        'mark_all_read' => 'Shira vyose nk\'vyasomwe',
        'profile' => 'Ibiranga',
        'profile_settings' => 'Igenamiterere y\'ibiranga',
        'mpesa_settings' => 'Igenamiterere ya M-PESA',
        'language' => 'Ururimi',
        'welcome_back' => 'Murakaza neza',
        'financial_overview' => 'Iki ni ikigereranyo c\'imari yawe muri iki gihe',
        'monthly_income' => 'Amakoriro y\'ukwezi',
        'add_income' => 'Ongerako amakoriro',
        'total_expenses' => 'Amakoresha yose',
        'lifetime_total' => 'Igiteranyo c\'ubuzima bwose',
        'monthly_total' => 'Igiteranyo c\'ukwezi',
        'this_month' => 'Ukwezi kuri',
        'todays_spend' => 'Amakoresha y\'uyu musi',
        'average_expense' => 'Impuzandengo y\'amakoresha',
        'per_transaction' => 'Kuri buri gukora',
        'budget_health' => 'Ubuzima bw\'ingendo y\'amafaranga',
        'edit_budget' => 'Hindura ingendo y\'amafaranga',
        'monthly_budget' => 'Ingendo y\'amafaranga y\'ukwezi',
        'spent_so_far' => 'Vyakoreshejwe kugeza ubu',
        'remaining' => 'Bisigaye',
        'savings_rate' => 'Igipimo c\'ububiko',
        'set_your_budget' => 'Shiraho ingendo yawe y\'amafaranga y\'ukwezi',
        'create_budget' => 'Kora ingendo y\'amafaranga',
        'no_budget_message' => 'Nta ngingo y\'amafaranga y\'ukwezi ushizemwo. Kanda kuri buto yo hejuru gutangura!',
        'add_expense' => 'Ongerako amakoresha',
        'sync_mpesa' => 'Huzanya MPESA',
        'sync_bank' => 'Huzanya banki',
        'export_pdf' => 'Sohora PDF',
        'export_csv' => 'Sohora CSV',
        'spending_trend' => 'Imigenzo y\'amakoresha mu misi 30',
        'spending_by_category' => 'Amakoresha hakurikijwe ibyiciro',
        'no_data_available' => 'Nta makuru aboneka mu misi 30 ishize',
        'no_categories_yet' => 'Nta vyiciro bifise amakoresha',
        'ai_insights' => 'Ubumenyi bw\'imari bukoresheje AI',
        'refresh' => 'Vugurura',
        'no_insights_yet' => 'Nta bumenyi burahari',
        'add_first_expense' => 'Ongerako amakoresha yawe ya mbere',
        'add_more_expenses' => 'Ongerako amakoresha menshi kugira ngo ubone ubumenyi n\'inama zikoresheje AI.',
        'essential_vs_discretionary' => 'Ibikenewe n\'ibidakenewe',
        'essential' => 'Ibikenewe',
        'discretionary' => 'Ibidakenewe',
        'spending_by_day' => 'Amakoresha hakurikijwe umusi w\'indwi',
        'top_categories' => 'Ivyiciro vyo imbere',
        'no_expenses_yet' => 'Nta makoresha',
        'recent_transactions' => 'Ivyakozwe vuba',
        'search_expenses' => 'Shakisha amakoresha...',
        'date' => 'Itariki',
        'category' => 'Icyiciro',
        'description' => 'Ibisobanuro',
        'amount' => 'Amafaranga',
        'source' => 'Inkomoko',
        'actions' => 'Ibikorwa',
        'no_expenses_message' => 'Nta makoresha. Kanda kuri "Ongerako amakoresha" gutangura!',
        'expense_added' => 'Amakoresha yongeweko neza',
        'expense_deleted' => 'Amakoresha yasibwe',
        'budget_updated' => 'Ingendo y\'amafaranga yavuguruwe neza',
        'settings_updated' => 'Igenamiterere yavuguruwe neza',
        'mpesa_settings_updated' => 'Igenamiterere ya M-PESA yavuguruwe',
        'message_sent' => 'Ubutumwa bwoherejwe kuri admin neza',
        'report_generated' => 'Raporo yakozwe neza',
        'all_notifications_read' => 'Imenyesha vyose vyashizwe nk\'vyasomwe',
        'budget_alert' => 'Iburira ry\'ingendo y\'amafaranga!',
        'high_daily_spending' => 'Amakoresha y\'uyu musi arenze impuzandengo yawe. Tekereza kubisuzuma.',
        'add_new_expense' => 'Ongerako amakoresha mashasha',
        'set_your_budget_title' => 'Shiraho ingendo yawe y\'amafaranga',
        'delete_account_title' => 'Siba konti',
        'confirm_logout' => 'Emeza gusohora',
        'are_you_sure_logout' => 'Urahemba ko ushaka gusohora?',
        'select_category' => 'Hitamo icyiciro',
        'receipt_optional' => 'Ikirangantego (Bishoboka)',
        'cancel' => 'Hagarika',
        'save' => 'Bika',
        'free_trial' => 'Uri mu kugerageza kw\'imisi 30 ku buntu',
        'days_remaining' => 'imisi isigaye',
        'upgrade_now' => 'Vugurura ubu',
        'plan' => 'Gahunda',
        'trial' => 'Igerageza',
        'general_settings' => 'Igenamiterere rusangi',
        'currency' => 'Ifaranga',
        'date_format' => 'Imiterere y\'itariki',
        'timezone' => 'Akanya',
        'email_notifications' => 'Imenyesha rya imeri',
        'sms_notifications' => 'Imenyesha rya SMS',
        'save_settings' => 'Bika igenamiterere',
        'payment_methods' => 'Uburyo bwo kwishura',
        'add_payment_method' => 'Ongerako uburyo bwo kwishura',
        'method_type' => 'Ubwoko bw\'uburyo',
        'account_number' => 'Numero ya konti',
        'account_name' => 'Izina rya konti',
        'set_as_default' => 'Shiraho nk\'uburyo bwo kwishura busanzwe',
        'your_payment_methods' => 'Uburyo bwawe bwo kwishura',
        'no_payment_methods' => 'Nta buryo bwo kwishura bwongeweko',
        'compliance_rules' => 'Amategeko yo kwubahiriza',
        'no_compliance_rules' => 'Nta mategeko yo kwubahiriza',
        'help_support_title' => 'Ubufasha',
        'find_answers' => 'Shakisha ibisubizo ku bibazo bikunze kubazwa n\'ubufasha',
        'frequently_asked_questions' => 'Ibibazo bikunze kubazwa',
        'contact_support' => 'Twandikire',
        'quick_actions' => 'Ibikorwa byihuse',
        'submit_complaint' => 'Tanga ikinyoma',
        'create_support_ticket' => 'Kora tiketi y\'ubufasha',
        'send_message_admin' => 'Ohereza ubutumwa kuri admin',
        'contact_information' => 'Amakuru yo kwandikira',
        'video_tutorials' => 'Amasomo yo kuri videwo',
        'no_notifications' => 'Nta menyesha',
        'transactions' => 'ivyakozwe',
        'above_average' => 'Hejuru y\'impuzandengo',
        'below_average' => 'Hasi y\'impuzandengo',
        'try_to_save' => 'Gerageza kubika byibura 10% vy\'amakoriro yawe',
        'good_job_saving' => 'Akazi keza! Urabika',
        'excellent_saving' => 'Vyiza cane! Urabika',
        'most_spending_essentials' => 'Amakoresha yawe menshi ni ibikenewe. Urikora neza!',
        'reduce_discretionary' => 'Tekereza niba ushobora kugabanya amakoresha atari ngombwa kugira ngo ubike vyinshi.',
        'good_balance' => 'Uburinganire bwiza hagati y\'ibikenewe n\'ibidakenewe.',
        'spend_most_on' => 'Ukoresha amafaranga menshi kuri',
        'try_to_be_mindful' => 'Gerageza kwitwararika kuri uwo musi!',
        'add_expenses_patterns' => 'Ongerako amakoresha kugira ngo urebe imigenzo ya buri musi!',
        'add_some_expenses' => 'Ongerako amakoresha kugira ngo ubone ubumenyi!',
        'transaction_history' => 'Amateka y\'ivyakozwe',
        'view_all_transactions' => 'Reba ivyakozwe vyawe vyose vya MPESA n\'amabanki',
        'reference' => 'Indango',
        'status' => 'Imiterere',
        'synced' => 'Vyahuze',
        'pending' => 'Bitegereje',
        'spending_insights' => 'Ubumenyi bw\'amakoresha',
        'deep_dive_patterns' => 'Injira mu ntera mu migenzo yawe y\'imari n\'inama zikoresheje AI',
        'ai_financial_advisor' => 'Umujyanama w\'imari wa AI',
        'daily_average' => 'Impuzandengo ya buri musi',
        'monthly_average' => 'Impuzandengo ya buri kwezi',
        'highest_expense' => 'Amakoresha arenze',
        'transaction_count' => 'Umubare w\'ivyakozwe',
        'spending_patterns' => 'Imigenzo y\'amakoresha',
        'essential_vs_discretionary_breakdown' => 'Igabana ry\'ibikenewe n\'ibidakenewe',
        'expense_history' => 'Amateka y\'amakoresha',
        'view_manage_expenses' => 'Reba kandi ucungure amakoresha yawe yose',
        'all_expenses' => 'Amakoresha yose',
        'financial_reports' => 'Raporo z\'imari',
        'generate_download_reports' => 'Kora kandi upakure raporo zirambuye kugira ngo ubone ubumenyi bwiza',
        'report_generator' => 'Igikora raporo',
        'quick_reports' => 'Raporo zihuse',
        'custom_date_range' => 'Igihe c\'itariki ubihisemwo',
        'start_date' => 'Itariki itangura',
        'end_date' => 'Itariki iheze',
        'current_period_stats' => 'Imibare y\'iki gihe',
        'contact_admin' => 'Twandikire admin',
        'send_message_admin_desc' => 'Ohereza ubutumwa kuri admin kugira ngo ubone ubufasha canke ibisobanuro',
        'subject' => 'Ico uvuga',
        'message' => 'Ubutumwa',
        'send_message' => 'Ohereza ubutumwa',
        'upgrade_plan' => 'Vugurura gahunda yawe',
        'upgrade_desc' => 'Bona ibikorwa vyihariye, raporo zitagira impaka, n\'ubufasha bwihuse',
        'view_plans' => 'Reba gahunda',
        'category_distribution' => 'Igabana ry\'ibyiciro',
        'monthly_comparison' => 'Ugereranije ukwezi',
        'expense_categories' => 'Ibyiciro vy\'amakoresha',
        'manage_categories' => 'Cungura ibyiciro vyawe vy\'amakoresha',
        'total_spent' => 'Igiteranyo cakoreshejwe',
        'percentage' => 'Ijanisha'
    ],
    
    // Chichewa
    'tum' => [
        'dashboard' => 'Dashibodi',
        'expenses' => 'Ndalama zogwiritsa ntchito',
        'transactions' => 'Zochitika',
        'budget_planner' => 'Wokonza Bajeti',
        'insights' => 'Kuzindikira',
        'reports' => 'Malipoti',
        'categories' => 'Magulu',
        'compliance' => 'Kutsatira',
        'complaints' => 'Madandaulo',
        'admin_feedback' => 'Mayankho a Admin',
        'support_tickets' => 'Matikiti othandizira',
        'help_support' => 'Thandizo',
        'settings' => 'Zosintha',
        'delete_account' => 'Chotsa Akaunti',
        'logout' => 'Tuluka',
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Zidziwitso',
        'mark_all_read' => 'Lembani zonse ngati zowerengedwa',
        'profile' => 'Mbiri',
        'profile_settings' => 'Zosintha za Mbiri',
        'mpesa_settings' => 'Zosintha za M-PESA',
        'language' => 'Chilankhulo',
        'welcome_back' => 'Takulandirani',
        'financial_overview' => 'Nayi chidule chanu chandalama lero',
        'monthly_income' => 'Ndalama za Mwezi',
        'add_income' => 'Onjezani Ndalama',
        'total_expenses' => 'Ndalama Zonse Zogwiritsa Ntchito',
        'lifetime_total' => 'Zonse za Moyo Wonse',
        'monthly_total' => 'Zonse za Mwezi',
        'this_month' => 'Mwezi uno',
        'todays_spend' => 'Zogwiritsa Ntchito Lero',
        'average_expense' => 'Avereji ya Ndalama',
        'per_transaction' => 'Pa zochitika',
        'budget_health' => 'Thanzi la Bajeti',
        'edit_budget' => 'Sinthani Bajeti',
        'monthly_budget' => 'Bajeti ya Mwezi',
        'spent_so_far' => 'Zogwiritsidwa Ntchito Mpaka Pano',
        'remaining' => 'Zotsala',
        'savings_rate' => 'Chiwerengero cha Kusunga',
        'set_your_budget' => 'Khazikitsani Bajeti Yanu ya Mwezi',
        'create_budget' => 'Pangani Bajeti',
        'no_budget_message' => 'Simunakhazikitse bajeti ya mwezi. Dinani batani ili pamwamba kuti muyambe!',
        'add_expense' => 'Onjezani Ndalama Zogwiritsa Ntchito',
        'sync_mpesa' => 'Lumikizani MPESA',
        'sync_bank' => 'Lumikizani Banki',
        'export_pdf' => 'Tulutsani PDF',
        'export_csv' => 'Tulutsani CSV',
        'spending_trend' => 'Kachitidwe ka Ndalama za Masiku 30',
        'spending_by_category' => 'Ndalama Malinga ndi Gulu',
        'no_data_available' => 'Palibe data ya masiku 30 apitawa',
        'no_categories_yet' => 'Palibe magulu omwe ali ndi ndalama',
        'ai_insights' => 'Kuzindikira Kwandalama Kogwiritsa Ntchito AI',
        'refresh' => 'Konzanso',
        'no_insights_yet' => 'Palibe Kuzindikira',
        'add_first_expense' => 'Onjezani Ndalama Yanu Yoyamba',
        'add_more_expenses' => 'Onjezani ndalama zambiri kuti mulandire kuzindikira ndi malangizo ogwiritsa ntchito AI.',
        'essential_vs_discretionary' => 'Zofunika ndi Zosafunika',
        'essential' => 'Zofunika',
        'discretionary' => 'Zosafunika',
        'spending_by_day' => 'Ndalama Malinga ndi Tsiku la Sabata',
        'top_categories' => 'Magulu Apamwamba',
        'no_expenses_yet' => 'Palibe ndalama',
        'recent_transactions' => 'Zochitika Zaposachedwa',
        'search_expenses' => 'Fufuzani ndalama...',
        'date' => 'Tsiku',
        'category' => 'Gulu',
        'description' => 'Kufotokozera',
        'amount' => 'Kuchuluka',
        'source' => 'Gwero',
        'actions' => 'Zochita',
        'no_expenses_message' => 'Palibe ndalama. Dinani "Onjezani Ndalama" kuti muyambe!',
        'expense_added' => 'Ndalama zawonjezedwa bwino',
        'expense_deleted' => 'Ndalama zachotsedwa',
        'budget_updated' => 'Bajeti yasinthidwa bwino',
        'settings_updated' => 'Zosintha zasinthidwa bwino',
        'mpesa_settings_updated' => 'Zosintha za M-PESA zasinthidwa',
        'message_sent' => 'Uthenga watumizidwa kwa admin bwino',
        'report_generated' => 'Lipoti lapangidwa bwino',
        'all_notifications_read' => 'Zidziwitso zonse zalembedwa ngati zowerengedwa',
        'budget_alert' => 'Chenjezo la Bajeti!',
        'high_daily_spending' => 'Ndalama za lero ndizokwera kuposa avareji yanu. Ganizirani kuziwunika.',
        'add_new_expense' => 'Onjezani Ndalama Zatsopano',
        'set_your_budget_title' => 'Khazikitsani Bajeti Yanu',
        'delete_account_title' => 'Chotsa Akaunti',
        'confirm_logout' => 'Tsimikizani Kutuluka',
        'are_you_sure_logout' => 'Mukutsimikiza kuti mukufuna kutuluka?',
        'select_category' => 'Sankhani Gulu',
        'receipt_optional' => 'Risiti (Mwasankha)',
        'cancel' => 'Letsani',
        'save' => 'Sungani',
        'free_trial' => 'Muli mu Kuyesa Kwaulere kwa Masiku 30',
        'days_remaining' => 'masiku otsala',
        'upgrade_now' => 'Kwezani Tsopano',
        'plan' => 'Ndondomeko',
        'trial' => 'Kuyesa',
        'general_settings' => 'Zosintha Zonse',
        'currency' => 'Ndalama',
        'date_format' => 'Mawonekedwe a Tsiku',
        'timezone' => 'Nthawi',
        'email_notifications' => 'Zidziwitso za Imelo',
        'sms_notifications' => 'Zidziwitso za SMS',
        'save_settings' => 'Sungani Zosintha',
        'payment_methods' => 'Njira Zolipirira',
        'add_payment_method' => 'Onjezani Njira Yolipirira',
        'method_type' => 'Mtundu wa Njira',
        'account_number' => 'Nambala ya Akaunti',
        'account_name' => 'Dzina la Akaunti',
        'set_as_default' => 'Khazikitsani ngati njira yolipirira yokhazikika',
        'your_payment_methods' => 'Njira Zanu Zolipirira',
        'no_payment_methods' => 'Palibe njira zolipirira zowonjezeredwa',
        'compliance_rules' => 'Malamulo Otsatira',
        'no_compliance_rules' => 'Palibe Malamulo Otsatira',
        'help_support_title' => 'Thandizo',
        'find_answers' => 'Fufuzani mayankho a mafunso ofala ndi kulandira thandizo',
        'frequently_asked_questions' => 'Mafunso Ofala',
        'contact_support' => 'Lumikizanani ndi Thandizo',
        'quick_actions' => 'Zochita Mwachangu',
        'submit_complaint' => 'Tumizani Madandaulo',
        'create_support_ticket' => 'Pangani Tikiti Yothandizira',
        'send_message_admin' => 'Tumizani Uthenga kwa Admin',
        'contact_information' => 'Zambiri Zolumikizirana',
        'video_tutorials' => 'Maphunziro a Kanema',
        'no_notifications' => 'Palibe zidziwitso',
        'transactions' => 'zochitika',
        'above_average' => 'Pamwamba pa avareji',
        'below_average' => 'Pansi pa avareji',
        'try_to_save' => 'Yesetsani kusunga osachepera 10% ya ndalama zanu',
        'good_job_saving' => 'Ntchito yabwino! Mukusunga',
        'excellent_saving' => 'Zabwino! Mukusunga',
        'most_spending_essentials' => 'Ndalama zanu zambiri ndi zofunika. Mukuyendetsa bwino!',
        'reduce_discretionary' => 'Ganizirani ngati mungachepetse ndalama zosafunika kuti musunge zambiri.',
        'good_balance' => 'Kulinganiza bwino pakati pa zofunika ndi zosafunika.',
        'spend_most_on' => 'Mumagwiritsa ntchito ndalama zambiri pa',
        'try_to_be_mindful' => 'Yesetsani kukhala osamala patsikuli!',
        'add_expenses_patterns' => 'Onjezani ndalama kuti muwone machitidwe a tsiku ndi tsiku!',
        'add_some_expenses' => 'Onjezani ndalama kuti muwone kuzindikira!',
        'transaction_history' => 'Mbiri ya Zochitika',
        'view_all_transactions' => 'Onani zochitika zanu zonse za MPESA ndi Banki',
        'reference' => 'Chizindikiro',
        'status' => 'Mkhalidwe',
        'synced' => 'Zalumikizidwa',
        'pending' => 'Zikuyembekezera',
        'spending_insights' => 'Kuzindikira kwa Ndalama',
        'deep_dive_patterns' => 'Lowani mu machitidwe anu azachuma ndi malangizo ogwiritsa ntchito AI',
        'ai_financial_advisor' => 'Mlangizi wa Zachuma wa AI',
        'daily_average' => 'Avereji ya Tsiku',
        'monthly_average' => 'Avereji ya Mwezi',
        'highest_expense' => 'Ndalama Zapamwamba Kwambiri',
        'transaction_count' => 'Chiwerengero cha Zochitika',
        'spending_patterns' => 'Machitidwe a Ndalama',
        'essential_vs_discretionary_breakdown' => 'Kugawikana kwa Zofunika ndi Zosafunika',
        'expense_history' => 'Mbiri ya Ndalama',
        'view_manage_expenses' => 'Onani ndi kasamalidwe ka ndalama zanu zonse',
        'all_expenses' => 'Ndalama Zonse',
        'financial_reports' => 'Malipoti a Zachuma',
        'generate_download_reports' => 'Pangani ndi kutsitsa malipoti atsatanetsatane kuti mupeze kuzindikira kwabwino',
        'report_generator' => 'Wopanga Malipoti',
        'quick_reports' => 'Malipoti Mwachangu',
        'custom_date_range' => 'Nthawi Yamasiku Mwasankha',
        'start_date' => 'Tsiku Loyamba',
        'end_date' => 'Tsiku Lomaliza',
        'current_period_stats' => 'Ziwerengero za Nthawi Yanu',
        'contact_admin' => 'Lumikizanani ndi Admin',
        'send_message_admin_desc' => 'Tumizani uthenga kwa admin kuti muthandizidwe kapena kufunsa',
        'subject' => 'Mutu',
        'message' => 'Uthenga',
        'send_message' => 'Tumizani Uthenga',
        'upgrade_plan' => 'Kwezani Ndondomeko Yanu',
        'upgrade_desc' => 'Pezani mwayi wogwiritsa ntchito zinthu zapamwamba, malipoti opanda malire, ndi thandizo lapadera',
        'view_plans' => 'Onani Ndondomeko',
        'category_distribution' => 'Kugawikana kwa Magulu',
        'monthly_comparison' => 'Kuyerekeza kwa Mwezi',
        'expense_categories' => 'Magulu a Ndalama',
        'manage_categories' => 'Kasamalidwe ka magulu anu a ndalama',
        'total_spent' => 'Zonse Zogwiritsidwa Ntchito',
        'percentage' => 'Pereka'
    ],
//Kikuyu
    'kik' => [
        // Navigation
        'dashboard' => 'Dashibodi',
        'expenses' => 'Maundu',
        'transactions' => 'Miamala',
        'budget_planner' => 'Mũrangarĩ wa Bajeti',
        'insights' => 'Ũmenyo',
        'reports' => 'Ripoti',
        'categories' => 'Mathathi',
        'compliance' => 'Watho',
        'complaints' => 'Ngũĩ',
        'admin_feedback' => 'Maũndũ ma Mũthũngũri',
        'support_tickets' => 'Tikiti cia Ũteithio',
        'help_support' => 'Teithio',
        'settings' => 'Mĩtugo',
        'delete_account' => 'Futa Akaunti',
        'logout' => 'Tuma',
        // Header
        'app_name' => 'ExpenseTrack Pro',
        'notifications' => 'Arifa',
        'mark_all_read' => 'Weka ciothe ta ciotheka',
        'profile' => 'Wasifu',
        'profile_settings' => 'Mĩtugo ya Wasifu',
        'mpesa_settings' => 'Mĩtugo ya M-PESA',
        'language' => 'Rũthiomi',
        // Dashboard
        'welcome_back' => 'Ũkare nginya',
        'financial_overview' => 'Gũkũ nĩ ũhoro waku wa mbeca ũmũthĩ',
        'monthly_income' => 'Mbeca cia Mweri',
        'add_income' => 'Ongea Mbeca',
        'total_expenses' => 'Maundu Mothe',
        'lifetime_total' => 'Maundu mothe ma ũturo',
        'monthly_total' => 'Maundu ma Mweri',
        'this_month' => 'Mweri ũyũ',
        'todays_spend' => 'Maundu ma Ũmũthĩ',
        'average_expense' => 'Maundu ma Wathani',
        'per_transaction' => 'Kũrĩ miamala ĩmwe',
        'budget_health' => 'Ũhoro wa Bajeti',
        'edit_budget' => 'Harĩria Bajeti',
        'monthly_budget' => 'Bajeti ya Mweri',
        'spent_so_far' => 'Kĩrĩa Kĩrĩkũrĩtwo Hadi Ũhoro',
        'remaining' => 'Kĩrĩa gũtigana',
        'savings_rate' => 'Kĩongo kĩa Ũiguithanio',
        'set_your_budget' => 'Weka Bajeti Yaku ya Mweri',
        'create_budget' => 'Umba Bajeti',
        'no_budget_message' => 'Ũndũ waku wa bajeti wa mweri ndũkĩhoria. Thuthuria kĩhũthĩ gĩkĩ kĩrĩ igũrũ kĩambĩrĩria!',
        // Action Buttons
        'add_expense' => 'Ongea Kĩndũ',
        'sync_mpesa' => 'Hikania MPESA',
        'sync_bank' => 'Hikania Benki',
        'export_pdf' => 'Toa PDF',
        'export_csv' => 'Toa CSV',
        // Charts
        'spending_trend' => 'Mũthiĩre wa Maundu ma Matukũ 30',
        'spending_by_category' => 'Maundu kũringana na Mathathi',
        'no_data_available' => 'Gũtirĩ data ĩhũthĩkagwo kũrĩ matukũ 30 matigaine',
        'no_categories_yet' => 'Gũtirĩ mathathi marĩ na maundu',
        // AI Insights
        'ai_insights' => 'Ũmenyo wa AI',
        'refresh' => 'Thuthuria',
        'no_insights_yet' => 'Gũtirĩ Ũmenyo',
        'add_first_expense' => 'Ongea Kĩndũ Gĩaku Gĩa Mbere',
        'add_more_expenses' => 'Ongea maundu mangĩ ũhoro wa kwaria na AI ũmenyo.',
        // Basic Insights
        'essential_vs_discretionary' => 'Kĩrĩa Gĩkũrĩte na Kĩrĩa Gĩtamũkũrĩte',
        'essential' => 'Gĩkũrĩte',
        'discretionary' => 'Gĩtamũkũrĩte',
        'spending_by_day' => 'Maundu kũringana na Mũthenya wa Wiku',
        'top_categories' => 'Mathathi Ma Mbere',
        'no_expenses_yet' => 'Gũtirĩ maundu',
        // Tables
        'recent_transactions' => 'Miamala ya Hinya Hinya',
        'search_expenses' => 'Raria maundu...',
        'date' => 'Mũthenya',
        'category' => 'Mathathi',
        'description' => 'Ũrĩa ũtagwo',
        'amount' => 'Ũigana',
        'source' => 'Rũgongo',
        'actions' => 'Maũndũ',
        'no_expenses_message' => 'Gũtirĩ maundu. Thuthuria "Ongea Kĩndũ" ũambĩrĩrie!',
        // Messages
        'expense_added' => 'Kĩndũ kĩongekire ũũgĩ',
        'expense_deleted' => 'Kĩndũ kĩrathirwo',
        'budget_updated' => 'Bajeti yarĩkire ũũgĩ',
        'settings_updated' => 'Mĩtugo yarĩkire ũũgĩ',
        'mpesa_settings_updated' => 'Mĩtugo ya M-PESA yarĩkire ũũgĩ',
        'message_sent' => 'Ũhoro ũtumwo kũrĩ mũthũngũri ũũgĩ',
        'report_generated' => 'Ripoti yũmbĩkire ũũgĩ',
        'all_notifications_read' => 'Arifa ciothe nĩciothekire',
        // Alerts
        'budget_alert' => 'Ũrĩ wa Bajeti!',
        'high_daily_spending' => 'Maundu ma ũmũthĩ nĩ marĩa anini makũrĩte kũhĩtũkĩra. Thuthuria kũrĩa ũrĩkũrĩte.',
        // Modal Titles
        'add_new_expense' => 'Ongea Kĩndũ Gĩkũrũ',
        'set_your_budget_title' => 'Weka Bajeti Yaku',
        'delete_account_title' => 'Futa Akaunti',
        'confirm_logout' => 'Thithania Ũtariĩ',
        'are_you_sure_logout' => 'Nĩũhothagia nĩũkwendaga ũtariĩ?',
        // Form Labels
        'select_category' => 'Thagũra Mathathi',
        'receipt_optional' => 'Receipt (Nĩkũndũ)',
        'cancel' => 'Tiga',
        'save' => 'Rora',
        // Trial Banner
        'free_trial' => 'Ũrĩ kwenye Majaribio ya Siku 30 ya Bure',
        'days_remaining' => 'matukũ maagĩtwo',
        'upgrade_now' => 'Thuthuria Rĩu',
        'plan' => 'Mpango',
        'trial' => 'Jaribio',
        // Settings Page
        'general_settings' => 'Mĩtugo ya Jumla',
        'currency' => 'Mbeca',
        'date_format' => 'Mũthenya',
        'timezone' => 'Ũthamaki wa Matha',
        'email_notifications' => 'Arifa cia Barua Pepe',
        'sms_notifications' => 'Arifa cia SMS',
        'save_settings' => 'Rora Mĩtugo',
        'payment_methods' => 'Njĩra cia Kwĩra',
        'add_payment_method' => 'Ongea Njĩra ya Kwĩra',
        'method_type' => 'Mathathi ma Njĩra',
        'account_number' => 'Namba ya Akaunti',
        'account_name' => 'Rĩĩtwa rĩa Akaunti',
        'set_as_default' => 'Weka ta njĩra ya mbere',
        'your_payment_methods' => 'Njĩra Ciaku cia Kwĩra',
        'no_payment_methods' => 'Gũtirĩ njĩra cia kwĩra',
        // Compliance
        'compliance_rules' => 'Mawatho ma Watho',
        'no_compliance_rules' => 'Gũtirĩ Mawatho ma Watho',
        // Help & Support
        'help_support_title' => 'Teithio',
        'find_answers' => 'Raria ciũria na wĩteithio',
        'frequently_asked_questions' => 'Ciũria Irĩa Ciarũrĩirio Mwingĩ',
        'contact_support' => 'Tũmira Teithio',
        'quick_actions' => 'Maũndũ Ma Hinya Hinya',
        'submit_complaint' => 'Tuma Ngũĩ',
        'create_support_ticket' => 'Umba Tikiti ya Teithio',
        'send_message_admin' => 'Tuma Ũhoro kũrĩ Mũthũngũri',
        'contact_information' => 'Ũhoro wa Kũtũmira',
        'video_tutorials' => 'Mawathi ma Video',
        // Additional
        'no_notifications' => 'Gũtirĩ arifa',
        'transactions' => 'miamala',
        'above_average' => 'He ũigana',
        'below_average' => 'Hĩhĩrĩ ũigana',
        'try_to_save' => 'Gereria kuiga ũiguithanio ũrĩa wakũrĩte 10% ya mbeca ciaku',
        'good_job_saving' => 'Wĩra mwega! Ũrĩ kuiga ũiguithanio',
        'excellent_saving' => 'Mwega! Ũrĩ kuiga ũiguithanio',
        'most_spending_essentials' => 'Maundu maku maingĩ nĩ ma mũhũthĩ. Ũrĩ kũthii na mũhũthĩ wega!',
        'reduce_discretionary' => 'Thuthuria kũrĩa ũngĩhotha kũthĩnĩkia maundu ma itamũkũrĩte kuiga ũiguithanio.',
        'good_balance' => 'Ũiganu mwega kũrĩ maundu ma mũhũthĩ na ma itamũkũrĩte.',
        'spend_most_on' => 'Ũrĩ kũthira mwingĩ kũrĩ',
        'try_to_be_mindful' => 'Gereria kũmenya mũthenya ũcio!',
        'add_expenses_patterns' => 'Ongea maundu wona mũthiĩre wa maundu ma mũthenya!',
        'add_some_expenses' => 'Ongea maundu wona ũmenyo!',
        'transaction_history' => 'Mũhĩrĩga wa Miamala',
        'view_all_transactions' => 'Rora miamala yaku yothe ya MPESA na Benki',
        'reference' => 'Rũrĩrĩrĩ',
        'status' => 'Hali',
        'synced' => 'Ithĩrĩirio',
        'pending' => 'Ikĩrĩa',
        'spending_insights' => 'Ũmenyo wa Maundu',
        'deep_dive_patterns' => 'Roria ũmenyo wa mbeca na AI',
        'ai_financial_advisor' => 'Mũthuri wa Mbeca wa AI',
        'daily_average' => 'Ũigana wa Mũthenya',
        'monthly_average' => 'Ũigana wa Mweri',
        'highest_expense' => 'Kĩndũ Gĩkũrũte Mwingĩ',
        'transaction_count' => 'Ũigana wa Miamala',
        'spending_patterns' => 'Mũthiĩre wa Maundu',
        'essential_vs_discretionary_breakdown' => 'Ũhoro wa Kĩrĩa Gĩkũrĩte na Kĩrĩa Gĩtamũkũrĩte',
        'expense_history' => 'Mũhĩrĩga wa Maundu',
        'view_manage_expenses' => 'Roria na thugunda maundu maku mothe',
        'all_expenses' => 'Maundu Mothe',
        'financial_reports' => 'Ripoti cia Mbeca',
        'generate_download_reports' => 'Umba na iga ripoti cia ũmenyo',
        'report_generator' => 'Kĩumbi kĩa Ripoti',
        'quick_reports' => 'Ripoti cia Hinya Hinya',
        'custom_date_range' => 'Mũthenya wa Wĩyathi',
        'start_date' => 'Mũthenya wa Kũambĩrĩria',
        'end_date' => 'Mũthenya wa Kũrĩkia',
        'current_period_stats' => 'Ũhoro wa Kĩera Gĩkũ',
        'contact_admin' => 'Tũmira Mũthũngũri',
        'send_message_admin_desc' => 'Tuma ũhoro kũrĩ mũthũngũri wa teithio',
        'subject' => 'Mũhũthĩ',
        'message' => 'Ũhoro',
        'send_message' => 'Tuma Ũhoro',
        'upgrade_plan' => 'Thuthuria Mpango Waku',
        'upgrade_desc' => 'Wĩke wĩra wa mbere, ripoti itarĩ mũigana, na teithio rĩa mbere',
        'view_plans' => 'Rora Mipango',
        'category_distribution' => 'Mũigana wa Mathathi',
        'monthly_comparison' => 'Ũhoro wa Mweri',
        'expense_categories' => 'Mathathi ma Maundu',
        'manage_categories' => 'Thugunda mathathi maku',
        'total_spent' => 'Ũigana Wothe',
        'percentage' => 'Ũigana'
    ],
    
    'luo' => [], // Add all keys with Luo translations
    'luh' => [], // Add all keys with Luhya translations
    // ... continue for all languages
];

// Get translated text
function t($key, $lang = null) {
    global $translations, $current_lang;
    $lang = $lang ?? $current_lang;
    
    if (isset($translations[$lang][$key])) {
        return $translations[$lang][$key];
    } elseif (isset($translations['en'][$key])) {
        return $translations['en'][$key];
    }
    return $key;
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Initialize default values to prevent undefined variable warnings
$monthly_income = 0;
$day_names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

// Fetch user details with trial information
$userQuery = "SELECT u.*, r.role_name, t.tier_name, t.price,
              DATEDIFF(u.trial_end, CURDATE()) as trial_days_left,
              CASE 
                WHEN u.trial_end >= CURDATE() THEN 'active'
                ELSE 'expired'
              END as trial_status
              FROM users u
              JOIN roles r ON u.role_id = r.role_id
              JOIN subscription_tiers t ON u.tier_id = t.tier_id
              WHERE u.user_id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userResult = $stmt->get_result();

if ($userResult && mysqli_num_rows($userResult) == 1) {
    $user = mysqli_fetch_assoc($userResult);
} else {
    // fallback in case user not found
    $user = [
        'user_id' => $user_id,
        'username' => 'User Name',
        'email' => 'user@example.com',
        'profile_image' => 'images/default-avatar.png',
        'tier_name' => 'TRIAL',
        'trial_days_left' => 30,
        'trial_status' => 'active'
    ];
}

// Get Gravatar image based on email
function getGravatarUrl($email, $size = 80) {
    $hash = md5(strtolower(trim($email)));
    return "https://www.gravatar.com/avatar/$hash?s=$size&d=mp";
}

// Check and create necessary tables
$tables = [
    'user_budgets' => "CREATE TABLE IF NOT EXISTS user_budgets (
        budget_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        monthly_income DECIMAL(12,2) DEFAULT 0,
        monthly_budget DECIMAL(12,2) DEFAULT 0,
        alert_threshold INT DEFAULT 80,
        budget_period DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, budget_period)
    )",
    'mpesa_tokens' => "CREATE TABLE IF NOT EXISTS mpesa_tokens (
        token_id INT AUTO_INCREMENT PRIMARY KEY,
        access_token TEXT NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (expires_at)
    )",
    'mpesa_transactions' => "CREATE TABLE IF NOT EXISTS mpesa_transactions (
        mpesa_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        transaction_id VARCHAR(50) UNIQUE NOT NULL,
        transaction_type VARCHAR(50),
        transaction_time DATETIME,
        amount DECIMAL(12,2),
        business_shortcode VARCHAR(20),
        bill_ref_number VARCHAR(50),
        invoice_number VARCHAR(50),
        phone_number VARCHAR(15),
        first_name VARCHAR(50),
        middle_name VARCHAR(50),
        last_name VARCHAR(50),
        account_balance DECIMAL(12,2),
        raw_response JSON,
        synced_to_expenses TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, transaction_time),
        INDEX (transaction_id),
        INDEX (synced_to_expenses)
    )",
    'user_mpesa_settings' => "CREATE TABLE IF NOT EXISTS user_mpesa_settings (
        setting_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        phone_number VARCHAR(15),
        auto_sync TINYINT DEFAULT 1,
        sync_frequency ENUM('hourly', 'daily', 'manual') DEFAULT 'daily',
        last_sync DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id)
    )",
    'admin_messages' => "CREATE TABLE IF NOT EXISTS admin_messages (
        message_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
        admin_reply TEXT,
        replied_at DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, status),
        INDEX (created_at)
    )",
    'complaints' => "CREATE TABLE IF NOT EXISTS complaints (
        complaint_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        description TEXT NOT NULL,
        status ENUM('PENDING','RESOLVED','REJECTED') DEFAULT 'PENDING',
        resolution TEXT,
        reviewed_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id),
        FOREIGN KEY (reviewed_by) REFERENCES users(user_id)
    )",
    'compliance_rules' => "CREATE TABLE IF NOT EXISTS compliance_rules (
        rule_id INT AUTO_INCREMENT PRIMARY KEY,
        regulator_id INT NOT NULL,
        rule_text TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (regulator_id) REFERENCES users(user_id)
    )",
    'user_settings' => "CREATE TABLE IF NOT EXISTS user_settings (
        setting_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        language VARCHAR(10) DEFAULT 'en',
        currency VARCHAR(10) DEFAULT 'KES',
        date_format VARCHAR(20) DEFAULT 'Y-m-d',
        timezone VARCHAR(50) DEFAULT 'Africa/Nairobi',
        notification_email TINYINT DEFAULT 1,
        notification_sms TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id)
    )",
    'user_payment_methods' => "CREATE TABLE IF NOT EXISTS user_payment_methods (
        method_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        method_type ENUM('MPESA', 'VISA', 'MASTERCARD', 'BANK') NOT NULL,
        account_number VARCHAR(50),
        account_name VARCHAR(100),
        is_default TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, is_default)
    )",
    'support_tickets' => "CREATE TABLE IF NOT EXISTS support_tickets (
        ticket_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
        priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
        admin_response TEXT,
        responded_at DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, status),
        INDEX (created_at)
    )",
    'ai_insights' => "CREATE TABLE IF NOT EXISTS ai_insights (
        insight_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        insight_type VARCHAR(50),
        title VARCHAR(255),
        description TEXT,
        action_required TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX (user_id, created_at)
    )"
];

foreach ($tables as $tableName => $createSQL) {
    $checkTable = $conn->query("SHOW TABLES LIKE '$tableName'");
    if ($checkTable->num_rows == 0) {
        $conn->query($createSQL);
    }
}

// Get user's monthly income and budget settings
$budgetQuery = "SELECT monthly_income, monthly_budget, alert_threshold 
                FROM user_budgets 
                WHERE user_id = ? AND budget_period >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($budgetQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$budgetResult = $stmt->get_result();
$budget = $budgetResult->fetch_assoc();

$monthly_income = $budget['monthly_income'] ?? 0;
$monthly_budget = $budget['monthly_budget'] ?? 0;
$alert_threshold = $budget['alert_threshold'] ?? 80;

// Get user's M-PESA settings
$mpesaSettingsQuery = "SELECT * FROM user_mpesa_settings WHERE user_id = ?";
$stmt = $conn->prepare($mpesaSettingsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mpesaSettingsResult = $stmt->get_result();
$mpesaSettings = $mpesaSettingsResult->fetch_assoc();

$mpesa_phone = $mpesaSettings['phone_number'] ?? '';
$mpesa_auto_sync = $mpesaSettings['auto_sync'] ?? 1;
$mpesa_frequency = $mpesaSettings['sync_frequency'] ?? 'daily';

// Get user's general settings
$settingsQuery = "SELECT * FROM user_settings WHERE user_id = ?";
$stmt = $conn->prepare($settingsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$settingsResult = $stmt->get_result();
$userSettings = $settingsResult->fetch_assoc();

$user_language = $userSettings['language'] ?? 'en';
$user_currency = $userSettings['currency'] ?? 'KES';
$user_date_format = $userSettings['date_format'] ?? 'Y-m-d';
$user_timezone = $userSettings['timezone'] ?? 'Africa/Nairobi';
$notification_email = $userSettings['notification_email'] ?? 1;
$notification_sms = $userSettings['notification_sms'] ?? 0;

// Get user's payment methods
$paymentMethodsQuery = "SELECT * FROM user_payment_methods WHERE user_id = ? ORDER BY is_default DESC";
$stmt = $conn->prepare($paymentMethodsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$paymentMethodsResult = $stmt->get_result();

// Get user's complaints
$complaintsQuery = "SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($complaintsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$complaintsResult = $stmt->get_result();

// Get compliance rules
$complianceQuery = "SELECT * FROM compliance_rules ORDER BY created_at DESC";
$complianceResult = $conn->query($complianceQuery);

// Get admin replies to messages
$adminRepliesQuery = "SELECT * FROM admin_messages WHERE user_id = ? AND admin_reply IS NOT NULL ORDER BY replied_at DESC";
$stmt = $conn->prepare($adminRepliesQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$adminRepliesResult = $stmt->get_result();

// Get support tickets
$supportTicketsQuery = "SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($supportTicketsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$supportTicketsResult = $stmt->get_result();

// Fetch expenses with category details
$expensesQuery = "
SELECT e.expense_id,
       e.amount,
       e.description,
       e.expense_date,
       e.receipt,
       e.source,
       c.name AS category,
       c.category_id
FROM expenses e
JOIN categories c ON e.category_id = c.category_id
WHERE e.user_id = ?
ORDER BY e.expense_date DESC
LIMIT 50";
$stmt = $conn->prepare($expensesQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$expensesResult = $stmt->get_result();

// Fetch transactions (MPESA & BANK)
$transactionsQuery = "
SELECT * FROM transactions 
WHERE user_id = ? 
ORDER BY transaction_date DESC 
LIMIT 50";
$stmt = $conn->prepare($transactionsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$transactionsResult = $stmt->get_result();

// Calculate comprehensive statistics
$statsQuery = "SELECT 
    COALESCE(SUM(amount), 0) AS total_expenses,
    COALESCE(SUM(CASE WHEN DATE(expense_date) = CURDATE() THEN amount ELSE 0 END), 0) AS daily_expenses,
    COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURDATE()) 
        AND YEAR(expense_date) = YEAR(CURDATE()) 
        THEN amount ELSE 0 END), 0) AS monthly_expenses,
    COALESCE(SUM(CASE WHEN YEAR(expense_date) = YEAR(CURDATE()) 
        THEN amount ELSE 0 END), 0) AS yearly_expenses,
    COALESCE(MAX(amount), 0) AS highest_expense,
    COALESCE(AVG(amount), 0) AS average_expense,
    COUNT(*) AS total_transactions,
    COALESCE(SUM(CASE WHEN c.name IN ('Rent/Mortgage', 'Electricity', 'Water', 'Internet', 'Groceries', 'Healthcare')
        THEN e.amount ELSE 0 END), 0) AS essential_spending,
    COALESCE(SUM(CASE WHEN c.name IN ('Restaurants', 'Entertainment', 'Travel', 'Shopping', 'Gaming')
        THEN e.amount ELSE 0 END), 0) AS discretionary_spending
FROM expenses e
LEFT JOIN categories c ON e.category_id = c.category_id
WHERE e.user_id = ?";
$stmt = $conn->prepare($statsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$statsResult = $stmt->get_result();
$stats = $statsResult->fetch_assoc();

// Calculate budget health
$budget_used_percent = $monthly_budget > 0 ? ($stats['monthly_expenses'] / $monthly_budget) * 100 : 0;
$savings_rate = $monthly_income > 0 ? (($monthly_income - $stats['monthly_expenses']) / $monthly_income) * 100 : 0;

// Get category breakdown for pie chart
$categoryQuery = "
SELECT c.name AS category, 
       COALESCE(SUM(e.amount), 0) AS total
FROM categories c
LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ?
GROUP BY c.category_id
HAVING total > 0
ORDER BY total DESC";
$stmt = $conn->prepare($categoryQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$categoryResult = $stmt->get_result();

$pieLabels = [];
$pieData = [];
while($row = $categoryResult->fetch_assoc()) {
    $pieLabels[] = $row['category'];
    $pieData[] = $row['total'];
}

// Get daily trend for last 30 days
$trendQuery = "
SELECT DATE(expense_date) as date,
       COALESCE(SUM(amount), 0) as daily_total,
       COUNT(*) as transaction_count
FROM expenses
WHERE user_id = ? 
  AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DATE(expense_date)
ORDER BY date ASC";
$stmt = $conn->prepare($trendQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$trendResult = $stmt->get_result();

$trend_labels = [];
$trend_data = [];
$trend_counts = [];

while($row = $trendResult->fetch_assoc()) {
    $trend_labels[] = date('M d', strtotime($row['date']));
    $trend_data[] = $row['daily_total'];
    $trend_counts[] = $row['transaction_count'];
}

$monthlyComparisonQuery = "
SELECT 
    MONTH(expense_date) as month,
    YEAR(expense_date) as year,
    COALESCE(SUM(amount), 0) as total
FROM expenses
WHERE user_id = ? 
    AND YEAR(expense_date) = YEAR(CURDATE())
GROUP BY YEAR(expense_date), MONTH(expense_date)
ORDER BY month ASC";
$stmt = $conn->prepare($monthlyComparisonQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$monthlyComparisonResult = $stmt->get_result();

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$monthlyData = array_fill(0, 12, 0);
while($row = $monthlyComparisonResult->fetch_assoc()) {
    $monthlyData[$row['month'] - 1] = $row['total'];
}

// Get weekly data for the last 4 weeks
$weeklyQuery = "
SELECT 
    WEEK(expense_date, 1) as week_num,
    COALESCE(SUM(amount), 0) as total,
    COUNT(*) as count
FROM expenses
WHERE user_id = ? 
    AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 4 WEEK)
GROUP BY WEEK(expense_date, 1)
ORDER BY week_num ASC";
$stmt = $conn->prepare($weeklyQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$weeklyResult = $stmt->get_result();

$weekly_labels = [];
$weekly_data = [];
while($row = $weeklyResult->fetch_assoc()) {
    $weekly_labels[] = 'Week ' . $row['week_num'];
    $weekly_data[] = $row['total'];
}

// Get top 5 categories
$topCategoriesQuery = "
SELECT c.name as category, COALESCE(SUM(e.amount), 0) as total
FROM categories c
LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ?
GROUP BY c.category_id
HAVING total > 0
ORDER BY total DESC
LIMIT 5";
$stmt = $conn->prepare($topCategoriesQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$topCategoriesResult = $stmt->get_result();

$topCategoryLabels = [];
$topCategoryData = [];
while($row = $topCategoriesResult->fetch_assoc()) {
    $topCategoryLabels[] = $row['category'];
    $topCategoryData[] = $row['total'];
}

// Get spending insights by day of week
$insightsQuery = "
SELECT 
    DAYOFWEEK(expense_date) as day_num,
    AVG(amount) as avg_spend,
    COUNT(*) as frequency
FROM expenses
WHERE user_id = ?
GROUP BY DAYOFWEEK(expense_date)
ORDER BY day_num";
$stmt = $conn->prepare($insightsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$insightsResult = $stmt->get_result();

$day_names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$day_spending = array_fill(0, 7, 0);

while($row = $insightsResult->fetch_assoc()) {
    $day_index = $row['day_num'] - 1;
    if($day_index >= 0 && $day_index < 7) {
        $day_spending[$day_index] = $row['avg_spend'];
    }
}

// AI Insights Generation
function generateAIInsights($conn, $user_id, $stats, $monthly_budget, $budget_used_percent, $savings_rate, $day_spending, $pieLabels, $pieData) {
    global $monthly_income, $day_names;  
    $insights = [];
    
    // Budget Alert
    if ($monthly_budget > 0 && $budget_used_percent > 80) {
        $insights[] = [
            'type' => 'warning',
            'icon' => 'fas fa-exclamation-triangle',
            'title' => 'Budget Alert!',
            'description' => "You've used {$budget_used_percent}% of your monthly budget. Consider reducing discretionary spending.",
            'action' => 'Review your spending patterns'
        ];
    } elseif ($monthly_budget > 0 && $budget_used_percent < 30 && $stats['monthly_expenses'] > 0) {
        $insights[] = [
            'type' => 'success',
            'icon' => 'fas fa-smile',
            'title' => 'Great Progress!',
            'description' => "You're only at {$budget_used_percent}% of your budget. Keep up the good work!",
            'action' => 'Consider increasing savings'
        ];
    }
    
    // Savings Rate Insight
    if ($savings_rate < 10 && $monthly_income > 0) {
        $insights[] = [
            'type' => 'warning',
            'icon' => 'fas fa-piggy-bank',
            'title' => 'Low Savings Rate',
            'description' => "Your savings rate is only {$savings_rate}%. Try to save at least 10-20% of your income.",
            'action' => 'Create a savings goal'
        ];
    } elseif ($savings_rate > 20 && $monthly_income > 0) {
        $insights[] = [
            'type' => 'success',
            'icon' => 'fas fa-chart-line',
            'title' => 'Excellent Savings!',
            'description' => "You're saving {$savings_rate}% of your income. This is great for financial security!",
            'action' => 'Consider investing your savings'
        ];
    }
    
    // Day of Week Pattern
    $max_day_index = array_search(max($day_spending), $day_spending);
    if ($max_day_index !== false && max($day_spending) > 0) {
        $insights[] = [
            'type' => 'info',
            'icon' => 'fas fa-calendar-day',
            'title' => 'Spending Pattern Detected',
            'description' => "You spend most on {$day_names[$max_day_index]}s. Consider planning your spending on that day.",
            'action' => 'Set a daily spending limit'
        ];
    }
    
    // Category Spending Insight
    if (!empty($pieLabels) && !empty($pieData)) {
        $highest_category = $pieLabels[0];
        $highest_amount = $pieData[0];
        $percentage = $stats['total_expenses'] > 0 ? round(($highest_amount / $stats['total_expenses']) * 100, 1) : 0;
        
        if ($percentage > 40) {
            $insights[] = [
                'type' => 'info',
                'icon' => 'fas fa-chart-pie',
                'title' => 'Category Concentration',
                'description' => "{$highest_category} accounts for {$percentage}% of your total spending. Consider diversifying or reducing in this category.",
                'action' => 'Review category spending'
            ];
        }
    }
    
    // Transaction Frequency
    if ($stats['total_transactions'] < 5 && $stats['monthly_expenses'] > 0) {
        $insights[] = [
            'type' => 'info',
            'icon' => 'fas fa-receipt',
            'title' => 'Track More Expenses',
            'description' => "You have only {$stats['total_transactions']} transactions. Adding more expenses will give better insights.",
            'action' => 'Add recent expenses'
        ];
    }
    
    // Daily Spending vs Average
    if ($stats['daily_expenses'] > $stats['average_expense'] * 2 && $stats['average_expense'] > 0) {
        $insights[] = [
            'type' => 'warning',
            'icon' => 'fas fa-fire',
            'title' => 'High Daily Spending',
            'description' => "Today's spending (KES " . number_format($stats['daily_expenses'], 2) . ") is double your average. Check for unusual purchases.",
            'action' => 'Review today\'s transactions'
        ];
    }
    
    // Essential vs Discretionary
    $essential_percent = $stats['total_expenses'] > 0 ? ($stats['essential_spending'] / $stats['total_expenses']) * 100 : 0;
    if ($essential_percent < 40 && $stats['total_expenses'] > 0) {
        $insights[] = [
            'type' => 'warning',
            'icon' => 'fas fa-coffee',
            'title' => 'High Discretionary Spending',
            'description' => "Only {$essential_percent}% of your spending is on essentials. Consider reducing non-essential purchases.",
            'action' => 'Create a budget for essentials'
        ];
    } elseif ($essential_percent > 80 && $stats['total_expenses'] > 0) {
        $insights[] = [
            'type' => 'success',
            'icon' => 'fas fa-heart',
            'title' => 'Focused on Essentials',
            'description' => "{$essential_percent}% of your spending is on essentials. Great financial discipline!",
            'action' => 'Reward yourself occasionally'
        ];
    }
    
    // Save insights to database
    $deleteOld = $conn->prepare("DELETE FROM ai_insights WHERE user_id = ? AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $deleteOld->bind_param("i", $user_id);
    $deleteOld->execute();
    
    foreach ($insights as $insight) {
        $stmt = $conn->prepare("INSERT INTO ai_insights (user_id, insight_type, title, description, action_required) VALUES (?, ?, ?, ?, ?)");
        $action_required = 1;
        $stmt->bind_param("isssi", $user_id, $insight['type'], $insight['title'], $insight['description'], $action_required);
        $stmt->execute();
    }
    
    return $insights;
}

// Get AI Insights
$aiInsights = generateAIInsights($conn, $user_id, $stats, $monthly_budget, $budget_used_percent, $savings_rate, $day_spending, $pieLabels, $pieData);

// Get stored AI insights from database
$storedInsightsQuery = "SELECT * FROM ai_insights WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $conn->prepare($storedInsightsQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$storedInsights = $stmt->get_result();

// Check for budget alerts
$alerts = [];
if ($monthly_budget > 0 && $budget_used_percent >= $alert_threshold) {
    $alerts[] = [
        'type' => 'warning',
        'message' => "You've used " . round($budget_used_percent) . "% of your monthly budget!"
    ];
}
if ($stats['daily_expenses'] > $stats['average_expense'] * 1.5 && $stats['average_expense'] > 0) {
    $alerts[] = [
        'type' => 'info',
        'message' => "Today's spending is higher than your average. Consider reviewing."
    ];
}

// Get notifications
$notificationQuery = "
SELECT * FROM notifications 
WHERE user_id = ?
ORDER BY created_at DESC
LIMIT 10";
$stmt = $conn->prepare($notificationQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notificationResult = $stmt->get_result();

$unreadQuery = "
SELECT COUNT(*) AS unread_count 
FROM notifications 
WHERE user_id = ? AND read_status = 0";
$stmt = $conn->prepare($unreadQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$unreadResult = $stmt->get_result();
$unread = $unreadResult->fetch_assoc()['unread_count'] ?? 0;

// Get categories for dropdown
$categoriesQuery = "SELECT category_id, name FROM categories ORDER BY name";
$categoriesResult = $conn->query($categoriesQuery);

// Ensure upload directory exists
$upload_dir = "uploads/receipts/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Function to get report data based on period
function getReportData($conn, $user_id, $start_date, $end_date) {
    $query = "SELECT 
        COUNT(*) as transaction_count,
        COALESCE(SUM(amount), 0) as total_amount,
        COALESCE(AVG(amount), 0) as average_amount,
        COALESCE(MAX(amount), 0) as max_amount,
        COALESCE(MIN(amount), 0) as min_amount,
        COALESCE(SUM(CASE WHEN source = 'MPESA' THEN amount ELSE 0 END), 0) as mpesa_total,
        COALESCE(SUM(CASE WHEN source = 'BANK' THEN amount ELSE 0 END), 0) as bank_total,
        COALESCE(SUM(CASE WHEN source = 'MANUAL' THEN amount ELSE 0 END), 0) as manual_total
    FROM expenses 
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Function to get category breakdown for reports
function getReportCategories($conn, $user_id, $start_date, $end_date) {
    $query = "SELECT 
        c.name as category,
        COALESCE(SUM(e.amount), 0) as total,
        COUNT(*) as count
    FROM categories c
    LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ? AND e.expense_date BETWEEN ? AND ?
    GROUP BY c.category_id
    HAVING total > 0
    ORDER BY total DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result();
}

// Function to get daily breakdown for reports
function getReportDaily($conn, $user_id, $start_date, $end_date) {
    $query = "SELECT 
        DATE(expense_date) as date,
        COALESCE(SUM(amount), 0) as daily_total,
        COUNT(*) as transaction_count
    FROM expenses
    WHERE user_id = ? AND expense_date BETWEEN ? AND ?
    GROUP BY DATE(expense_date)
    ORDER BY date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result();
}

// Get categories for dropdown
$categoriesQuery = "SELECT category_id, name FROM categories ORDER BY name";
$categoriesResult = $conn->query($categoriesQuery);

// Helper function to get category name
function getCategoryName($conn, $category_id) {
    $stmt = $conn->prepare("SELECT name FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['name'] ?? 'Unknown';
}

// Helper function for time ago
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $time);
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    // Clear any output that might have been generated before
    if (ob_get_level()) {
        ob_clean();
    }
    
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    // Check if user is still logged in for AJAX requests
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'redirect' => 'login.php', 'message' => 'Session expired']);
        exit();
    }

    
    $response = ['success' => false, 'message' => ''];
    
    switch($_POST['action']) {
        case 'add_expense':
            $category_id = intval($_POST['category_id']);
            $amount = floatval($_POST['amount']);
            $description = $conn->real_escape_string($_POST['description']);
            $expense_date = $_POST['expense_date'];
            
            $receipt_path = null;
            if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
                $target_dir = "uploads/receipts/";
                $file_extension = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
                $filename = time() . '_' . uniqid() . '.' . $file_extension;
                $receipt_path = $target_dir . $filename;
                
                if (move_uploaded_file($_FILES['receipt']['tmp_name'], $receipt_path)) {
                    $receipt_path = str_replace('\\', '/', $receipt_path);
                } else {
                    $receipt_path = null;
                }
            }
            
            $stmt = $conn->prepare("INSERT INTO expenses (user_id, category_id, amount, description, expense_date, receipt, source) VALUES (?, ?, ?, ?, ?, ?, 'MANUAL')");
            $stmt->bind_param("iidsss", $user_id, $category_id, $amount, $description, $expense_date, $receipt_path);
            
            if ($stmt->execute()) {
                if ($amount > $stats['average_expense'] * 2 && $stats['average_expense'] > 0) {
                    $notify_msg = "Large expense of KES " . number_format($amount, 2) . " recorded.";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $notify_msg);
                    $notify->execute();
                }
                
                $new_monthly = $stats['monthly_expenses'] + $amount;
                if ($monthly_budget > 0 && ($new_monthly / $monthly_budget * 100) >= $alert_threshold) {
                    $alert_msg = "You're approaching your monthly budget limit!";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $alert_msg);
                    $notify->execute();
                }
                
                logAdminAction($conn, $user_id, "ADD_EXPENSE", "Added expense: KES " . number_format($amount, 2) . " for " . $description);
                
                // Get updated totals
                $newStatsQuery = "SELECT COALESCE(SUM(amount), 0) as total_expenses, COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) as monthly_expenses FROM expenses WHERE user_id = ?";
                $stmt2 = $conn->prepare($newStatsQuery);
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $newStats = $stmt2->get_result()->fetch_assoc();
                
                $response['success'] = true;
                $response['message'] = 'Expense added successfully';
                $response['new_total'] = $newStats['total_expenses'];
                $response['new_monthly'] = $newStats['monthly_expenses'];
                $response['expense'] = [
                    'id' => $stmt->insert_id,
                    'date' => date('M d, Y', strtotime($expense_date)),
                    'category' => getCategoryName($conn, $category_id),
                    'description' => $description,
                    'amount' => number_format($amount, 2),
                    'source' => 'MANUAL'
                ];
            }
            break;
            
        case 'delete_expense':
            $expense_id = intval($_POST['expense_id']);
            
            $getExpense = $conn->prepare("SELECT amount, description, receipt FROM expenses WHERE expense_id = ? AND user_id = ?");
            $getExpense->bind_param("ii", $expense_id, $user_id);
            $getExpense->execute();
            $expenseData = $getExpense->get_result()->fetch_assoc();
            
            if ($expenseData['receipt'] && file_exists($expenseData['receipt'])) {
                unlink($expenseData['receipt']);
            }
            
            $stmt = $conn->prepare("DELETE FROM expenses WHERE expense_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $expense_id, $user_id);
            if ($stmt->execute()) {
                logAdminAction($conn, $user_id, "DELETE_EXPENSE", "Deleted expense: KES " . number_format($expenseData['amount'], 2) . " for " . $expenseData['description']);
                
                // Get updated totals
                $newStatsQuery = "SELECT COALESCE(SUM(amount), 0) as total_expenses, COALESCE(SUM(CASE WHEN MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE()) THEN amount ELSE 0 END), 0) as monthly_expenses FROM expenses WHERE user_id = ?";
                $stmt2 = $conn->prepare($newStatsQuery);
                $stmt2->bind_param("i", $user_id);
                $stmt2->execute();
                $newStats = $stmt2->get_result()->fetch_assoc();
                
                $response['success'] = true;
                $response['message'] = 'Expense deleted successfully';
                $response['new_total'] = $newStats['total_expenses'];
                $response['new_monthly'] = $newStats['monthly_expenses'];
            }
            break;
            
        case 'delete_account':
    error_log("Delete account attempt for user: $user_id");
    
    $password = $_POST['password'];
    
    // Get user password hash
    $passQuery = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $passQuery->bind_param("i", $user_id);
    $passQuery->execute();
    $passResult = $passQuery->get_result();
    $userData = $passResult->fetch_assoc();
    
    if (!$userData) {
        $response['message'] = 'User not found';
        echo json_encode($response);
        exit();
    }
    
    if (password_verify($password, $userData['password_hash'])) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            error_log("Password verified, deleting account for user: $user_id");
            
            // Log the deletion first
            logAdminAction($conn, $user_id, "DELETE_ACCOUNT", "User deleted their own account");
            
            // Delete user's data from all related tables (order matters due to foreign keys)
            $tables_to_clean = [
                'mpesa_transactions',
                'user_mpesa_settings',
                'user_payment_methods',
                'user_settings',
                'user_budgets',
                'support_tickets',
                'admin_messages',
                'ai_insights',
                'notifications',
                'expenses',
                'transactions',
                'complaints',
                'auth_sessions',
                'activity_logs',
                'audit_logs'
            ];
            
            foreach ($tables_to_clean as $table) {
                $deleteStmt = $conn->prepare("DELETE FROM $table WHERE user_id = ?");
                if ($deleteStmt) {
                    $deleteStmt->bind_param("i", $user_id);
                    $deleteStmt->execute();
                    $deleteStmt->close();
                    error_log("Deleted from $table for user: $user_id");
                }
            }
            
            // Finally delete the user
            $deleteStmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $deleteStmt->bind_param("i", $user_id);
            $deleteStmt->execute();
            $deleteStmt->close();
            
            // Commit transaction
            $conn->commit();
            
            error_log("User $user_id successfully deleted");
            
            // Destroy session
            session_destroy();
            
            $response['success'] = true;
            $response['message'] = 'Your account has been permanently deleted from our system. All your data has been removed.';
            $response['redirect'] = 'login.php';
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error deleting account: " . $e->getMessage());
            $response['message'] = 'Error deleting account: ' . $e->getMessage();
        }
    } else {
        error_log("Invalid password for user: $user_id");
        $response['message'] = 'Incorrect password. Please try again.';
    }
    break;
            
        case 'sync_transactions':
            $source = $_POST['source'];
            
            if ($source == 'MPESA') {
                // Include the mpesa_sync handler
                if (!file_exists('mpesa_sync.php')) {
                    $response['message'] = 'M-PESA sync handler not found';
                    break;
                }
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/mpesa_sync.php');
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'action' => 'sync_mpesa',
                    'phone_number' => $_POST['phone_number'] ?? $mpesa_phone
                ]));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                
                $result = curl_exec($ch);
                $curl_error = curl_error($ch);
                curl_close($ch);
                
                if ($curl_error) {
                    $response['message'] = 'CURL Error: ' . $curl_error;
                    break;
                }
                
                $response = json_decode($result, true);
                if (!$response) {
                    $response = ['success' => false, 'message' => 'Error syncing M-PESA: Invalid response'];
                }
            } else {
                // Bank sync code
                $sample_transactions = [
                    ['ref' => 'BANK' . rand(1000, 9999), 'amount' => rand(500, 5000)],
                    ['ref' => 'BANK' . rand(1000, 9999), 'amount' => rand(500, 5000)],
                    ['ref' => 'BANK' . rand(1000, 9999), 'amount' => rand(500, 5000)]
                ];
                
                $success_count = 0;
                foreach ($sample_transactions as $trans) {
                    $reference = $trans['ref'];
                    $amount = $trans['amount'];
                    $transaction_date = date('Y-m-d H:i:s', strtotime('-' . rand(1, 10) . ' minutes'));
                    
                    $stmt = $conn->prepare("INSERT INTO transactions (user_id, reference_code, amount, transaction_date, source, synced) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmt->bind_param("isiss", $user_id, $reference, $amount, $transaction_date, $source);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    }
                }
                
                if ($success_count > 0) {
                    $notify_msg = "$success_count new $source transactions synced.";
                    $notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $notify->bind_param("is", $user_id, $notify_msg);
                    $notify->execute();
                    
                    $response['success'] = true;
                    $response['message'] = "$success_count $source transactions synced successfully";
                    $response['reload'] = true;
                } else {
                    $response['message'] = 'No new transactions found';
                }
            }
            break;
            
        case 'export_pdf':
    // Clear any output buffers before generating PDF
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $tcpdf_paths = [
        dirname(__FILE__) . '/TCPDF/TCPDF-main/tcpdf.php',
        dirname(__FILE__) . '/TCPDF/TCPDF-main/tcpdf_include.php',
        dirname(__FILE__) . '/TCPDF/tcpdf.php',
        dirname(__FILE__) . '/tcpdf/tcpdf.php'
    ];
    
    $tcpdf_found = false;
    $tcpdf_file = null;
    foreach ($tcpdf_paths as $path) {
        if (file_exists($path)) {
            $tcpdf_file = $path;
            $tcpdf_found = true;
            break;
        }
    }
    
    if (!$tcpdf_found) {
        $response['message'] = 'TCPDF library not found. Please check installation.';
        echo json_encode($response);
        exit();
    }
    
    require_once($tcpdf_file);
    
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator('ExpenseTrack Pro');
    $pdf->SetAuthor($user['username']);
    $pdf->SetTitle('Expense Report - ' . date('Y-m-d'));
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->AddPage();
    
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->Cell(0, 20, 'Expense Report', 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(0, 10, 'User: ' . $user['username'], 0, 1);
    $pdf->Cell(0, 10, 'Email: ' . $user['email'], 0, 1);
    $pdf->Cell(0, 10, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1);
    $pdf->Ln(10);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Summary', 0, 1);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(0, 8, 'Total Expenses: KES ' . number_format($stats['total_expenses'], 2), 0, 1);
    $pdf->Cell(0, 8, 'Monthly Expenses: KES ' . number_format($stats['monthly_expenses'], 2), 0, 1);
    $pdf->Cell(0, 8, 'Average Expense: KES ' . number_format($stats['average_expense'], 2), 0, 1);
    $pdf->Cell(0, 8, 'Total Transactions: ' . $stats['total_transactions'], 0, 1);
    $pdf->Ln(10);
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Expense Details', 0, 1);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(40, 8, 'Date', 1, 0, 'C', true);
    $pdf->Cell(50, 8, 'Category', 1, 0, 'C', true);
    $pdf->Cell(60, 8, 'Description', 1, 0, 'C', true);
    $pdf->Cell(40, 8, 'Amount', 1, 1, 'C', true);
    
    $pdf->SetFont('helvetica', '', 9);
    mysqli_data_seek($expensesResult, 0);
    while($exp = mysqli_fetch_assoc($expensesResult)) {
        $pdf->Cell(40, 7, date('Y-m-d', strtotime($exp['expense_date'])), 1);
        $pdf->Cell(50, 7, $exp['category'], 1);
        $pdf->Cell(60, 7, substr($exp['description'], 0, 30), 1);
        $pdf->Cell(40, 7, 'KES ' . number_format($exp['amount'], 2), 1, 1, 'R');
    }
    
    $pdfContent = $pdf->Output('expense_report.pdf', 'S');
    
    $response['success'] = true;
    $response['pdf'] = base64_encode($pdfContent);
    break;
            
        case 'export_csv':
            $filename = 'expenses_' . date('Y-m-d') . '.csv';
            
            $output = fopen('php://temp', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, ['Date', 'Category', 'Description', 'Amount (KES)', 'Source']);
            
            mysqli_data_seek($expensesResult, 0);
            while($exp = mysqli_fetch_assoc($expensesResult)) {
                fputcsv($output, [
                    $exp['expense_date'],
                    $exp['category'],
                    $exp['description'],
                    $exp['amount'],
                    $exp['source']
                ]);
            }
            
            rewind($output);
            $csv = stream_get_contents($output);
            fclose($output);
            
            $response['success'] = true;
            $response['csv'] = base64_encode($csv);
            $response['filename'] = $filename;
            break;
            
        case 'mark_notification_read':
            $notif_id = intval($_POST['notification_id']);
            $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE notification_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $notif_id, $user_id);
            $stmt->execute();
            $response['success'] = true;
            break;
            
        case 'mark_all_notifications_read':
            $stmt = $conn->prepare("UPDATE notifications SET read_status = 1 WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $response['success'] = true;
            $response['message'] = 'All notifications marked as read';
            $response['reload'] = true;
            break;
            
        case 'update_budget':
            $monthly_income = floatval($_POST['monthly_income']);
            $monthly_budget = floatval($_POST['monthly_budget']);
            $alert_threshold = intval($_POST['alert_threshold']);
            $budget_period = date('Y-m-01');
            
            $checkBudget = $conn->prepare("SELECT budget_id FROM user_budgets WHERE user_id = ? AND budget_period = ?");
            $checkBudget->bind_param("is", $user_id, $budget_period);
            $checkBudget->execute();
            $existing = $checkBudget->get_result();
            
            if ($existing->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE user_budgets SET monthly_income = ?, monthly_budget = ?, alert_threshold = ? WHERE user_id = ? AND budget_period = ?");
                $stmt->bind_param("ddiis", $monthly_income, $monthly_budget, $alert_threshold, $user_id, $budget_period);
            } else {
                $stmt = $conn->prepare("INSERT INTO user_budgets (user_id, monthly_income, monthly_budget, alert_threshold, budget_period) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iddis", $user_id, $monthly_income, $monthly_budget, $alert_threshold, $budget_period);
            }
            
            if ($stmt->execute()) {
                logAdminAction($conn, $user_id, "UPDATE_BUDGET", "Updated budget: Income KES $monthly_income, Budget KES $monthly_budget");
                
                $response['success'] = true;
                $response['message'] = 'Budget updated successfully';
                $response['new_income'] = $monthly_income;
                $response['new_budget'] = $monthly_budget;
            }
            break;
            
        case 'update_mpesa_settings':
            $phone = $_POST['phone_number'] ?? '';
            $auto_sync = isset($_POST['auto_sync']) ? intval($_POST['auto_sync']) : 1;
            $frequency = $_POST['sync_frequency'] ?? 'daily';
            
            // Check if settings exist
            $checkSettings = $conn->prepare("SELECT setting_id FROM user_mpesa_settings WHERE user_id = ?");
            $checkSettings->bind_param("i", $user_id);
            $checkSettings->execute();
            $exists = $checkSettings->get_result()->fetch_assoc();
            
            if ($exists) {
                $updateQuery = "UPDATE user_mpesa_settings SET phone_number = ?, auto_sync = ?, sync_frequency = ? WHERE user_id = ?";
                $stmt = $conn->prepare($updateQuery);
                $stmt->bind_param("sisi", $phone, $auto_sync, $frequency, $user_id);
            } else {
                $insertQuery = "INSERT INTO user_mpesa_settings (user_id, phone_number, auto_sync, sync_frequency) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                $stmt->bind_param("isis", $user_id, $phone, $auto_sync, $frequency);
            }
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'M-PESA settings updated';
                $response['phone'] = $phone;
            } else {
                $response['message'] = 'Error updating settings';
            }
            break;
            
        case 'send_admin_message':
            $subject = $conn->real_escape_string($_POST['subject']);
            $message = $conn->real_escape_string($_POST['message']);
            
            $stmt = $conn->prepare("INSERT INTO admin_messages (user_id, subject, message) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $subject, $message);
            
            if ($stmt->execute()) {
                // Create notification for admin
                $admin_notify = "New message from {$user['username']}: $subject";
                // You can insert into admin_notifications table if you have one
                
                $response['success'] = true;
                $response['message'] = 'Message sent to admin successfully';
            } else {
                $response['message'] = 'Error sending message';
            }
            break;

            case 'generate_report':
    // Clear output buffers for PDF/CSV
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $period = $_POST['period'];
    $format = $_POST['format'];
    
    // Set date range based on period
    $end_date = date('Y-m-d');
    switch($period) {
        case 'weekly':
            $start_date = date('Y-m-d', strtotime('-7 days'));
            $period_name = 'Weekly Report';
            break;
        case 'monthly':
            $start_date = date('Y-m-01');
            $period_name = 'Monthly Report';
            break;
        case 'yearly':
            $start_date = date('Y-01-01');
            $period_name = 'Yearly Report';
            break;
        case 'custom':
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $period_name = 'Custom Report';
            break;
        default:
            $start_date = date('Y-m-01');
            $period_name = 'Monthly Report';
    }
    
    // Get report data
    $report_summary = getReportData($conn, $user_id, $start_date, $end_date);
    $categories = getReportCategories($conn, $user_id, $start_date, $end_date);
    $daily_data = getReportDaily($conn, $user_id, $start_date, $end_date);
    
    if ($format == 'pdf') {
        // Check multiple possible TCPDF paths
        $tcpdf_paths = [
            dirname(__FILE__) . '/TCPDF/TCPDF-main/tcpdf.php',
            dirname(__FILE__) . '/TCPDF/TCPDF-main/tcpdf_include.php',
            dirname(__FILE__) . '/TCPDF/tcpdf.php',
            dirname(__FILE__) . '/tcpdf/tcpdf.php'
        ];
        
        $tcpdf_found = false;
        foreach ($tcpdf_paths as $path) {
            if (file_exists($path)) {
                require_once($path);
                $tcpdf_found = true;
                break;
            }
        }
        
        if (!$tcpdf_found) {
            $response['message'] = 'TCPDF library not found. Please ensure TCPDF is installed.';
            echo json_encode($response);
            exit();
        }
        
        // Create new PDF document
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('ExpenseTrack Pro');
        $pdf->SetAuthor($user['username']);
        $pdf->SetTitle($period_name . ' - ' . date('Y-m-d'));
        $pdf->SetSubject('Expense Report');
        
        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set margins
        $pdf->SetMargins(15, 15, 15);
        
        // Add a page
        $pdf->AddPage();
        
        // Title
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->Cell(0, 15, $period_name, 0, 1, 'C');
        $pdf->Ln(3);
        
        // Date Range
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 8, 'Period: ' . date('M d, Y', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date)), 0, 1, 'C');
        $pdf->Ln(8);
        
        // User Info
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, 'Generated by: ' . $user['username'], 0, 1);
        $pdf->Cell(0, 6, 'Email: ' . $user['email'], 0, 1);
        $pdf->Cell(0, 6, 'Generated on: ' . date('Y-m-d H:i:s'), 0, 1);
        $pdf->Ln(10);
        
        // Summary Section
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Summary', 0, 1);
        
        // Summary Table
        $pdf->SetFillColor(240, 248, 255);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(90, 10, 'Metric', 1, 0, 'L', true);
        $pdf->Cell(90, 10, 'Value', 1, 1, 'L', true);
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(90, 8, 'Total Transactions', 1);
        $pdf->Cell(90, 8, number_format($report_summary['transaction_count']), 1, 1);
        
        $pdf->Cell(90, 8, 'Total Amount', 1);
        $pdf->Cell(90, 8, 'KES ' . number_format($report_summary['total_amount'], 2), 1, 1);
        
        $pdf->Cell(90, 8, 'Average Amount', 1);
        $pdf->Cell(90, 8, 'KES ' . number_format($report_summary['average_amount'], 2), 1, 1);
        
        $pdf->Cell(90, 8, 'Highest Expense', 1);
        $pdf->Cell(90, 8, 'KES ' . number_format($report_summary['max_amount'], 2), 1, 1);
        
        $pdf->Cell(90, 8, 'Lowest Expense', 1);
        $pdf->Cell(90, 8, 'KES ' . number_format($report_summary['min_amount'], 2), 1, 1);
        
        $pdf->Ln(8);
        
        // Payment Methods Section
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Payment Methods', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        $pdf->SetFillColor(250, 250, 250);
        $pdf->Cell(60, 8, 'Method', 1, 0, 'L', true);
        $pdf->Cell(60, 8, 'Total Amount', 1, 1, 'L', true);
        
        $pdf->Cell(60, 7, 'MPESA', 1);
        $pdf->Cell(60, 7, 'KES ' . number_format($report_summary['mpesa_total'], 2), 1, 1);
        
        $pdf->Cell(60, 7, 'Bank', 1);
        $pdf->Cell(60, 7, 'KES ' . number_format($report_summary['bank_total'], 2), 1, 1);
        
        $pdf->Cell(60, 7, 'Manual', 1);
        $pdf->Cell(60, 7, 'KES ' . number_format($report_summary['manual_total'], 2), 1, 1);
        
        $pdf->Ln(8);
        
        // Category Breakdown Section
        if ($categories && $categories->num_rows > 0) {
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, 'Category Breakdown', 0, 1);
            
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(240, 248, 255);
            $pdf->Cell(80, 8, 'Category', 1, 0, 'L', true);
            $pdf->Cell(55, 8, 'Amount', 1, 0, 'R', true);
            $pdf->Cell(55, 8, 'Transactions', 1, 1, 'R', true);
            
            $pdf->SetFont('helvetica', '', 9);
            mysqli_data_seek($categories, 0);
            while($cat = $categories->fetch_assoc()) {
                $pdf->Cell(80, 7, $cat['category'], 1);
                $pdf->Cell(55, 7, 'KES ' . number_format($cat['total'], 2), 1, 0, 'R');
                $pdf->Cell(55, 7, $cat['count'], 1, 1, 'R');
            }
            $pdf->Ln(8);
        }
        
        // Daily Breakdown Section
        if ($daily_data && $daily_data->num_rows > 0) {
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, 'Daily Breakdown', 0, 1);
            
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(240, 248, 255);
            $pdf->Cell(50, 8, 'Date', 1, 0, 'L', true);
            $pdf->Cell(70, 8, 'Amount', 1, 0, 'R', true);
            $pdf->Cell(70, 8, 'Transactions', 1, 1, 'R', true);
            
            $pdf->SetFont('helvetica', '', 8);
            mysqli_data_seek($daily_data, 0);
            $row_count = 0;
            while($day = $daily_data->fetch_assoc()) {
                $pdf->Cell(50, 6, date('Y-m-d', strtotime($day['date'])), 1);
                $pdf->Cell(70, 6, 'KES ' . number_format($day['daily_total'], 2), 1, 0, 'R');
                $pdf->Cell(70, 6, $day['transaction_count'], 1, 1, 'R');
                $row_count++;
                
                if ($row_count >= 25) {
                    $pdf->AddPage();
                    $pdf->SetFont('helvetica', 'B', 12);
                    $pdf->Cell(0, 10, 'Daily Breakdown (Continued)', 0, 1);
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->SetFillColor(240, 248, 255);
                    $pdf->Cell(50, 8, 'Date', 1, 0, 'L', true);
                    $pdf->Cell(70, 8, 'Amount', 1, 0, 'R', true);
                    $pdf->Cell(70, 8, 'Transactions', 1, 1, 'R', true);
                    $pdf->SetFont('helvetica', '', 8);
                    $row_count = 0;
                }
            }
        }
        
        // Output PDF
        $pdfContent = $pdf->Output('expense_report.pdf', 'S');
        
        $response['success'] = true;
        $response['pdf'] = base64_encode($pdfContent);
        $response['filename'] = strtolower(str_replace(' ', '_', $period_name)) . '_' . date('Y-m-d') . '.pdf';
        
    } elseif ($format == 'csv') {
        // CSV generation code
        $filename = strtolower(str_replace(' ', '_', $period_name)) . '_' . date('Y-m-d') . '.csv';
        
        $output = fopen('php://temp', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Header
        fputcsv($output, ['EXPENSE REPORT', $period_name]);
        fputcsv($output, ['Period', date('M d, Y', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date))]);
        fputcsv($output, []);
        fputcsv($output, ['Generated by', $user['username']]);
        fputcsv($output, ['Generated on', date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        
        // Summary
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Transactions', $report_summary['transaction_count']]);
        fputcsv($output, ['Total Amount', 'KES ' . number_format($report_summary['total_amount'], 2)]);
        fputcsv($output, ['Average Amount', 'KES ' . number_format($report_summary['average_amount'], 2)]);
        fputcsv($output, ['Highest Expense', 'KES ' . number_format($report_summary['max_amount'], 2)]);
        fputcsv($output, ['Lowest Expense', 'KES ' . number_format($report_summary['min_amount'], 2)]);
        fputcsv($output, []);
        
        // Payment Methods
        fputcsv($output, ['PAYMENT METHODS']);
        fputcsv($output, ['MPESA Total', 'KES ' . number_format($report_summary['mpesa_total'], 2)]);
        fputcsv($output, ['Bank Total', 'KES ' . number_format($report_summary['bank_total'], 2)]);
        fputcsv($output, ['Manual Total', 'KES ' . number_format($report_summary['manual_total'], 2)]);
        fputcsv($output, []);
        
        // Category Breakdown
        fputcsv($output, ['CATEGORY BREAKDOWN']);
        fputcsv($output, ['Category', 'Amount', 'Transactions']);
        
        mysqli_data_seek($categories, 0);
        while($cat = $categories->fetch_assoc()) {
            fputcsv($output, [
                $cat['category'],
                'KES ' . number_format($cat['total'], 2),
                $cat['count']
            ]);
        }
        fputcsv($output, []);
        
        // Daily Breakdown
        fputcsv($output, ['DAILY BREAKDOWN']);
        fputcsv($output, ['Date', 'Amount', 'Transactions']);
        
        mysqli_data_seek($daily_data, 0);
        while($day = $daily_data->fetch_assoc()) {
            fputcsv($output, [
                date('Y-m-d', strtotime($day['date'])),
                'KES ' . number_format($day['daily_total'], 2),
                $day['transaction_count']
            ]);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        $response['success'] = true;
        $response['csv'] = base64_encode($csv);
        $response['filename'] = $filename;
    }
    break;
            
        case 'update_user_settings':
            $language = $_POST['language'] ?? 'en';
            $currency = $_POST['currency'] ?? 'KES';
            $date_format = $_POST['date_format'] ?? 'Y-m-d';
            $timezone = $_POST['timezone'] ?? 'Africa/Nairobi';
            $notification_email = isset($_POST['notification_email']) ? 1 : 0;
            $notification_sms = isset($_POST['notification_sms']) ? 1 : 0;
            
            // Check if settings exist
            $checkSettings = $conn->prepare("SELECT setting_id FROM user_settings WHERE user_id = ?");
            $checkSettings->bind_param("i", $user_id);
            $checkSettings->execute();
            $exists = $checkSettings->get_result()->fetch_assoc();
            
            if ($exists) {
                $updateQuery = "UPDATE user_settings SET language = ?, currency = ?, date_format = ?, timezone = ?, notification_email = ?, notification_sms = ? WHERE user_id = ?";
                $stmt = $conn->prepare($updateQuery);
                $stmt->bind_param("ssssiii", $language, $currency, $date_format, $timezone, $notification_email, $notification_sms, $user_id);
            } else {
                $insertQuery = "INSERT INTO user_settings (user_id, language, currency, date_format, timezone, notification_email, notification_sms) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                $stmt->bind_param("issssii", $user_id, $language, $currency, $date_format, $timezone, $notification_email, $notification_sms);
            }
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Settings updated successfully';
            } else {
                $response['message'] = 'Error updating settings';
            }
            break;
            
        case 'add_payment_method':
            $method_type = $_POST['method_type'];
            $account_number = $_POST['account_number'];
            $account_name = $_POST['account_name'];
            $is_default = isset($_POST['is_default']) ? 1 : 0;
            
            // If setting as default, remove default from others
            if ($is_default) {
                $conn->query("UPDATE user_payment_methods SET is_default = 0 WHERE user_id = $user_id");
            }
            
            $insertQuery = "INSERT INTO user_payment_methods (user_id, method_type, account_number, account_name, is_default) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("isssi", $user_id, $method_type, $account_number, $account_name, $is_default);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Payment method added successfully';
            } else {
                $response['message'] = 'Error adding payment method';
            }
            break;
            
        case 'delete_payment_method':
            $method_id = intval($_POST['method_id']);
            
            $deleteQuery = "DELETE FROM user_payment_methods WHERE method_id = ? AND user_id = ?";
            $stmt = $conn->prepare($deleteQuery);
            $stmt->bind_param("ii", $method_id, $user_id);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Payment method deleted successfully';
            } else {
                $response['message'] = 'Error deleting payment method';
            }
            break;
            
        case 'send_complaint':
            $description = $conn->real_escape_string($_POST['description']);
            
            $insertQuery = "INSERT INTO complaints (user_id, description) VALUES (?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("is", $user_id, $description);
            
            if ($stmt->execute()) {
                // Notify admin
                $admin_notify = "New complaint from {$user['username']}";
                $response['success'] = true;
                $response['message'] = 'Complaint submitted successfully';
            } else {
                $response['message'] = 'Error submitting complaint';
            }
            break;
            
        case 'submit_support_ticket':
            $subject = $conn->real_escape_string($_POST['subject']);
            $message = $conn->real_escape_string($_POST['message']);
            $priority = $_POST['priority'] ?? 'medium';
            
            $insertQuery = "INSERT INTO support_tickets (user_id, subject, message, priority) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("isss", $user_id, $subject, $message, $priority);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Support ticket submitted successfully';
            } else {
                $response['message'] = 'Error submitting support ticket';
            }
            break;
            
        case 'generate_ai_insights':
            // Force regenerate AI insights
            $newInsights = generateAIInsights($conn, $user_id, $stats, $monthly_budget, $budget_used_percent, $savings_rate, $day_spending, $pieLabels, $pieData);
            $response['success'] = true;
            $response['insights'] = $newInsights;
            break;
    }
    
    echo json_encode($response);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart Expense Tracker - SME Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/favicon/favicon.avif">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="stylesheet" href="/expenseTracker/sme-style.css">
    
    
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo" onclick="window.location.href='sme_dashboard.php'">
            <h1><?php echo t('app_name'); ?></h1>
        </div>
        
        <div class="header-actions">
            <!-- Language Selector -->
            <div class="language-selector">
                <button class="language-btn" onclick="toggleLanguageDropdown()">
                    <span class="language-flag"><?php echo $available_languages[$current_lang]['flag']; ?></span>
                    <span><?php echo $available_languages[$current_lang]['name']; ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                
                <div class="language-dropdown" id="languageDropdown">
                    <div class="language-header">
                        <i class="fas fa-globe"></i> <?php echo t('language'); ?>
                    </div>
                    <?php foreach($available_languages as $code => $lang): ?>
                    <div class="language-item <?php echo $current_lang == $code ? 'active' : ''; ?>" 
                         onclick="setLanguage('<?php echo $code; ?>')">
                        <span class="language-flag"><?php echo $lang['flag']; ?></span>
                        <div class="language-name">
                            <div><?php echo $lang['name']; ?></div>
                            <div class="language-native"><?php echo $lang['native']; ?></div>
                        </div>
                        <?php if($current_lang == $code): ?>
                            <i class="fas fa-check language-check"></i>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Notifications -->
            <div class="notification-container">
                <button class="notification-bell" onclick="toggleNotifications()" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <?php if($unread > 0): ?>
                        <span class="notification-count" id="notificationCount"><?php echo $unread; ?></span>
                    <?php endif; ?>
                </button>
                
                <div class="notification-panel" id="notificationPanel">
                    <div class="notification-header">
                        <h4><?php echo t('notifications'); ?></h4>
                        <span class="mark-all-read" onclick="markAllNotificationsRead()">
                            <i class="fas fa-check-double"></i> <?php echo t('mark_all_read'); ?>
                        </span>
                    </div>
                    <div class="notification-list" id="notificationList">
                        <?php if($notificationResult && mysqli_num_rows($notificationResult) > 0): ?>
                            <?php while($n = mysqli_fetch_assoc($notificationResult)): ?>
                                <div class="notification-item <?php echo $n['read_status'] ? 'read' : 'unread'; ?>" 
                                     onclick="markNotificationRead(<?php echo $n['notification_id']; ?>)">
                                    <p><?php echo htmlspecialchars($n['message']); ?></p>
                                    <div class="notification-time"><?php echo timeAgo($n['created_at']); ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="notification-item"><?php echo t('no_notifications'); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Profile Dropdown -->
            <div class="profile-dropdown">
                <button class="profile-btn" onclick="toggleProfileMenu()">
                    <img src="<?php echo getGravatarUrl($user['email'], 35); ?>" 
                         alt="Profile" class="avatar" onerror="this.src='images/default-avatar.png'">
                    <span><?php echo htmlspecialchars($user['username']); ?> <i class="fas fa-chevron-down"></i></span>
                </button>
                
                <div class="dropdown-content" id="profileMenu">
                    <div class="profile-info">
                        <img src="<?php echo getGravatarUrl($user['email'], 50); ?>" 
                             class="avatar-large" onerror="this.src='images/default-avatar.png'">
                        <div>
                            <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                            <span><?php echo htmlspecialchars($user['email']); ?></span>
                            <span style="font-size:0.8rem; margin-top:0.25rem;">
                                <i class="fas fa-crown" style="color:gold;"></i> 
                                <?php echo $user['tier_name']; ?> <?php echo t('plan'); ?>
                            </span>
                        </div>
                    </div>
                    <a href="profile.php"><i class="fas fa-user"></i> <?php echo t('profile_settings'); ?></a>
                    <a href="#" onclick="showBudgetModal()"><i class="fas fa-chart-pie"></i> <?php echo t('budget_planner'); ?></a>
                    <a href="#" onclick="showMpesaSettingsModal()"><i class="fas fa-mobile-alt"></i> <?php echo t('mpesa_settings'); ?></a>
                    <a href="sme_dashboard.php?page=reports"><i class="fas fa-file-alt"></i> <?php echo t('reports'); ?></a>
                    <a href="sme_dashboard.php?page=insights"><i class="fas fa-lightbulb"></i> <?php echo t('insights'); ?></a>
                    <a href="sme_dashboard.php?page=categories"><i class="fas fa-tags"></i> <?php echo t('categories'); ?></a>
                    <a href="sme_dashboard.php?page=compliance"><i class="fas fa-gavel"></i> <?php echo t('compliance'); ?></a>
                    <a href="sme_dashboard.php?page=complaints"><i class="fas fa-exclamation-circle"></i> <?php echo t('complaints'); ?></a>
                    <a href="sme_dashboard.php?page=feedback"><i class="fas fa-comment-dots"></i> <?php echo t('admin_feedback'); ?></a>
                    <a href="sme_dashboard.php?page=support"><i class="fas fa-headset"></i> <?php echo t('support_tickets'); ?></a>
                    <a href="sme_dashboard.php?page=help"><i class="fas fa-question-circle"></i> <?php echo t('help_support'); ?></a>
                    <a href="sme_dashboard.php?page=settings"><i class="fas fa-cog"></i> <?php echo t('settings'); ?></a>
                    <a href="#" class="delete-account" onclick="showDeleteAccountModal()"><i class="fas fa-trash-alt"></i> <?php echo t('delete_account'); ?></a>

                   <a href="#" onclick="showLogoutModal(event)" class="nav-link delete-account">
                   <i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?></a>
</div>
                </div>
            </div>
        </div>
    </header>

    <!-- Trial Banner -->
    <?php if($user['trial_days_left'] > 0 && $user['trial_days_left'] <= 30): ?>
    <div class="trial-banner <?php echo ($user['trial_days_left'] < 7) ? 'warning' : ''; ?>">
        <div class="trial-days">
            <i class="fas fa-gift"></i>
            <span><?php echo t('free_trial'); ?></span>
            <span class="days-badge">
                <?php echo max(0, $user['trial_days_left']); ?> <?php echo t('days_remaining'); ?>
            </span>
        </div>
        <button class="upgrade-btn" onclick="window.location.href='plan_details.php'">
            <?php echo t('upgrade_now'); ?> <i class="fas fa-arrow-right"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Main Container -->
    <div class="container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="user-profile">
                <img src="<?php echo getGravatarUrl($user['email'], 50); ?>" 
                     alt="User Avatar" onerror="this.src='images/default-avatar.png'">
                <div class="user-info">
                    <span style="font-weight:600;"><?php echo htmlspecialchars($user['username']); ?></span>
                    <span style="font-size:0.85rem; color:var(--gray);">
                        <i class="fas fa-clock"></i> <?php echo t('trial'); ?>: <?php echo max(0, $user['trial_days_left']); ?>d left
                    </span>
                </div>
            </div>
            
            <a href="sme_dashboard.php?page=dashboard" class="<?php echo (!isset($_GET['page']) || $_GET['page'] == 'dashboard') ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> <?php echo t('dashboard'); ?>
            </a>
            <a href="sme_dashboard.php?page=expenses" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'expenses') ? 'active' : ''; ?>">
                <i class="fas fa-receipt"></i> <?php echo t('expenses'); ?>
            </a>
            <a href="sme_dashboard.php?page=transactions" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'transactions') ? 'active' : ''; ?>">
                <i class="fas fa-exchange-alt"></i> <?php echo t('transactions'); ?>
            </a>
            <a href="#" onclick="showBudgetModal()">
                <i class="fas fa-wallet"></i> <?php echo t('budget_planner'); ?>
            </a>
            <a href="sme_dashboard.php?page=insights" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'insights') ? 'active' : ''; ?>">
                <i class="fas fa-lightbulb"></i> <?php echo t('insights'); ?>
            </a>
            <a href="sme_dashboard.php?page=reports" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'reports') ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> <?php echo t('reports'); ?>
            </a>
            <a href="sme_dashboard.php?page=categories" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'categories') ? 'active' : ''; ?>">
                <i class="fas fa-tags"></i> <?php echo t('categories'); ?>
            </a>
            <a href="sme_dashboard.php?page=compliance" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'compliance') ? 'active' : ''; ?>">
                <i class="fas fa-gavel"></i> <?php echo t('compliance'); ?>
            </a>
            <a href="sme_dashboard.php?page=complaints" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'complaints') ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-circle"></i> <?php echo t('complaints'); ?>
            </a>
            <a href="sme_dashboard.php?page=feedback" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'feedback') ? 'active' : ''; ?>">
                <i class="fas fa-comment-dots"></i> <?php echo t('admin_feedback'); ?>
            </a>
            <a href="sme_dashboard.php?page=support" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'support') ? 'active' : ''; ?>">
                <i class="fas fa-headset"></i> <?php echo t('support_tickets'); ?>
            </a>
            <a href="sme_dashboard.php?page=help" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'help') ? 'active' : ''; ?>">
                <i class="fas fa-question-circle"></i> <?php echo t('help_support'); ?>
            </a>
            <a href="sme_dashboard.php?page=settings" class="<?php echo (isset($_GET['page']) && $_GET['page'] == 'settings') ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> <?php echo t('settings'); ?>
            </a>
        </nav>

        <!-- Main Content -->
        <main class="main">
            <?php
            $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
            
            if($page == 'dashboard') {
            ?>
                <!-- Welcome Section -->
                <div class="page-header">
                    <h2><?php echo t('welcome_back'); ?>, <?php echo htmlspecialchars($user['username']); ?>! </h2>
                    <p><?php echo t('financial_overview'); ?>, <?php echo date('F j, Y'); ?></p>
                </div>

                <!-- Alerts -->
                <?php if (!empty($alerts)): ?>
                    <div class="alerts-container">
                        <?php foreach($alerts as $alert): ?>
                            <div class="alert <?php echo $alert['type']; ?>">
                                <i class="fas fa-<?php echo $alert['type'] == 'warning' ? 'exclamation-triangle' : 'info-circle'; ?>"></i>
                                <?php echo $alert['message']; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Income Card -->
                <div class="income-card">
                    <div class="income-info">
                        <h3><i class="fas fa-coins"></i> <?php echo t('monthly_income'); ?></h3>
                        <div class="amount" id="monthlyIncomeDisplay">KES <?php echo number_format($monthly_income, 2); ?></div>
                    </div>
                    <button class="income-btn" onclick="showBudgetModal()">
                        <i class="fas fa-plus-circle"></i> <?php echo t('add_income'); ?>
                    </button>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3><?php echo t('total_expenses'); ?></h3>
                            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                        </div>
                        <div class="stat-value" id="totalExpensesDisplay">KES <?php echo number_format($stats['total_expenses'], 2); ?></div>
                        <div class="stat-label"><?php echo t('lifetime_total'); ?></div>
                        <div class="stat-trend"><span class="trend-up"><i class="fas fa-arrow-up"></i> <?php echo $stats['total_transactions']; ?> <?php echo t('transactions'); ?></span></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3><?php echo t('monthly_total'); ?></h3>
                            <div class="stat-icon"><i class="fas fa-calendar"></i></div>
                        </div>
                        <div class="stat-value" id="monthlyExpensesDisplay">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                        <div class="stat-label"><?php echo t('this_month'); ?></div>
                        <?php $avg_daily = $stats['monthly_expenses'] / max(1, date('j')); ?>
                        <div class="stat-trend"><span>Avg. KES <?php echo number_format($avg_daily, 0); ?>/day</span></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3><?php echo t('todays_spend'); ?></h3>
                            <div class="stat-icon"><i class="fas fa-sun"></i></div>
                        </div>
                        <div class="stat-value">KES <?php echo number_format($stats['daily_expenses'], 2); ?></div>
                        <div class="stat-label"><?php echo date('l'); ?></div>
                        <?php if($stats['daily_expenses'] > $stats['average_expense'] && $stats['average_expense'] > 0): ?>
                            <div class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> Above average</div>
                        <?php else: ?>
                            <div class="stat-trend trend-down"><i class="fas fa-arrow-down"></i> Below average</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <h3><?php echo t('average_expense'); ?></h3>
                            <div class="stat-icon"><i class="fas fa-calculator"></i></div>
                        </div>
                        <div class="stat-value">KES <?php echo number_format($stats['average_expense'], 2); ?></div>
                        <div class="stat-label"><?php echo t('per_transaction'); ?></div>
                        <div class="stat-trend"><span>Highest: KES <?php echo number_format($stats['highest_expense'], 2); ?></span></div>
                    </div>
                </div>

                <!-- Budget Health Card -->
                <?php if($monthly_budget > 0): ?>
                    <div class="budget-health">
                        <div class="budget-header">
                            <h3><i class="fas fa-heartbeat" style="color:var(--danger);"></i> <?php echo t('budget_health'); ?></h3>
                            <button class="btn btn-primary" onclick="showBudgetModal()"><i class="fas fa-edit"></i> <?php echo t('edit_budget'); ?></button>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" id="budgetProgressFill" style="width: <?php echo min($budget_used_percent, 100); ?>%;"></div>
                        </div>
                        <div class="budget-stats">
                            <div class="budget-stat"><div class="label"><?php echo t('monthly_budget'); ?></div><div class="value" id="monthlyBudgetDisplay">KES <?php echo number_format($monthly_budget, 2); ?></div></div>
                            <div class="budget-stat"><div class="label"><?php echo t('spent_so_far'); ?></div><div class="value" id="spentSoFarDisplay">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></div></div>
                            <div class="budget-stat"><div class="label"><?php echo t('remaining'); ?></div><div class="value" id="remainingDisplay">KES <?php echo number_format(max(0, $monthly_budget - $stats['monthly_expenses']), 2); ?></div></div>
                        </div>
                        <?php if($monthly_income > 0): ?>
                            <div style="margin-top:1rem; padding:1rem; background:#f8fafc; border-radius:8px;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                                    <span><?php echo t('savings_rate'); ?></span>
                                    <span><strong id="savingsRateDisplay"><?php echo number_format($savings_rate, 1); ?>%</strong></span>
                                </div>
                                <div class="progress-bar" style="height:5px;">
                                    <div class="progress-fill" id="savingsRateFill" style="width: <?php echo max(0, min($savings_rate, 100)); ?>%; background:var(--success);"></div>
                                </div>
                                <p style="margin-top:0.5rem; font-size:0.9rem; color:var(--gray);">
                                    <i class="fas fa-lightbulb"></i> 
                                    <?php if($savings_rate < 10): ?>
                                        Try to save at least 10% of your income
                                    <?php elseif($savings_rate < 20): ?>
                                        Good job! You're saving <?php echo number_format($savings_rate, 1); ?>% of your income
                                    <?php else: ?>
                                        Excellent! You're saving <?php echo number_format($savings_rate, 1); ?>% of your income
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="budget-health">
                        <div class="budget-header">
                            <h3><i class="fas fa-wallet"></i> <?php echo t('set_your_budget'); ?></h3>
                            <button class="btn btn-primary" onclick="showBudgetModal()"><i class="fas fa-plus"></i> <?php echo t('create_budget'); ?></button>
                        </div>
                        <p style="color:var(--gray); text-align:center; padding:2rem;"><?php echo t('no_budget_message'); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openExpenseModal()"><i class="fas fa-plus-circle"></i> <?php echo t('add_expense'); ?></button>
                    <button class="btn btn-success" onclick="syncTransactions('MPESA')"><i class="fas fa-sync"></i> <?php echo t('sync_mpesa'); ?></button>
                    <button class="btn btn-info" onclick="syncTransactions('BANK')"><i class="fas fa-university"></i> <?php echo t('sync_bank'); ?></button>
                    <button class="btn btn-export" onclick="exportToPDF()"><i class="fas fa-file-pdf"></i> <?php echo t('export_pdf'); ?></button>
                    <button class="btn btn-export" onclick="exportToCSV()"><i class="fas fa-file-csv"></i> <?php echo t('export_csv'); ?></button>
                </div>

                               <!-- Charts Grid - Enhanced with Multiple Charts -->
                <div class="dashboard-grid">
                    <!-- 30-Day Spending Trend Chart -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-line" style="color:var(--primary);"></i> 30-Day Spending Trend</h3>
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #4361ee;"></div>
                                    <span>Daily Spending</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="trendChart"></canvas>
                        </div>
                        <?php if(empty($trend_labels)): ?>
                            <div class="chart-total">
                                <p style="text-align:center; color:var(--gray);"><?php echo t('no_data_available'); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="chart-total">
                                Total (30 days): <span>KES <?php echo number_format(array_sum($trend_data), 2); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Spending by Category Chart -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-pie" style="color:var(--primary);"></i> Spending by Category</h3>
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #4361ee;"></div>
                                    <span>Category Distribution</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="categoryPieChart"></canvas>
                        </div>
                        <?php if(empty($pieLabels)): ?>
                            <div class="chart-total">
                                <p style="text-align:center; color:var(--gray);"><?php echo t('no_categories_yet'); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="chart-total">
                                Total Spent: <span>KES <?php echo number_format(array_sum($pieData), 2); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Spending by Day of Week Chart -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3><i class="fas fa-calendar-week" style="color:var(--info);"></i> Spending by Day of Week</h3>
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #4cc9f0;"></div>
                                    <span>Average Spending</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="dayChart"></canvas>
                        </div>
                        <div class="chart-total">
                            <?php $max_day_index = array_search(max($day_spending), $day_spending); ?>
                            <?php if($max_day_index !== false && max($day_spending) > 0): ?>
                                Highest: <span><?php echo $day_names[$max_day_index]; ?></span> (KES <?php echo number_format(max($day_spending), 2); ?>)
                            <?php else: ?>
                                <span>Add expenses to see patterns</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Monthly Comparison Chart -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3><i class="fas fa-chart-bar" style="color:var(--success);"></i> Monthly Comparison</h3>
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #06d6a0;"></div>
                                    <span>Monthly Spending</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                        <div class="chart-total">
                            Year to Date: <span>KES <?php echo number_format(array_sum($monthlyData), 2); ?></span>
                        </div>
                    </div>

                    <!-- Essential vs Discretionary Chart -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3><i class="fas fa-balance-scale" style="color:var(--warning);"></i> Essential vs Discretionary</h3>
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #06d6a0;"></div>
                                    <span>Essential (<?php echo $stats['total_expenses'] > 0 ? round(($stats['essential_spending'] / $stats['total_expenses']) * 100, 1) : 0; ?>%)</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #ef476f;"></div>
                                    <span>Discretionary (<?php echo $stats['total_expenses'] > 0 ? round(($stats['discretionary_spending'] / $stats['total_expenses']) * 100, 1) : 0; ?>%)</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="comparisonChart"></canvas>
                        </div>
                        <div class="chart-total">
                            <span>Essential: KES <?php echo number_format($stats['essential_spending'], 2); ?></span> | 
                            <span>Discretionary: KES <?php echo number_format($stats['discretionary_spending'], 2); ?></span>
                        </div>
                    </div>

                    <!-- Top 5 Categories Chart -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3><i class="fas fa-trophy" style="color:var(--warning);"></i> Top 5 Spending Categories</h3>
                            <div class="chart-legend">
                                <div class="legend-item">
                                    <div class="legend-color" style="background: #f8961e;"></div>
                                    <span>Highest Spending</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="topCategoriesChart"></canvas>
                        </div>
                        <div class="chart-total">
                            <?php if(!empty($topCategoryLabels)): ?>
                                Top Category: <span><?php echo $topCategoryLabels[0]; ?></span> (KES <?php echo number_format($topCategoryData[0], 2); ?>)
                            <?php else: ?>
                                <span>Add expenses to see top categories</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- AI Insights Section -->
                <div class="ai-insights-section">
                    <div class="ai-insights-header">
                        <h2><i class="fas fa-robot"></i> <?php echo t('ai_insights'); ?></h2>
                        <button class="refresh-insights" onclick="refreshAIInsights()" title="<?php echo t('refresh'); ?>"><i class="fas fa-sync-alt"></i> <?php echo t('refresh'); ?></button>
                    </div>
                    <div class="insights-grid" id="aiInsightsGrid">
                        <?php if($storedInsights && $storedInsights->num_rows > 0): ?>
                            <?php while($insight = $storedInsights->fetch_assoc()): ?>
                                <div class="insight-card-ai">
                                    <div class="insight-header <?php echo $insight['insight_type']; ?>">
                                        <?php $icon = $insight['insight_type'] == 'warning' ? 'fas fa-exclamation-triangle' : ($insight['insight_type'] == 'success' ? 'fas fa-check-circle' : 'fas fa-info-circle'); ?>
                                        <i class="<?php echo $icon; ?>"></i>
                                        <h3><?php echo htmlspecialchars($insight['title']); ?></h3>
                                    </div>
                                    <div class="insight-content">
                                        <p><?php echo htmlspecialchars($insight['description']); ?></p>
                                        <?php if($insight['action_required']): ?>
                                            <a href="#" class="insight-action" onclick="handleInsightAction('<?php echo htmlspecialchars($insight['title']); ?>')"><i class="fas fa-arrow-right"></i> Take Action</a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="insight-badge"><i class="fas fa-brain"></i> AI Generated</div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="insight-card-ai">
                                <div class="insight-header info">
                                    <i class="fas fa-robot"></i>
                                    <h3><?php echo t('no_insights_yet'); ?></h3>
                                </div>
                                <div class="insight-content">
                                    <p><?php echo t('add_more_expenses'); ?></p>
                                    <a href="#" class="insight-action" onclick="openExpenseModal()"><i class="fas fa-plus-circle"></i> <?php echo t('add_first_expense'); ?></a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Basic Insights Section -->
                <div class="insights-section">
                    <div class="insight-card">
                        <h3><?php echo t('essential_vs_discretionary'); ?></h3>
                        <div style="display:flex; justify-content:space-between; margin-bottom:1rem;">
                            <div><div style="font-size:0.9rem; color:var(--gray);"><?php echo t('essential'); ?></div><div class="insight-value">KES <?php echo number_format($stats['essential_spending'], 2); ?></div></div>
                            <div><div style="font-size:0.9rem; color:var(--gray);"><?php echo t('discretionary'); ?></div><div class="insight-value">KES <?php echo number_format($stats['discretionary_spending'], 2); ?></div></div>
                        </div>
                        <div class="progress-bar" style="height:8px;">
                            <?php $essential_percent = $stats['total_expenses'] > 0 ? ($stats['essential_spending'] / $stats['total_expenses']) * 100 : 0; ?>
                            <div class="progress-fill" style="width: <?php echo $essential_percent; ?>%; background:var(--success);"></div>
                        </div>
                        <div class="insight-tip"><i class="fas fa-lightbulb"></i> 
                            <?php if($essential_percent > 70): ?>
                                Most of your spending is on essentials. You're managing necessities well!
                            <?php elseif($essential_percent < 40 && $stats['total_expenses'] > 0): ?>
                                Consider if you can reduce discretionary spending to save more.
                            <?php elseif($stats['total_expenses'] > 0): ?>
                                Good balance between essential and discretionary spending.
                            <?php else: ?>
                                Add some expenses to see insights!
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="insight-card">
                        <h3><?php echo t('spending_by_day'); ?></h3>
                        <div style="height:150px;"><canvas id="dayChart"></canvas></div>
                        <div class="insight-tip"><i class="fas fa-calendar-day"></i>
                            <?php $max_day_index = array_search(max($day_spending), $day_spending);
                            if($max_day_index !== false && max($day_spending) > 0): ?>
                                You spend the most on <?php echo $day_names[$max_day_index]; ?>s. Try to be mindful on that day!
                            <?php else: ?>
                                Add expenses to see daily spending patterns!
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="insight-card">
                        <h3><?php echo t('top_categories'); ?></h3>
                        <ul class="category-list">
                            <?php mysqli_data_seek($categoryResult, 0);
                            $colors = ['#4361ee', '#7209b7', '#f72585', '#4cc9f0', '#f8961e'];
                            $cat_count = 0;
                            while($cat = $categoryResult->fetch_assoc()): if($cat_count++ >= 5) break; ?>
                                <li class="category-item">
                                    <span class="category-name"><span class="color-dot" style="background:<?php echo $colors[$cat_count % count($colors)]; ?>;"></span><?php echo htmlspecialchars($cat['category']); ?></span>
                                    <span class="category-amount">KES <?php echo number_format($cat['total'], 2); ?></span>
                                    <span class="category-percent"><?php echo $stats['total_expenses'] > 0 ? round(($cat['total'] / $stats['total_expenses']) * 100, 1) : 0; ?>%</span>
                                </li>
                            <?php endwhile; ?>
                            <?php if($cat_count == 0): ?><li class="category-item"><?php echo t('no_expenses_yet'); ?></li><?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Expenses Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-list"></i> <?php echo t('recent_transactions'); ?></h3>
                        <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchExpense" placeholder="<?php echo t('search_expenses'); ?>" onkeyup="searchExpenses()"></div>
                    </div>
                    <table>
                        <thead><tr><th><?php echo t('date'); ?></th><th><?php echo t('category'); ?></th><th><?php echo t('description'); ?></th><th><?php echo t('amount'); ?></th><th><?php echo t('source'); ?></th><th><?php echo t('actions'); ?></th></tr></thead>
                        <tbody id="expenseTable">
                            <?php if($expensesResult && mysqli_num_rows($expensesResult) > 0): ?>
                                <?php while($exp = mysqli_fetch_assoc($expensesResult)): ?>
                                    <tr id="expense-row-<?php echo $exp['expense_id']; ?>">
                                        <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                        <td><span style="padding:0.25rem 0.75rem; background:#e8f0fe; color:var(--primary); border-radius:20px;"><?php echo htmlspecialchars($exp['category']); ?></span></td>
                                        <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td><strong>KES <?php echo number_format($exp['amount'], 2); ?></strong></td>
                                        <td><span class="sync-badge <?php echo $exp['source'] == 'MANUAL' ? 'success' : 'info'; ?>"><?php echo $exp['source']; ?></span></td>
                                        <td class="expense-actions"><button class="delete" onclick="deleteExpense(<?php echo $exp['expense_id']; ?>)"><i class="fas fa-trash"></i></button></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center; padding:2rem;"><i class="fas fa-receipt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i><?php echo t('no_expenses_message'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php 
            } elseif($page == 'expenses') {
                // Expenses Page with translated content
            ?>
                <div class="page-header">
                    <h2><?php echo t('expense_history'); ?></h2>
                    <p><?php echo t('view_manage_expenses'); ?></p>
                </div>
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="openExpenseModal()"><i class="fas fa-plus-circle"></i> <?php echo t('add_expense'); ?></button>
                    <button class="btn btn-export" onclick="exportToPDF()"><i class="fas fa-file-pdf"></i> <?php echo t('export_pdf'); ?></button>
                    <button class="btn btn-export" onclick="exportToCSV()"><i class="fas fa-file-csv"></i> <?php echo t('export_csv'); ?></button>
                </div>
                <div class="table-container">
                    <div class="table-header">
                        <h3><?php echo t('all_expenses'); ?></h3>
                        <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchExpense" placeholder="<?php echo t('search_expenses'); ?>" onkeyup="searchExpenses()"></div>
                    </div>
                    <table>
                        <thead><tr><th><?php echo t('date'); ?></th><th><?php echo t('category'); ?></th><th><?php echo t('description'); ?></th><th><?php echo t('amount'); ?></th><th><?php echo t('source'); ?></th><th><?php echo t('actions'); ?></th></tr></thead>
                        <tbody id="expenseTable">
                            <?php mysqli_data_seek($expensesResult, 0);
                            if($expensesResult && mysqli_num_rows($expensesResult) > 0): ?>
                                <?php while($exp = mysqli_fetch_assoc($expensesResult)): ?>
                                    <tr id="expense-row-<?php echo $exp['expense_id']; ?>">
                                        <td><?php echo date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                        <td><span style="padding:0.25rem 0.75rem; background:#e8f0fe; color:var(--primary); border-radius:20px;"><?php echo htmlspecialchars($exp['category']); ?></span></td>
                                        <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td><strong>KES <?php echo number_format($exp['amount'], 2); ?></strong></td>
                                        <td><span class="sync-badge <?php echo $exp['source'] == 'MANUAL' ? 'success' : 'info'; ?>"><?php echo $exp['source']; ?></span></td>
                                        <td class="expense-actions"><button class="delete" onclick="deleteExpense(<?php echo $exp['expense_id']; ?>)"><i class="fas fa-trash"></i></button></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center; padding:2rem;"><i class="fas fa-receipt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i><?php echo t('no_expenses_message'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php 
            } elseif($page == 'transactions') {
                // Transactions Page
            ?>
                <div class="page-header">
                    <h2>Transaction History</h2>
                    <p>View all your MPESA and Bank transactions</p>
                </div>

                <div class="action-buttons">
                    <button class="btn btn-success" onclick="syncTransactions('MPESA')" id="syncMpesaBtn">
                        <i class="fas fa-sync"></i> Sync MPESA
                    </button>
                    <button class="btn btn-info" onclick="syncTransactions('BANK')" id="syncBankBtn">
                        <i class="fas fa-university"></i> Sync Bank
                    </button>
                </div>

                <div class="table-container">
                     <table>
                        <thead>
                            32r
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Source</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($transactionsResult && mysqli_num_rows($transactionsResult) > 0): ?>
                                <?php while($trans = mysqli_fetch_assoc($transactionsResult)): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($trans['reference_code']); ?></td>
                                        <td><strong>KES <?php echo number_format($trans['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="sync-badge <?php echo $trans['source'] == 'MPESA' ? 'success' : 'info'; ?>">
                                                <?php echo htmlspecialchars($trans['source']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sync-badge <?php echo $trans['synced'] ? 'success' : 'pending'; ?>">
                                                <?php echo $trans['synced'] ? 'Synced' : 'Pending'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:2rem;">
                                        <i class="fas fa-exchange-alt" style="font-size:3rem; color:var(--gray); margin-bottom:1rem; display:block;"></i>
                                        No transactions yet. Click "Sync" to import your transactions!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php
            } elseif($page == 'insights') {
                // Enhanced Insights Page with AI Insights
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-chart-line"></i> Spending Insights</h2>
                    <p>Deep dive into your financial patterns and AI-powered recommendations</p>
                </div>

                <!-- AI Insights Section -->
                <div class="ai-insights-section">
                    <div class="ai-insights-header">
                        <h2><i class="fas fa-robot"></i> AI Financial Advisor</h2>
                        <button class="refresh-insights" onclick="refreshAIInsights()" title="Refresh insights">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    
                    <div class="insights-grid" id="aiInsightsGrid">
                        <?php 
                        $storedInsightsQuery = "SELECT * FROM ai_insights WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
                        $stmt = $conn->prepare($storedInsightsQuery);
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $insightsList = $stmt->get_result();
                        
                        if($insightsList && $insightsList->num_rows > 0): 
                            while($insight = $insightsList->fetch_assoc()): 
                        ?>
                                <div class="insight-card-ai">
                                    <div class="insight-header <?php echo $insight['insight_type']; ?>">
                                        <?php
                                        $icon = 'fas fa-lightbulb';
                                        switch($insight['insight_type']) {
                                            case 'warning': $icon = 'fas fa-exclamation-triangle'; break;
                                            case 'success': $icon = 'fas fa-check-circle'; break;
                                            case 'info': $icon = 'fas fa-info-circle'; break;
                                            default: $icon = 'fas fa-chart-line';
                                        }
                                        ?>
                                        <i class="<?php echo $icon; ?>"></i>
                                        <h3><?php echo htmlspecialchars($insight['title']); ?></h3>
                                    </div>
                                    <div class="insight-content">
                                        <p><?php echo htmlspecialchars($insight['description']); ?></p>
                                        <?php if($insight['action_required']): ?>
                                            <a href="#" class="insight-action" onclick="handleInsightAction('<?php echo htmlspecialchars($insight['title']); ?>')">
                                                <i class="fas fa-arrow-right"></i> Take Action
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="insight-badge">
                                        <i class="fas fa-brain"></i> AI Generated
                                    </div>
                                </div>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                            <div class="insight-card-ai">
                                <div class="insight-header info">
                                    <i class="fas fa-robot"></i>
                                    <h3>No Insights Yet</h3>
                                </div>
                                <div class="insight-content">
                                    <p>Add more expenses to receive personalized AI-powered financial insights and recommendations.</p>
                                    <a href="#" class="insight-action" onclick="openExpenseModal()">
                                        <i class="fas fa-plus-circle"></i> Add Your First Expense
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Key Metrics -->
                <div class="insights-section">
                    <div class="insight-card">
                        <h3>Daily Average</h3>
                        <div class="insight-value">KES <?php echo number_format($stats['average_expense'], 2); ?></div>
                        <p>You spend an average of KES <?php echo number_format($stats['average_expense'], 2); ?> per transaction</p>
                    </div>

                    <div class="insight-card">
                        <h3>Monthly Average</h3>
                        <div class="insight-value">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></div>
                        <p>You've spent KES <?php echo number_format($stats['monthly_expenses'], 2); ?> this month</p>
                    </div>

                    <div class="insight-card">
                        <h3>Highest Expense</h3>
                        <div class="insight-value">KES <?php echo number_format($stats['highest_expense'], 2); ?></div>
                        <p>Your largest single expense to date</p>
                    </div>

                    <div class="insight-card">
                        <h3>Transaction Count</h3>
                        <div class="insight-value"><?php echo $stats['total_transactions']; ?></div>
                        <p>Total number of transactions recorded</p>
                    </div>
                </div>

                <!-- Spending Patterns Chart -->
                <div class="charts-grid">
                    <div class="chart-card">
                        <h3>30-Day Spending Trend</h3>
                        <div class="chart-container">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card">
                        <h3>Spending by Day of Week</h3>
                        <div class="chart-container">
                            <canvas id="dayChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="chart-card">
                    <h3>Essential vs Discretionary Breakdown</h3>
                    <div class="chart-container" style="height:400px;">
                        <canvas id="comparisonChart"></canvas>
                    </div>
                </div>
            <?php
            } elseif($page == 'reports') {
                // Enhanced Reports Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-chart-bar"></i> Financial Reports</h2>
                    <p>Generate and download detailed reports for better insights</p>
                </div>

                <!-- Report Generator Card -->
                <div class="chart-card" style="margin-bottom: 2rem;">
                    <h3><i class="fas fa-cog"></i> Report Generator</h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-top: 1.5rem;">
                        <!-- Quick Reports -->
                        <div style="background: #f8fafc; padding: 1.5rem; border-radius: 12px;">
                            <h4 style="margin-bottom: 1rem; color: var(--primary);">Quick Reports</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                <button class="btn btn-primary" onclick="generateReport('weekly', 'pdf')" style="width: 100%;">
                                    <i class="fas fa-file-pdf"></i> Weekly PDF
                                </button>
                                <button class="btn btn-primary" onclick="generateReport('weekly', 'csv')" style="width: 100%;">
                                    <i class="fas fa-file-csv"></i> Weekly CSV
                                </button>
                                <button class="btn btn-success" onclick="generateReport('monthly', 'pdf')" style="width: 100%;">
                                    <i class="fas fa-file-pdf"></i> Monthly PDF
                                </button>
                                <button class="btn btn-success" onclick="generateReport('monthly', 'csv')" style="width: 100%;">
                                    <i class="fas fa-file-csv"></i> Monthly CSV
                                </button>
                                <button class="btn btn-info" onclick="generateReport('yearly', 'pdf')" style="width: 100%;">
                                    <i class="fas fa-file-pdf"></i> Yearly PDF
                                </button>
                                <button class="btn btn-info" onclick="generateReport('yearly', 'csv')" style="width: 100%;">
                                    <i class="fas fa-file-csv"></i> Yearly CSV
                                </button>
                            </div>
                        </div>

                        <!-- Custom Report -->
                        <div style="background: #f8fafc; padding: 1.5rem; border-radius: 12px;">
                            <h4 style="margin-bottom: 1rem; color: var(--primary);">Custom Date Range</h4>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">Start Date</label>
                                    <input type="date" id="reportStartDate" class="form-control" value="<?php echo date('Y-m-01'); ?>" style="width: 100%; padding: 0.5rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 0.5rem; font-size: 0.9rem;">End Date</label>
                                    <input type="date" id="reportEndDate" class="form-control" value="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 0.5rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                                </div>
                                <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                                    <button class="btn btn-primary" onclick="generateCustomReport('pdf')" style="flex: 1;">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </button>
                                    <button class="btn btn-success" onclick="generateCustomReport('csv')" style="flex: 1;">
                                        <i class="fas fa-file-csv"></i> CSV
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Report Stats -->
                        <div style="background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 1.5rem; border-radius: 12px;">
                            <h4 style="margin-bottom: 1rem; opacity: 0.9;">Current Period Stats</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Monthly Total:</span>
                                    <span style="font-weight: 600;">KES <?php echo number_format($stats['monthly_expenses'], 2); ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Monthly Transactions:</span>
                                    <span style="font-weight: 600;"><?php echo $stats['total_transactions']; ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>Yearly Total:</span>
                                    <span style="font-weight: 600;">KES <?php echo number_format($stats['yearly_expenses'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Message Admin Section -->
                <div class="chart-card" style="margin-bottom: 2rem;">
                    <h3><i class="fas fa-envelope"></i> Contact Admin</h3>
                    <p style="color: var(--gray); margin-bottom: 1rem;">Send a message to the administrator for support or inquiries</p>
                    
                    <form id="adminMessageForm" onsubmit="sendAdminMessage(event)">
                        <div style="display: grid; gap: 1rem;">
                            <div>
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Subject</label>
                                <input type="text" id="messageSubject" placeholder="Enter subject" required style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Message</label>
                                <textarea id="messageContent" rows="4" placeholder="Type your message here..." required style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; resize: vertical;"></textarea>
                            </div>
                            <div style="display: flex; justify-content: flex-end;">
                                <button type="submit" class="btn btn-primary" id="sendMessageBtn">
                                    <i class="fas fa-paper-plane"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Upgrade Link Section -->
                <div class="chart-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h3 style="color: white; margin-bottom: 0.5rem;"><i class="fas fa-crown"></i> Upgrade Your Plan</h3>
                            <p style="opacity: 0.9; margin: 0;">Get access to premium features, unlimited reports, and priority support</p>
                        </div>
                        <a href="plan_details.php" class="upgrade-btn" style="background: white; color: var(--danger); padding: 0.75rem 2rem; border-radius: 8px; text-decoration: none; font-weight: 600;">
                            View Plans <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <!-- Additional Charts for Better Insights -->
                <div class="charts-grid" style="margin-top: 2rem;">
                    <!-- Category Trend Chart -->
                    <div class="chart-card">
                        <h3><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Category Distribution</h3>
                        <div class="chart-container">
                            <canvas id="reportCategoryChart"></canvas>
                        </div>
                    </div>

                    <!-- Monthly Comparison Chart -->
                    <div class="chart-card">
                        <h3><i class="fas fa-chart-bar" style="color: var(--success);"></i> Monthly Comparison</h3>
                        <div class="chart-container">
                            <canvas id="monthlyComparisonChart"></canvas>
                        </div>
                    </div>
                </div>
            <?php
            } elseif($page == 'categories') {
                // Categories Page
            ?>
                <div class="page-header">
                    <h2>Expense Categories</h2>
                    <p>Manage your expense categories</p>
                </div>

                <div class="table-container">
                     <table>
                        <thead>
                            32r
                                <th>Category</th>
                                <th>Total Spent</th>
                                <th>Transactions</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($categoryResult, 0);
                            $colors = ['#4361ee', '#7209b7', '#f72585', '#4cc9f0', '#f8961e'];
                            $cat_index = 0;
                            while($cat = $categoryResult->fetch_assoc()): 
                                $cat_count = $conn->query("SELECT COUNT(*) as count FROM expenses WHERE category_id = (SELECT category_id FROM categories WHERE name = '{$cat['category']}')")->fetch_assoc()['count'] ?? 0;
                            ?>
                                <tr>
                                    <td>
                                        <span style="display:flex; align-items:center; gap:0.5rem;">
                                            <span class="color-dot" style="background:<?php echo $colors[$cat_index % count($colors)]; ?>;"></span>
                                            <?php echo htmlspecialchars($cat['category']); ?>
                                        </span>
                                    </td>
                                    <td><strong>KES <?php echo number_format($cat['total'], 2); ?></strong></td>
                                    <td><?php echo $cat_count; ?></td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:0.5rem;">
                                            <div class="progress-bar" style="width:100px; height:8px; margin:0;">
                                                <div class="progress-fill" style="width: <?php echo $stats['total_expenses'] > 0 ? ($cat['total'] / $stats['total_expenses']) * 100 : 0; ?>%;"></div>
                                            </div>
                                            <span><?php echo $stats['total_expenses'] > 0 ? round(($cat['total'] / $stats['total_expenses']) * 100, 1) : 0; ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                            $cat_index++;
                            endwhile; 
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php
            } elseif($page == 'compliance') {
                // Compliance Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-gavel"></i> Compliance Rules</h2>
                    <p>Regulatory guidelines and compliance requirements</p>
                </div>

                <?php if($complianceResult && $complianceResult->num_rows > 0): ?>
                    <?php while($rule = $complianceResult->fetch_assoc()): ?>
                        <div class="compliance-card">
                            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                                <i class="fas fa-balance-scale" style="font-size: 1.5rem; color: var(--info);"></i>
                                <h3 style="margin: 0;">Compliance Rule #<?php echo $rule['rule_id']; ?></h3>
                            </div>
                            <p style="line-height: 1.6;"><?php echo nl2br(htmlspecialchars($rule['rule_text'])); ?></p>
                            <div class="compliance-date">
                                <i class="far fa-calendar-alt"></i> Effective from: <?php echo date('F j, Y', strtotime($rule['created_at'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-gavel"></i>
                        <h3>No Compliance Rules Yet</h3>
                        <p>Check back later for regulatory updates</p>
                    </div>
                <?php endif; ?>
            <?php
            } elseif($page == 'complaints') {
                // Complaints Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-exclamation-circle"></i> Submit a Complaint</h2>
                    <p>We're here to help resolve any issues you're experiencing</p>
                </div>

                <!-- Complaint Form -->
                <div class="chart-card" style="margin-bottom: 2rem;">
                    <h3>New Complaint</h3>
                    <form id="complaintForm" onsubmit="submitComplaint(event)">
                        <div class="form-group">
                            <label>Describe your issue in detail</label>
                            <textarea id="complaintDescription" rows="5" placeholder="Please provide as much detail as possible..." required style="width: 100%; padding: 1rem; border: 2px solid #e2e8f0; border-radius: 8px;"></textarea>
                        </div>
                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary" id="submitComplaintBtn">
                                <i class="fas fa-paper-plane"></i> Submit Complaint
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Previous Complaints -->
                <h3 style="margin-bottom: 1rem;">Your Complaint History</h3>
                <?php if($complaintsResult && $complaintsResult->num_rows > 0): ?>
                    <?php while($complaint = $complaintsResult->fetch_assoc()): ?>
                        <div class="complaint-item">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <span class="complaint-status status-<?php echo strtolower($complaint['status']); ?>">
                                    <?php echo $complaint['status']; ?>
                                </span>
                                <small style="color: var(--gray);"><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></small>
                            </div>
                            <p style="margin-bottom: 1rem;"><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></p>
                            <?php if($complaint['resolution']): ?>
                                <div class="admin-reply">
                                    <strong><i class="fas fa-reply"></i> Admin Response:</strong>
                                    <p style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($complaint['resolution'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Complaints Yet</h3>
                        <p>Your complaint history will appear here</p>
                    </div>
                <?php endif; ?>
            <?php
            } elseif($page == 'feedback') {
                // Admin Feedback Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-comment-dots"></i> Admin Feedback</h2>
                    <p>Responses from the administration team</p>
                </div>

                <?php if($adminRepliesResult && $adminRepliesResult->num_rows > 0): ?>
                    <?php while($reply = $adminRepliesResult->fetch_assoc()): ?>
                        <div class="complaint-item">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <h4 style="margin: 0;"><?php echo htmlspecialchars($reply['subject']); ?></h4>
                                <small style="color: var(--gray);"><?php echo date('M d, Y', strtotime($reply['replied_at'])); ?></small>
                            </div>
                            <p style="margin-bottom: 1rem; color: var(--gray);">Your message: <?php echo htmlspecialchars($reply['message']); ?></p>
                            <div class="admin-reply">
                                <strong><i class="fas fa-reply"></i> Admin Reply:</strong>
                                <p style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($reply['admin_reply'])); ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-comment-slash"></i>
                        <h3>No Feedback Yet</h3>
                        <p>When admin replies to your messages, they'll appear here</p>
                    </div>
                <?php endif; ?>
            <?php
            } elseif($page == 'support') {
                // Support Tickets Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-headset"></i> Support Tickets</h2>
                    <p>Get help from our support team</p>
                </div>

                <!-- New Support Ticket Form -->
                <div class="chart-card" style="margin-bottom: 2rem;">
                    <h3>Create New Support Ticket</h3>
                    <form id="supportTicketForm" onsubmit="submitSupportTicket(event)">
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" id="ticketSubject" placeholder="Brief description of your issue" required style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                        </div>
                        <div class="form-group">
                            <label>Priority</label>
                            <select id="ticketPriority" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px;">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Message</label>
                            <textarea id="ticketMessage" rows="5" placeholder="Describe your issue in detail..." required style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; resize: vertical;"></textarea>
                        </div>
                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary" id="submitTicketBtn">
                                <i class="fas fa-paper-plane"></i> Submit Ticket
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Existing Support Tickets -->
                <h3 style="margin-bottom: 1rem;">Your Support Tickets</h3>
                <?php if($supportTicketsResult && $supportTicketsResult->num_rows > 0): ?>
                    <?php while($ticket = $supportTicketsResult->fetch_assoc()): ?>
                        <div class="ticket-item">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <h4 style="margin: 0;"><?php echo htmlspecialchars($ticket['subject']); ?></h4>
                                <div style="display: flex; gap: 0.5rem;">
                                    <span class="ticket-priority priority-<?php echo $ticket['priority']; ?>">
                                        <?php echo strtoupper($ticket['priority']); ?>
                                    </span>
                                    <span class="ticket-status">
                                        <?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?>
                                    </span>
                                </div>
                            </div>
                            <p style="margin-bottom: 1rem; color: var(--gray);"><?php echo nl2br(htmlspecialchars($ticket['message'])); ?></p>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <small style="color: var(--gray);">Submitted: <?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></small>
                            </div>
                            <?php if($ticket['admin_response']): ?>
                                <div class="admin-response">
                                    <strong><i class="fas fa-reply"></i> Support Response:</strong>
                                    <p style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($ticket['admin_response'])); ?></p>
                                    <small style="color: var(--gray);"><?php echo date('M d, Y H:i', strtotime($ticket['responded_at'])); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-ticket-alt"></i>
                        <h3>No Support Tickets</h3>
                        <p>Create a ticket above to get help from our support team</p>
                    </div>
                <?php endif; ?>
            <?php
            } elseif($page == 'help') {
                // Help & Support Page
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-question-circle"></i> Help & Support</h2>
                    <p>Find answers to common questions and get assistance</p>
                </div>

                <div class="settings-grid">
                    <!-- FAQ Section -->
                    <div class="settings-card">
                        <h3><i class="fas fa-question"></i> Frequently Asked Questions</h3>
                        <div style="margin-top: 1rem;">
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px;">
                                <h4 style="color: var(--primary); margin-bottom: 0.5rem;">How do I add an expense?</h4>
                                <p>Click the "Add Expense" button on the dashboard, fill in the details, and submit. You can also upload receipt images for record keeping.</p>
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px;">
                                <h4 style="color: var(--primary); margin-bottom: 0.5rem;">How does M-PESA sync work?</h4>
                                <p>Go to Settings → M-PESA Settings, add your phone number, and enable auto-sync. The system will automatically import your M-PESA transactions.</p>
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px;">
                                <h4 style="color: var(--primary); margin-bottom: 0.5rem;">Can I export my data?</h4>
                                <p>Yes! Visit the Reports section to generate and download reports in PDF or CSV format for any period.</p>
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px;">
                                <h4 style="color: var(--primary); margin-bottom: 0.5rem;">How do I set a budget?</h4>
                                <p>Click on "Budget Planner" in the sidebar, enter your monthly income and budget, and set alert thresholds for notifications.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Support -->
                    <div class="settings-card">
                        <h3><i class="fas fa-headset"></i> Contact Support</h3>
                        <p style="color: var(--gray); margin-bottom: 1.5rem;">Get in touch with our support team for personalized assistance</p>
                        
                        <div style="margin-bottom: 2rem;">
                            <h4 style="margin-bottom: 1rem;">Quick Actions</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                <button class="btn btn-primary" onclick="window.location.href='sme_dashboard.php?page=complaints'">
                                    <i class="fas fa-exclamation-circle"></i> Submit a Complaint
                                </button>
                                <button class="btn btn-success" onclick="window.location.href='sme_dashboard.php?page=support'">
                                    <i class="fas fa-ticket-alt"></i> Create Support Ticket
                                </button>
                                <button class="btn btn-info" onclick="window.location.href='sme_dashboard.php?page=reports#contact'">
                                    <i class="fas fa-envelope"></i> Send Message to Admin
                                </button>
                            </div>
                        </div>

                        <div>
                            <h4 style="margin-bottom: 1rem;">Contact Information</h4>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <i class="fas fa-envelope" style="color: var(--primary);"></i>
                                    <span>support@expensetrackpro.com</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <i class="fas fa-phone" style="color: var(--primary);"></i>
                                    <span>+254 700 000 000</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <i class="fas fa-clock" style="color: var(--primary);"></i>
                                    <span>Mon-Fri: 8:00 AM - 6:00 PM</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Video Tutorials -->
                    <div class="settings-card">
                        <h3><i class="fas fa-play-circle"></i> Video Tutorials</h3>
                        <div style="margin-top: 1rem;">
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; cursor: pointer;" onclick="window.open('https://youtu.be/7fajYBkWDz4?si=asRzIpCxpwm2zjet', '_blank')">
                                <i class="fab fa-youtube" style="color: #ff0000; margin-right: 0.5rem;"></i>
                                Getting Started Guide
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; cursor: pointer;" onclick="window.open('https://youtube.com/expensetrackpro', '_blank')">
                                <i class="fab fa-youtube" style="color: #ff0000; margin-right: 0.5rem;"></i>
                                How to Sync M-PESA
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; cursor: pointer;" onclick="window.open('https://youtube.com/expensetrackpro', '_blank')">
                                <i class="fab fa-youtube" style="color: #ff0000; margin-right: 0.5rem;"></i>
                                Budgeting Tips & Tricks
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; cursor: pointer;" onclick="window.open('https://youtube.com/expensetrackpro', '_blank')">
                                <i class="fab fa-youtube" style="color: #ff0000; margin-right: 0.5rem;"></i>
                                Generating Reports
                            </div>
                        </div>
                    </div>
                </div>
            <?php
            } elseif($page == 'settings') {
                // Enhanced Settings Page with language, currency, payment methods
            ?>
                <div class="page-header">
                    <h2><i class="fas fa-cog"></i> Settings</h2>
                    <p>Manage your account preferences and configurations</p>
                </div>

                <div class="settings-grid">
                    <!-- General Settings -->
                    <div class="settings-card">
                        <h3><i class="fas fa-sliders-h"></i> General Settings</h3>
                        <form id="generalSettingsForm" onsubmit="updateSettings(event)">
                            <div class="form-group">
                                <label>Language</label>
                                <select id="language">
                                    <option value="en" <?php echo $user_language == 'en' ? 'selected' : ''; ?>>English</option>
                                    <option value="sw" <?php echo $user_language == 'sw' ? 'selected' : ''; ?>>Swahili</option>
                                    <option value="fr" <?php echo $user_language == 'fr' ? 'selected' : ''; ?>>French</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Currency</label>
                                <select id="currency">
                                    <option value="KES" <?php echo $user_currency == 'KES' ? 'selected' : ''; ?>>KES - Kenyan Shilling</option>
                                    <option value="USD" <?php echo $user_currency == 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                                    <option value="EUR" <?php echo $user_currency == 'EUR' ? 'selected' : ''; ?>>EUR - Euro</option>
                                    <option value="GBP" <?php echo $user_currency == 'GBP' ? 'selected' : ''; ?>>GBP - British Pound</option>
                                    <option value="JPY" <?php echo $user_currency == 'JPY' ? 'selected' : ''; ?>>JPY - Japanese Yen</option>
                                    <option value="CNY" <?php echo $user_currency == 'CNY' ? 'selected' : ''; ?>>CNY - Chinese Yuan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Date Format</label>
                                <select id="date_format">
                                    <option value="Y-m-d" <?php echo $user_date_format == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD (2024-01-15)</option>
                                    <option value="d-m-Y" <?php echo $user_date_format == 'd-m-Y' ? 'selected' : ''; ?>>DD-MM-YYYY (15-01-2024)</option>
                                    <option value="m/d/Y" <?php echo $user_date_format == 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY (01/15/2024)</option>
                                    <option value="d/m/Y" <?php echo $user_date_format == 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY (15/01/2024)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Timezone</label>
                                <select id="timezone">
                                    <option value="Africa/Nairobi" <?php echo $user_timezone == 'Africa/Nairobi' ? 'selected' : ''; ?>>East Africa Time (Nairobi)</option>
                                    <option value="Africa/Johannesburg" <?php echo $user_timezone == 'Africa/Johannesburg' ? 'selected' : ''; ?>>South Africa Standard Time</option>
                                    <option value="Africa/Lagos" <?php echo $user_timezone == 'Africa/Lagos' ? 'selected' : ''; ?>>West Africa Time (Lagos)</option>
                                    <option value="Africa/Cairo" <?php echo $user_timezone == 'Africa/Cairo' ? 'selected' : ''; ?>>Egypt Standard Time</option>
                                    <option value="Europe/London" <?php echo $user_timezone == 'Europe/London' ? 'selected' : ''; ?>>Greenwich Mean Time</option>
                                    <option value="America/New_York" <?php echo $user_timezone == 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="checkbox" id="notification_email" <?php echo ($userSettings['notification_email'] ?? 1) ? 'checked' : ''; ?>>
                                    Email Notifications
                                </label>
                            </div>
                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="checkbox" id="notification_sms" <?php echo ($userSettings['notification_sms'] ?? 0) ? 'checked' : ''; ?>>
                                    SMS Notifications
                                </label>
                            </div>
                            <div class="modal-actions">
                                <button type="submit" class="btn btn-primary" id="saveSettingsBtn">Save Settings</button>
                            </div>
                        </form>
                    </div>

                    <!-- M-PESA Settings -->
                    <div class="settings-card">
                        <h3><i class="fas fa-mobile-alt"></i> M-PESA Settings</h3>
                        <form id="mpesaSettingsForm" onsubmit="updateMpesaSettings(event)">
                            <div class="form-group">
                                <label>M-PESA Phone Number</label>
                                <input type="tel" id="mpesaPhone" value="<?php echo htmlspecialchars($mpesa_phone); ?>" 
                                       placeholder="0712345678" pattern="[0-9]{10,12}" required>
                                <small style="color:var(--gray);">Enter the phone number linked to your M-PESA</small>
                            </div>
                            
                            <div class="form-group">
                                <label style="display:flex; align-items:center; gap:0.5rem;">
                                    <input type="checkbox" id="autoSync" <?php echo $mpesa_auto_sync ? 'checked' : ''; ?>>
                                    Auto-sync transactions
                                </label>
                            </div>
                            
                            <div class="form-group" id="frequencyGroup" style="<?php echo $mpesa_auto_sync ? 'block' : 'none'; ?>">
                                <label>Sync Frequency</label>
                                <select id="syncFrequency">
                                    <option value="hourly" <?php echo $mpesa_frequency == 'hourly' ? 'selected' : ''; ?>>Every hour</option>
                                    <option value="daily" <?php echo $mpesa_frequency == 'daily' ? 'selected' : ''; ?>>Daily</option>
                                    <option value="manual" <?php echo $mpesa_frequency == 'manual' ? 'selected' : ''; ?>>Manual only</option>
                                </select>
                            </div>
                            
                            <div class="modal-actions">
                                <button type="submit" class="btn btn-success" id="saveMpesaBtn">Save M-PESA Settings</button>
                            </div>
                        </form>
                    </div>

                    <!-- Payment Methods -->
                    <div class="settings-card">
                        <h3><i class="fas fa-credit-card"></i> Payment Methods</h3>
                        
                        <!-- Add Payment Method Form -->
                        <div style="margin-bottom: 2rem;">
                            <h4 style="margin-bottom: 1rem;">Add New Payment Method</h4>
                            <form id="paymentMethodForm" onsubmit="addPaymentMethod(event)">
                                <div class="form-group">
                                    <label>Method Type</label>
                                    <select id="methodType" required>
                                        <option value="MPESA">M-PESA</option>
                                        <option value="VISA">VISA Card</option>
                                        <option value="MASTERCARD">Mastercard</option>
                                        <option value="BANK">Bank Account</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Account Number</label>
                                    <input type="text" id="accountNumber" placeholder="e.g., 254712345678" required>
                                </div>
                                <div class="form-group">
                                    <label>Account Name</label>
                                    <input type="text" id="accountName" placeholder="Name on account" required>
                                </div>
                                <div class="form-group">
                                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                                        <input type="checkbox" id="isDefault"> Set as default payment method
                                    </label>
                                </div>
                                <div class="modal-actions">
                                    <button type="submit" class="btn btn-info" id="addPaymentBtn">Add Payment Method</button>
                                </div>
                            </form>
                        </div>

                        <!-- Existing Payment Methods -->
                        <h4 style="margin-bottom: 1rem;">Your Payment Methods</h4>
                        <div id="paymentMethodsList">
                            <?php if($paymentMethodsResult && $paymentMethodsResult->num_rows > 0): ?>
                                <?php while($method = $paymentMethodsResult->fetch_assoc()): ?>
                                    <div class="payment-method-item" id="payment-method-<?php echo $method['method_id']; ?>">
                                        <div class="payment-method-info">
                                            <i class="fas fa-<?php 
                                                echo $method['method_type'] == 'MPESA' ? 'mobile-alt' : 
                                                    ($method['method_type'] == 'BANK' ? 'university' : 'credit-card'); 
                                            ?>"></i>
                                            <div>
                                                <strong><?php echo htmlspecialchars($method['method_type']); ?></strong>
                                                <div style="font-size: 0.9rem; color: var(--gray);">
                                                    <?php echo htmlspecialchars($method['account_number']); ?>
                                                </div>
                                            </div>
                                            <?php if($method['is_default']): ?>
                                                <span class="default-badge">DEFAULT</span>
                                            <?php endif; ?>
                                        </div>
                                        <button class="btn-danger" style="padding: 0.25rem 0.75rem;" 
                                                onclick="deletePaymentMethod(<?php echo $method['method_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="color: var(--gray); text-align: center; padding: 1rem;">No payment methods added yet</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php
            }
            ?>
        </main>
    </div>

<!-- M-PESA Settings Modal -->
    <div class="modal" id="mpesaSettingsModal">
        <div class="modal-content">
            <h2><i class="fas fa-mobile-alt" style="color:var(--success);"></i> <?php echo t('mpesa_settings'); ?></h2>
            <form id="mpesaSettingsModalForm">
                <div class="form-group">
                    <label>M-PESA Phone Number</label>
                    <input type="tel" id="mpesaPhoneModal" value="<?php echo htmlspecialchars($mpesa_phone); ?>" placeholder="0712345678" pattern="[0-9]{10,12}" required>
                </div>
                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:0.5rem;">
                        <input type="checkbox" id="autoSyncModal" <?php echo $mpesa_auto_sync ? 'checked' : ''; ?>> Auto-sync transactions
                    </label>
                </div>
                <div class="form-group" id="frequencyGroupModal" style="<?php echo $mpesa_auto_sync ? 'block' : 'none'; ?>">
                    <label>Sync Frequency</label>
                    <select id="syncFrequencyModal">
                        <option value="hourly" <?php echo $mpesa_frequency == 'hourly' ? 'selected' : ''; ?>>Every hour</option>
                        <option value="daily" <?php echo $mpesa_frequency == 'daily' ? 'selected' : ''; ?>>Daily</option>
                        <option value="manual" <?php echo $mpesa_frequency == 'manual' ? 'selected' : ''; ?>>Manual only</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeMpesaSettingsModal()"><?php echo t('cancel'); ?></button>
                    <button type="button" class="btn-success" id="saveMpesaModalBtn" onclick="updateMpesaSettingsFromModal()"><?php echo t('save'); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Expense Modal -->
    <div class="modal" id="expenseModal">
        <div class="modal-content">
            <h2><i class="fas fa-plus-circle"></i> <?php echo t('add_new_expense'); ?></h2>
            <form id="expenseForm">
                <div class="form-group"><label><?php echo t('date'); ?></label><input type="date" id="expenseDate" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="form-group"><label><?php echo t('category'); ?></label><select id="expenseCategory" required><option value=""><?php echo t('select_category'); ?></option><?php mysqli_data_seek($categoriesResult, 0); while($cat = $categoriesResult->fetch_assoc()): ?><option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option><?php endwhile; ?></select></div>
                <div class="form-group"><label><?php echo t('description'); ?></label><input type="text" id="expenseDesc" placeholder="e.g., Grocery shopping" required></div>
                <div class="form-group"><label><?php echo t('amount'); ?> (KES)</label><input type="number" id="expenseAmount" step="0.01" min="0" placeholder="0.00" required></div>
                <div class="form-group"><label><?php echo t('receipt_optional'); ?></label><input type="file" id="expenseReceipt" accept="image/*"></div>
                <div class="modal-actions"><button type="button" onclick="closeExpenseModal()"><?php echo t('cancel'); ?></button><button type="button" class="btn-primary" id="submitExpenseBtn" onclick="submitExpense()"><?php echo t('save'); ?></button></div>
            </form>
        </div>
    </div>

    <!-- Budget Settings Modal -->
    <div class="modal" id="budgetModal">
        <div class="modal-content">
            <h2><i class="fas fa-wallet"></i> <?php echo t('set_your_budget_title'); ?></h2>
            <form id="budgetForm">
                <div class="form-group"><label><?php echo t('monthly_income'); ?> (KES)</label><input type="number" id="monthlyIncome" step="0.01" min="0" value="<?php echo $monthly_income; ?>" required></div>
                <div class="form-group"><label><?php echo t('monthly_budget'); ?> (KES)</label><input type="number" id="monthlyBudget" step="0.01" min="0" value="<?php echo $monthly_budget; ?>" required></div>
                <div class="form-group"><label>Alert Threshold (%)</label><input type="number" id="alertThreshold" min="1" max="100" value="<?php echo $alert_threshold; ?>" required><small style="color:var(--gray);">Get notified when you reach this percentage of your budget</small></div>
                <div class="modal-actions"><button type="button" onclick="closeBudgetModal()"><?php echo t('cancel'); ?></button><button type="button" class="btn-primary" id="saveBudgetBtn" onclick="updateBudget()"><?php echo t('save'); ?></button></div>
            </form>
        </div>
    </div>

    <!-- Delete Account Modal -->
<div class="modal" id="deleteAccountModal">
    <div class="modal-content" style="max-width: 450px;">
        <div style="text-align: center;">
            <i class="fas fa-exclamation-triangle" style="font-size: 60px; color: var(--danger); margin-bottom: 20px;"></i>
            <h2 style="color: var(--danger);"><?php echo t('delete_account_title'); ?></h2>
            <p style="color: var(--gray); margin: 15px 0;">
                <strong>⚠️ WARNING:</strong> This action is <strong>permanent and irreversible</strong>.<br>
                All your data including:
            </p>
            <ul style="text-align: left; margin: 10px 20px; color: var(--gray);">
                <li>• All expenses and transactions</li>
                <li>• Budget settings</li>
                <li>• Payment methods</li>
                <li>• AI insights and notifications</li>
                <li>• Account history</li>
            </ul>
            <p style="color: var(--danger); font-weight: bold; margin: 10px 0;">will be permanently deleted.</p>
            <p style="color: var(--gray); margin-bottom: 20px;">This action cannot be undone.</p>
            
            <form id="deleteAccountForm" onsubmit="event.preventDefault(); deleteAccount();">
                <div class="form-group">
                    <label style="text-align: left; display: block;">Enter your password to confirm:</label>
                    <input type="password" id="deletePassword" placeholder="Enter your password" required 
                           style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; margin-top: 8px;">
                </div>
                <div class="modal-actions" style="justify-content: center; gap: 15px; margin-top: 20px;">
                    <button type="button" onclick="closeDeleteAccountModal()" class="btn btn-secondary" style="background: var(--gray); padding: 10px 20px;">
                        <i class="fas fa-times"></i> <?php echo t('cancel'); ?>
                    </button>
                    <button type="submit" class="btn btn-danger" id="confirmDeleteBtn" style="background: var(--danger); padding: 10px 20px;">
                        <i class="fas fa-trash-alt"></i> Permanently Delete Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <!-- Logout Confirmation Modal --->
<div class="modal" id="logoutModal">
    <div class="modal-content" style="max-width: 400px;">
        <div style="text-align: center;">
            <i class="fas fa-sign-out-alt" style="font-size: 60px; color: var(--warning); margin-bottom: 20px;"></i>
            <h2><?php echo t('confirm_logout'); ?></h2>
            <p style="color: var(--gray); margin: 15px 0;"><?php echo t('are_you_sure_logout'); ?></p>
            <div class="modal-actions" style="justify-content: center; gap: 15px;">
                <button onclick="closeLogoutModal()" class="btn btn-secondary" style="background: var(--gray); padding: 10px 20px;">
                    <i class="fas fa-times"></i> <?php echo t('cancel'); ?>
                </button>
                <button onclick="performLogout()" class="btn btn-danger" style="background: var(--danger); padding: 10px 20px;">
                    <i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>   

// Pass PHP data to JavaScript
window.trendLabels = <?php echo json_encode($trend_labels); ?>;
window.trendData = <?php echo json_encode($trend_data); ?>;
window.categoryLabels = <?php echo json_encode($pieLabels); ?>;
window.categoryData = <?php echo json_encode($pieData); ?>;
window.daySpending = <?php echo json_encode($day_spending); ?>;
window.dayNames = <?php echo json_encode($day_names); ?>;
window.monthlyData = <?php echo json_encode($monthlyData); ?>;
window.essentialSpending = <?php echo $stats['essential_spending']; ?>;
window.discretionarySpending = <?php echo $stats['discretionary_spending']; ?>;
window.topCategoryLabels = <?php echo json_encode($topCategoryLabels); ?>;
window.topCategoryData = <?php echo json_encode($topCategoryData); ?>;

    </script>
   <script src="sme-script.js"></script>
  </body>
</html>