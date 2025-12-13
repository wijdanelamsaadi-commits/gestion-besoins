<?php
// Chemin: models/PredictionAnalyzer.php
// VERSION AMÉLIORÉE ET SÉCURISÉE

class PredictionAnalyzer {
    private $conn;
    
    public function __construct($db) {
        if (!$db) {
            throw new Exception("Connexion à la base de données invalide");
        }
        $this->conn = $db;
    }
    
    // 1️⃣ Prédiction Budget Futur - VERSION AMÉLIORÉE
    public function predictBudgetTrend($service, $months = 6) {
        try {
            // Validation des paramètres
            if (empty($service) || !is_string($service)) {
                throw new Exception("Service invalide");
            }
            
            $months = max(1, min(12, intval($months))); // Entre 1 et 12 mois
            
            // Récupérer l'historique des 12 derniers mois
            $query = "SELECT 
                      mois, 
                      annee,
                      budget_initial,
                      budget_utilise,
                      (budget_utilise / NULLIF(budget_initial, 0) * 100) as pourcentage_utilise
                      FROM budget_tracking
                      WHERE service = :service
                      AND budget_initial > 0
                      ORDER BY annee DESC, mois DESC
                      LIMIT 12";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':service', $service, PDO::PARAM_STR);
            $stmt->execute();
            $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($historique) < 3) {
                return [
                    'status' => 'insufficient_data',
                    'message' => 'Minimum 3 mois de données requis (actuellement: ' . count($historique) . ' mois)',
                    'service' => $service
                ];
            }
            
            // Calculer la tendance (régression linéaire simple)
            $total_utilisation = 0;
            $count = count($historique);
            
            foreach ($historique as $month) {
                $total_utilisation += floatval($month['pourcentage_utilise'] ?? 0);
            }
            
            $moyenne_utilisation = $count > 0 ? $total_utilisation / $count : 0;
            
            // Calculer la variance et tendance
            $tendance = 0;
            for ($i = 0; $i < $count - 1; $i++) {
                $current = floatval($historique[$i]['pourcentage_utilise'] ?? 0);
                $previous = floatval($historique[$i + 1]['pourcentage_utilise'] ?? 0);
                $tendance += ($current - $previous);
            }
            $tendance = ($count > 1) ? $tendance / ($count - 1) : 0;
            
            // Prédire les prochains mois
            $predictions = [];
            $current_value = floatval($historique[0]['pourcentage_utilise'] ?? 0);
            
            for ($i = 1; $i <= $months; $i++) {
                $predicted_value = $current_value + ($tendance * $i);
                $predicted_value = max(0, min(100, $predicted_value)); // Entre 0 et 100%
                
                $risk_level = 'low';
                if ($predicted_value > 90) {
                    $risk_level = 'critical';
                } elseif ($predicted_value > 75) {
                    $risk_level = 'high';
                } elseif ($predicted_value > 60) {
                    $risk_level = 'medium';
                }
                
                $predictions[] = [
                    'month' => $i,
                    'predicted_usage' => round($predicted_value, 2),
                    'risk_level' => $risk_level
                ];
            }
            
            // Alerte si tendance dangereuse
            $alert = null;
            if ($tendance > 5 && $current_value < 100) {
                $months_to_overflow = ceil((100 - $current_value) / $tendance);
                $alert = [
                    'type' => 'warning',
                    'message' => 'Tendance à la hausse: risque de dépassement dans ' . 
                                max(1, $months_to_overflow) . ' mois'
                ];
            } elseif ($current_value > 90) {
                $alert = [
                    'type' => 'danger',
                    'message' => 'Utilisation critique actuelle: ' . round($current_value, 1) . '%'
                ];
            }
            
            return [
                'status' => 'success',
                'service' => $service,
                'moyenne_utilisation' => round($moyenne_utilisation, 2),
                'tendance' => round($tendance, 2),
                'direction' => $tendance > 0 ? 'hausse' : 'baisse',
                'predictions' => $predictions,
                'alert' => $alert,
                'historique' => array_slice($historique, 0, 6),
                'data_count' => $count
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur predictBudgetTrend: " . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des données budgétaires'
            ];
        }
    }
    
    // 2️⃣ Prédiction Charge de Travail - VERSION AMÉLIORÉE
    public function predictWorkload($service, $weeks = 4) {
        try {
            // Validation des paramètres
            if (empty($service) || !is_string($service)) {
                throw new Exception("Service invalide");
            }
            
            $weeks = max(1, min(12, intval($weeks))); // Entre 1 et 12 semaines
            
            // Analyser l'historique des demandes
            $query = "SELECT 
                      DATE(d.date_creation) as date,
                      COUNT(*) as nb_demandes,
                      DAYNAME(d.date_creation) as jour_semaine
                      FROM demandes d
                      INNER JOIN users u ON d.demandeur_id = u.id
                      WHERE u.service = :service
                      AND d.date_creation >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
                      GROUP BY DATE(d.date_creation), DAYNAME(d.date_creation)
                      ORDER BY date DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':service', $service, PDO::PARAM_STR);
            $stmt->execute();
            $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($historique) < 7) {
                return [
                    'status' => 'insufficient_data',
                    'message' => 'Minimum 7 jours de données requis (actuellement: ' . count($historique) . ' jours)',
                    'service' => $service
                ];
            }
            
            // Calculer moyenne mobile sur les derniers jours
            $moyenne_demandes = 0;
            $count = min(30, count($historique));
            
            for ($i = 0; $i < $count; $i++) {
                $moyenne_demandes += intval($historique[$i]['nb_demandes'] ?? 0);
            }
            $moyenne_demandes = $count > 0 ? $moyenne_demandes / $count : 0;
            
            // Détecter les pics par jour de la semaine
            $jours_pics = [
                'Lundi' => 0, 
                'Mardi' => 0, 
                'Mercredi' => 0, 
                'Jeudi' => 0, 
                'Vendredi' => 0,
                'Samedi' => 0,
                'Dimanche' => 0
            ];
            $total_par_jour = $jours_pics; // Copie de la structure
            
            foreach ($historique as $day) {
                $jour_semaine = $day['jour_semaine'] ?? '';
                $jour_fr = $this->translateDayToFrench($jour_semaine);
                $nb_demandes = intval($day['nb_demandes'] ?? 0);
                
                if (isset($total_par_jour[$jour_fr])) {
                    $total_par_jour[$jour_fr]++;
                    if ($nb_demandes > $moyenne_demandes) {
                        $jours_pics[$jour_fr]++;
                    }
                }
            }
            
            // Prédiction pour les prochaines semaines
            $predictions = [];
            for ($week = 1; $week <= $weeks; $week++) {
                $predicted_demandes = round($moyenne_demandes * 5); // 5 jours ouvrés
                
                $charge_level = 'normal';
                if ($predicted_demandes > 25) {
                    $charge_level = 'high';
                } elseif ($predicted_demandes > 15) {
                    $charge_level = 'medium';
                }
                
                $predictions[] = [
                    'week' => $week,
                    'predicted_requests' => max(0, $predicted_demandes),
                    'charge_level' => $charge_level
                ];
            }
            
            // Jours critiques (>60% de pics)
            $jours_critiques = [];
            foreach ($jours_pics as $jour => $count_pics) {
                if ($total_par_jour[$jour] > 0) {
                    $pourcentage = ($count_pics / $total_par_jour[$jour]) * 100;
                    if ($pourcentage > 60) {
                        $jours_critiques[] = $jour;
                    }
                }
            }
            
            // Recommandation personnalisée
            $recommendation = 'Charge bien répartie sur la semaine';
            if (count($jours_critiques) > 0) {
                $recommendation = 'Renforcer l\'équipe les ' . implode(', ', $jours_critiques);
            } elseif ($moyenne_demandes > 20) {
                $recommendation = 'Charge élevée: envisager un renforcement d\'équipe';
            }
            
            return [
                'status' => 'success',
                'service' => $service,
                'moyenne_quotidienne' => round($moyenne_demandes, 2),
                'predictions' => $predictions,
                'jours_critiques' => $jours_critiques,
                'recommendation' => $recommendation,
                'data_count' => count($historique)
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur predictWorkload: " . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des données de charge'
            ];
        }
    }
    
    // 3️⃣ Prédiction Taux d'Acceptation - VERSION AMÉLIORÉE
    public function predictAcceptanceRate($type_besoin_id, $user_id, $montant) {
        try {
            // Validation des paramètres
            $type_besoin_id = intval($type_besoin_id);
            $user_id = intval($user_id);
            $montant = floatval($montant);
            
            if ($type_besoin_id <= 0 || $user_id <= 0) {
                throw new Exception("Paramètres invalides");
            }
            
            // Analyser l'historique pour ce type de besoin
            $query = "SELECT 
                      COUNT(*) as total,
                      SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as acceptees,
                      AVG(NULLIF(montant, 0)) as montant_moyen,
                      STDDEV(NULLIF(montant, 0)) as montant_stddev
                      FROM demandes
                      WHERE type_besoin_id = :type_id
                      AND statut IN ('validee', 'rejetee')
                      AND montant > 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':type_id', $type_besoin_id, PDO::PARAM_INT);
            $stmt->execute();
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$stats || $stats['total'] < 5) {
                return [
                    'status' => 'insufficient_data',
                    'probability' => 50,
                    'confidence' => 'low',
                    'message' => 'Données insuffisantes (minimum 5 demandes similaires requises)',
                    'data_count' => intval($stats['total'] ?? 0)
                ];
            }
            
            $base_rate = ($stats['acceptees'] / $stats['total']) * 100;
            
            // Ajuster selon le montant
            $montant_factor = 0;
            $montant_stddev = floatval($stats['montant_stddev'] ?? 0);
            $montant_moyen = floatval($stats['montant_moyen'] ?? 0);
            
            if ($montant_stddev > 0 && $montant > 0) {
                $z_score = ($montant - $montant_moyen) / $montant_stddev;
                $montant_factor = -($z_score * 10); // -10% par écart-type
            }
            
            // Ajuster selon l'historique de l'utilisateur
            $query_user = "SELECT 
                           COUNT(*) as total,
                           SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as acceptees
                           FROM demandes
                           WHERE demandeur_id = :user_id
                           AND statut IN ('validee', 'rejetee')";
            
            $stmt_user = $this->conn->prepare($query_user);
            $stmt_user->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt_user->execute();
            $user_stats = $stmt_user->fetch(PDO::FETCH_ASSOC);
            
            $user_factor = 0;
            if ($user_stats && $user_stats['total'] >= 3) {
                $user_rate = ($user_stats['acceptees'] / $user_stats['total']) * 100;
                $user_factor = ($user_rate - 50) * 0.3; // 30% de poids
            }
            
            // Calcul final
            $final_probability = $base_rate + $montant_factor + $user_factor;
            $final_probability = max(5, min(95, $final_probability)); // Entre 5% et 95%
            
            // Facteurs d'influence
            $factors = [];
            if (abs($montant_factor) > 5) {
                $factors[] = [
                    'name' => 'Montant',
                    'impact' => round($montant_factor, 1),
                    'description' => $montant > $montant_moyen ? 
                        'Montant supérieur à la moyenne (' . number_format($montant_moyen, 2) . ' €)' : 
                        'Montant inférieur à la moyenne (' . number_format($montant_moyen, 2) . ' €)'
                ];
            }
            
            if (abs($user_factor) > 5 && $user_stats['total'] >= 3) {
                $factors[] = [
                    'name' => 'Historique utilisateur',
                    'impact' => round($user_factor, 1),
                    'description' => $user_factor > 0 ? 
                        'Bon historique (' . $user_stats['acceptees'] . '/' . $user_stats['total'] . ' acceptées)' : 
                        'Historique à améliorer (' . $user_stats['acceptees'] . '/' . $user_stats['total'] . ' acceptées)'
                ];
            }
            
            // Niveau de confiance
            $confidence = 'low';
            if ($stats['total'] >= 20) {
                $confidence = 'high';
            } elseif ($stats['total'] >= 10) {
                $confidence = 'medium';
            }
            
            return [
                'status' => 'success',
                'probability' => round($final_probability, 1),
                'base_rate' => round($base_rate, 1),
                'confidence' => $confidence,
                'factors' => $factors,
                'recommendation' => $this->getAcceptanceRecommendation($final_probability),
                'data_count' => intval($stats['total'])
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur predictAcceptanceRate: " . $e->getMessage());
            return [
                'status' => 'error',
                'probability' => 50,
                'message' => 'Erreur lors du calcul de probabilité'
            ];
        }
    }
    
    // 4️⃣ Détection d'Anomalies - VERSION AMÉLIORÉE
    public function detectAnomalies($service) {
        try {
            if (empty($service) || !is_string($service)) {
                throw new Exception("Service invalide");
            }
            
            $anomalies = [];
            
            // 1. Pic de demandes
            $query = "SELECT 
                      DATE(d.date_creation) as date,
                      COUNT(*) as nb_demandes
                      FROM demandes d
                      INNER JOIN users u ON d.demandeur_id = u.id
                      WHERE u.service = :service
                      AND d.date_creation >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                      GROUP BY DATE(d.date_creation)
                      HAVING COUNT(*) > 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':service', $service, PDO::PARAM_STR);
            $stmt->execute();
            $daily_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($daily_requests) > 2) { // Au moins 3 jours de données
                $counts = array_map('intval', array_column($daily_requests, 'nb_demandes'));
                $moyenne = array_sum($counts) / count($counts);
                $stddev = $this->calculateStdDev($counts);
                
                foreach ($daily_requests as $day) {
                    $nb_demandes = intval($day['nb_demandes']);
                    if ($stddev > 0 && $nb_demandes > $moyenne + (2 * $stddev)) {
                        $anomalies[] = [
                            'type' => 'spike',
                            'severity' => 'high',
                            'date' => $day['date'],
                            'value' => $nb_demandes,
                            'expected' => round($moyenne),
                            'message' => 'Pic inhabituel: ' . $nb_demandes . ' demandes vs ' . round($moyenne) . ' en moyenne'
                        ];
                    }
                }
            }
            
            // 2. Budget inhabituel
            $query_budget = "SELECT 
                             mois,
                             annee,
                             (budget_utilise / NULLIF(budget_initial, 0) * 100) as pourcentage
                             FROM budget_tracking
                             WHERE service = :service
                             AND budget_initial > 0
                             ORDER BY annee DESC, mois DESC
                             LIMIT 6";
            
            $stmt = $this->conn->prepare($query_budget);
            $stmt->bindParam(':service', $service, PDO::PARAM_STR);
            $stmt->execute();
            $budget_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($budget_history) >= 3) {
                $percentages = array_map('floatval', array_column($budget_history, 'pourcentage'));
                $moyenne_budget = array_sum($percentages) / count($percentages);
                $current_budget = floatval($budget_history[0]['pourcentage']);
                
                if ($current_budget > $moyenne_budget + 20) {
                    $anomalies[] = [
                        'type' => 'budget',
                        'severity' => 'high',
                        'date' => date('Y-m-d'),
                        'value' => round($current_budget, 1),
                        'expected' => round($moyenne_budget, 1),
                        'message' => 'Utilisation budgétaire anormalement élevée: ' . round($current_budget, 1) . '% vs ' . round($moyenne_budget, 1) . '% en moyenne'
                    ];
                }
            }
            
            // 3. Taux de rejet élevé
            $query_rejection = "SELECT 
                               COUNT(*) as total,
                               SUM(CASE WHEN d.statut = 'rejetee' THEN 1 ELSE 0 END) as rejets
                               FROM demandes d
                               INNER JOIN users u ON d.demandeur_id = u.id
                               WHERE u.service = :service
                               AND d.date_creation >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            
            $stmt = $this->conn->prepare($query_rejection);
            $stmt->bindParam(':service', $service, PDO::PARAM_STR);
            $stmt->execute();
            $rejection_stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rejection_stats && $rejection_stats['total'] > 5) { // Au moins 5 demandes
                $taux_rejet = ($rejection_stats['rejets'] / $rejection_stats['total']) * 100;
                if ($taux_rejet > 40) {
                    $anomalies[] = [
                        'type' => 'rejection',
                        'severity' => 'medium',
                        'date' => date('Y-m-d'),
                        'value' => round($taux_rejet, 1),
                        'expected' => 20,
                        'message' => 'Taux de rejet élevé: ' . round($taux_rejet, 1) . '% sur les 30 derniers jours'
                    ];
                }
            }
            
            return [
                'status' => 'success',
                'service' => $service,
                'anomalies' => $anomalies,
                'count' => count($anomalies),
                'has_critical' => count(array_filter($anomalies, function($a) { 
                    return isset($a['severity']) && $a['severity'] == 'high'; 
                })) > 0
            ];
            
        } catch (PDOException $e) {
            error_log("Erreur detectAnomalies: " . $e->getMessage());
            return [
                'status' => 'error',
                'service' => $service,
                'anomalies' => [],
                'count' => 0,
                'has_critical' => false,
                'message' => 'Erreur lors de la détection d\'anomalies'
            ];
        }
    }
    
    // 5️⃣ Recommandations Intelligentes - VERSION AMÉLIORÉE
    public function getSmartRecommendations($service) {
        try {
            if (empty($service) || !is_string($service)) {
                throw new Exception("Service invalide");
            }
            
            $recommendations = [];
            
            // Analyser budget
            try {
                $budget_prediction = $this->predictBudgetTrend($service, 3);
                if ($budget_prediction['status'] == 'success') {
                    if (isset($budget_prediction['alert']) && $budget_prediction['alert']) {
                        $recommendations[] = [
                            'category' => 'budget',
                            'priority' => 'high',
                            'title' => 'Alerte Budget',
                            'message' => $budget_prediction['alert']['message'],
                            'action' => 'Planifier une révision budgétaire dans les 2 prochaines semaines'
                        ];
                    }
                    
                    // Recommandation si tendance négative forte
                    if (isset($budget_prediction['tendance']) && $budget_prediction['tendance'] < -5) {
                        $recommendations[] = [
                            'category' => 'budget',
                            'priority' => 'medium',
                            'title' => 'Optimisation Budgétaire',
                            'message' => 'Sous-utilisation budgétaire détectée',
                            'action' => 'Analyser les opportunités d\'investissement'
                        ];
                    }
                }
            } catch (Exception $e) {
                error_log("Erreur recommandation budget: " . $e->getMessage());
            }
            
            // Analyser charge
            try {
                $workload = $this->predictWorkload($service, 2);
                if ($workload['status'] == 'success' && !empty($workload['jours_critiques'])) {
                    $recommendations[] = [
                        'category' => 'workload',
                        'priority' => 'medium',
                        'title' => 'Optimisation de Charge',
                        'message' => 'Pics de demandes les ' . implode(', ', $workload['jours_critiques']),
                        'action' => $workload['recommendation']
                    ];
                }
            } catch (Exception $e) {
                error_log("Erreur recommandation workload: " . $e->getMessage());
            }
            
            // Détecter anomalies
            try {
                $anomalies = $this->detectAnomalies($service);
                if (isset($anomalies['has_critical']) && $anomalies['has_critical']) {
                    $recommendations[] = [
                        'category' => 'anomaly',
                        'priority' => 'critical',
                        'title' => 'Anomalie Critique Détectée',
                        'message' => count($anomalies['anomalies']) . ' anomalie(s) nécessitant une attention immédiate',
                        'action' => 'Analyser les causes et prendre des mesures correctives'
                    ];
                }
            } catch (Exception $e) {
                error_log("Erreur recommandation anomalies: " . $e->getMessage());
            }
            
            return [
                'status' => 'success',
                'service' => $service,
                'recommendations' => $recommendations,
                'count' => count($recommendations)
            ];
            
        } catch (Exception $e) {
            error_log("Erreur getSmartRecommendations: " . $e->getMessage());
            return [
                'status' => 'error',
                'service' => $service,
                'recommendations' => [],
                'count' => 0,
                'message' => 'Erreur lors de la génération des recommandations'
            ];
        }
    }
    
    // ==================== FONCTIONS UTILITAIRES ====================
    
    /**
     * Traduit les jours de la semaine en français
     */
    private function translateDayToFrench($day) {
        $days = [
            'Monday' => 'Lundi',
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi',
            'Sunday' => 'Dimanche'
        ];
        return $days[$day] ?? $day;
    }
    
    /**
     * Calcule l'écart-type d'un tableau
     */
    private function calculateStdDev($array) {
        $count = count($array);
        if ($count < 2) {
            return 0;
        }
        
        $mean = array_sum($array) / $count;
        $variance = 0;
        
        foreach ($array as $value) {
            $variance += pow(floatval($value) - $mean, 2);
        }
        
        return sqrt($variance / $count);
    }
    
    /**
     * Génère une recommandation basée sur la probabilité d'acceptation
     */
    private function getAcceptanceRecommendation($probability) {
        if ($probability >= 75) {
            return 'Forte probabilité d\'acceptation - Demande bien positionnée';
        } elseif ($probability >= 50) {
            return 'Probabilité moyenne - Renforcer la justification et les arguments';
        } elseif ($probability >= 25) {
            return 'Probabilité faible - Revoir le montant ou améliorer la justification';
        } else {
            return 'Très faible probabilité - Repenser complètement la demande';
        }
    }
}
?>